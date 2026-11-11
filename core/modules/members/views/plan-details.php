<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Membership\Core\Models\Plans as PlanModel;
use Membership\Core\Models\Members as MembersModel;
use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound

$user_id = get_current_user_id();
if ( ! $user_id ) {
	return;
}

// ── Status / badge helpers ────────────────────────────────────────────────
$status_map = array(
	'yes'    => __( 'Active',    'memberhub' ),
	'cancel' => __( 'Cancelled', 'memberhub' ),
	'expire' => __( 'Expired',   'memberhub' ),
);
if ( ! function_exists( 'mh_status_badge_cls' ) ) {
	function mh_status_badge_cls( $raw ) {
		$map = array( 'yes' => 'mh-status-badge--active', 'cancel' => 'mh-status-badge--cancelled', 'expire' => 'mh-status-badge--expired' );
		return $map[ $raw ] ?? '';
	}
}
if ( ! function_exists( 'mh_badge_cls' ) ) {
	function mh_badge_cls( $raw ) {
		$map = array( 'yes' => 'mh-plan-hero__badge--active', 'cancel' => 'mh-plan-hero__badge--cancelled', 'expire' => 'mh-plan-hero__badge--expired' );
		return $map[ $raw ] ?? '';
	}
}

// ── Plan display helpers ──────────────────────────────────────────────────
if ( ! function_exists( 'mh_plan_label' ) ) {
	function mh_plan_label( $plan_id ) {
		if ( ! $plan_id ) return '';
		$name = get_post_meta( $plan_id, 'plan_name', true );
		return $name ?: get_the_title( $plan_id );
	}
}
if ( ! function_exists( 'mh_plan_price' ) ) {
	function mh_plan_price( $plan_id, $is_recurring ) {
		if ( ! $plan_id ) return '';
		if ( $is_recurring ) {
			$price    = (float) get_post_meta( $plan_id, 'subscription_price', true )
			         ?: (float) get_post_meta( $plan_id, '_subscription_price', true );
			$interval = (int) get_post_meta( $plan_id, '_subscription_period_interval', true ) ?: 1;
			$period   = (string) get_post_meta( $plan_id, '_subscription_period', true );
			if ( $price && $period ) {
				$period_str = function_exists( 'um_get_subscription_period_strings' )
					? um_get_subscription_period_strings( $interval, $period )
					: $period;
				return wc_price( $price ) . ' <span style="color:#6b7280;font-weight:500;font-size:0.85em">/ ' . esc_html( $period_str ) . '</span>';
			}
			return $price ? wc_price( $price ) : '';
		}
		$product = wc_get_product( $plan_id );
		return $product ? wc_price( $product->get_price() ) : '';
	}
}
if ( ! function_exists( 'mh_member_first_purchase_date' ) ) {
	function mh_member_first_purchase_date( $user_id, $plan_id, $fallback = '' ) {
		static $dates = array();

		if ( ! $user_id || ! $plan_id || ! function_exists( 'wc_get_orders' ) ) {
			return $fallback;
		}

		$cache_key = $user_id . ':' . $plan_id;
		if ( isset( $dates[ $cache_key ] ) ) {
			return $dates[ $cache_key ] ?: $fallback;
		}

		$orders = wc_get_orders( array(
			'customer' => $user_id,
			'status'   => array( 'wc-completed', 'wc-processing' ),
			'limit'    => -1,
			'orderby'  => 'date',
			'order'    => 'ASC',
		) );

		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$product    = $item->get_product();
				$product_id = $product ? (int) $product->get_id() : (int) $item->get_product_id();
				if ( $product_id === (int) $plan_id ) {
					$created = $order->get_date_created();
					if ( $created ) {
						$dates[ $cache_key ] = $created->date( 'Y-m-d H:i:s' );
						return $dates[ $cache_key ];
					}
				}
			}
		}

		$dates[ $cache_key ] = '';
		return $fallback;
	}
}

// ── Fetch & recover all member records ────────────────────────────────────
$cache_key = 'mh_recovery_done_' . $user_id;
if ( ! get_transient( $cache_key ) ) {
	Membership\Core\Modules\Members\Account::recover_missing_member_records( $user_id );
	set_transient( $cache_key, 1, HOUR_IN_SECONDS );
}

$member_posts = get_posts( array(
	'post_type'      => MH_MEMBERSHIP_MEMBER,
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		array( 'key' => 'member_user', 'value' => $user_id, 'compare' => '=' ),
	),
) );

if ( empty( $member_posts ) ) {
	return;
}

// ── Build structured list ─────────────────────────────────────────────────
$memberships = array();
foreach ( $member_posts as $post ) {
	$mid       = $post->ID;
	$plan_id   = (int) get_post_meta( $mid, 'member_plan_id', true );
	$raw       = get_post_meta( $mid, 'status', true );
	$post_date = get_post_field( 'post_date', $mid );
	$memberships[] = array(
		'member_id'    => $mid,
		'plan_id'      => $plan_id,
		'plan_name'    => mh_plan_label( $plan_id ),
		'raw_status'   => $raw,
		'status_label' => $status_map[ $raw ] ?? ucfirst( $raw ),
		'is_active'    => ( $raw === 'yes' ),
		'is_cancelled' => ( $raw === 'cancel' ),
		'is_expired'   => ( $raw === 'expire' ),
		'start_date'   => mh_member_first_purchase_date( $user_id, $plan_id, $post_date ),
		'end_date'     => MembersModel::membership_end_date( $mid, $plan_id ),
		'free_shipping'=> $plan_id ? (string) get_post_meta( $plan_id, 'free_shipping', true ) : 'no',
	);
}

usort( $memberships, fn( $a, $b ) => $b['is_active'] <=> $a['is_active'] );

// Deduplicate: keep only the most relevant record per plan_id.
$seen_plans  = [];
$deduped     = [];
foreach ( $memberships as $m ) {
    $key = $m['plan_id'] ?: $m['member_id'];
    if ( ! isset( $seen_plans[ $key ] ) ) {
        $seen_plans[ $key ] = true;
        $deduped[] = $m;
    }
}
$memberships = $deduped;

$primary = $memberships[0];
$history = $memberships;

// ── Per-plan price + cart link ────────────────────────────────────────────
foreach ( $history as &$m ) {
	$pid        = $m['plan_id'];
	$sub_price  = $pid ? (float) get_post_meta( $pid, 'subscription_price', true ) : 0;
	$woo_pid    = $pid ? (int) get_post_meta( $pid, 'plan_product', true ) : 0;
	$m['price'] = '';
	$m['cart_url'] = '';
	if ( $sub_price > 0 ) {
		$symbol         = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
		$m['price']     = $symbol . number_format( $sub_price, 2 );
		if ( $woo_pid && function_exists( 'wc_get_cart_url' ) ) {
			$m['cart_url'] = esc_url( add_query_arg( 'add-to-cart', $woo_pid, wc_get_cart_url() ) );
		}
	}
}
unset( $m );

// ── Recurring details for primary plan ───────────────────────────────────
$is_recurring      = ( $primary['plan_id'] && get_post_meta( $primary['plan_id'], 'recurring_subscription', true ) === 'yes' );
$next_payment_date = '';
$renew_link        = '';

if ( $is_recurring ) {
	$rec = get_user_meta( $user_id, 'um_subscription', true ) ?: array();

	if ( ! empty( $rec['next_payment_date'] ) ) {
		$ts = strtotime( $rec['next_payment_date'] );
		if ( $ts && $ts > time() ) {
			$next_payment_date = date_i18n( get_option( 'date_format' ), $ts );
		}
	}

	if ( ! $next_payment_date && $primary['plan_id'] ) {
		$interval = (int) get_post_meta( $primary['plan_id'], '_subscription_period_interval', true ) ?: 1;
		$period   = (string) get_post_meta( $primary['plan_id'], '_subscription_period', true );
		if ( $period ) {
			$start_ts = strtotime( $primary['start_date'] ) ?: time();
			$next_ts  = strtotime( '+' . $interval . ' ' . $period, $start_ts );
			while ( $next_ts !== false && $next_ts <= time() ) {
				$next_ts = strtotime( '+' . $interval . ' ' . $period, $next_ts );
			}
			if ( $next_ts ) {
				$next_payment_date = date_i18n( get_option( 'date_format' ), $next_ts );
				$rec['next_payment_date'] = gmdate( 'Y-m-d H:i:s', $next_ts );
				$rec['billing_period']    = $period;
				$rec['billing_interval']  = $interval;
				update_user_meta( $user_id, 'um_subscription', $rec );
			}
		}
	}

	$renew_link = $primary['plan_id']
		? esc_url( add_query_arg( array( 'mh_renew' => 1, 'plan_id' => $primary['plan_id'] ), wc_get_checkout_url() ) )
		: '';
}

// ── Date label / value for stat card ─────────────────────────────────────
$date_label = __( 'Renewal Date', 'memberhub' );
$date_value = '';
if ( $primary['is_active'] ) {
	if ( $is_recurring && $next_payment_date ) {
		$date_value = esc_html( $next_payment_date );
	} elseif ( $primary['end_date'] && $primary['end_date'] !== 'unlimited' ) {
		$date_value = MembersModel::membership_end_date_text( $primary['end_date'] );
	}
}

// ── Course count ──────────────────────────────────────────────────────────
$course_count = 0;
if ( class_exists( 'MembershipPro\Core\Modules\Courses\Courses' ) ) {
	$course_count = count( \MembershipPro\Core\Modules\Courses\Courses::instance()->get_user_available_courses( $user_id ) );
}
?>

<div class="mh-account-wrap">


	<!-- ══ STATS GRID ════════════════════════════════════════════════ -->
	<style>
	.mh-stat-card { border-left: 3px solid #e5e7eb; }
	.mh-stat-card--plan  { border-left-color: #1a56db; }
	.mh-stat-card--course { border-left-color: #7c3aed; }
	.mh-stat-card--date  { border-left-color: #16a34a; }
	.mh-stat-card__icon { margin-bottom: 6px; line-height: 0; }
	</style>
	<div class="mh-stats-grid">
		<div class="mh-stat-card mh-stat-card--plan">
			<div class="mh-stat-card__icon" style="color:#1a56db">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
			</div>
			<p class="mh-stat-card__label"><?php esc_html_e( 'Active Plan', 'memberhub' ); ?></p>
			<h2 class="mh-stat-card__value">
				<?php if ( $primary['is_active'] ) : ?>
					<?php echo esc_html( $primary['plan_name'] ?: '—' ); ?>
				<?php else : ?>
					<span style="color:#9ca3af">—</span>
				<?php endif; ?>
			</h2>
		</div>
		<div class="mh-stat-card mh-stat-card--course">
			<div class="mh-stat-card__icon" style="color:#7c3aed">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
			</div>
			<p class="mh-stat-card__label"><?php esc_html_e( 'Courses', 'memberhub' ); ?></p>
			<h2 class="mh-stat-card__value"><?php echo esc_html( $course_count ); ?></h2>
		</div>
		<div class="mh-stat-card mh-stat-card--date">
			<div class="mh-stat-card__icon" style="color:#16a34a">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
			</div>
			<p class="mh-stat-card__label"><?php echo esc_html( $date_label ); ?></p>
			<h2 class="mh-stat-card__value">
				<?php if ( $date_value ) : ?>
					<?php echo wp_kses_post( $date_value ); ?>
				<?php else : ?>
					<span style="color:#9ca3af">—</span>
				<?php endif; ?>
			</h2>
		</div>
	</div>

	<!-- ══ MEMBERSHIP HISTORY ═══════════════════════════════════════ -->
	<?php
	$mh_per_page   = (int) apply_filters( 'memberhub_history_per_page', 5 );
	$mh_total      = count( $history );
	$mh_show_tools = $mh_total > $mh_per_page;
	?>
	<?php if ( $mh_total > 0 ) : ?>
		<div class="mh-history" data-per-page="<?php echo esc_attr( max( 1, $mh_per_page ) ); ?>">
			<div class="mh-history__header">
				<div class="mh-history__title">
					<?php esc_html_e( 'Membership History', 'memberhub' ); ?>
					<span class="mh-history__count"><?php echo esc_html( $mh_total ); ?></span>
				</div>
				<?php if ( $mh_show_tools ) : ?>
					<div class="mh-history__search-wrap">
						<input type="search" id="mh-history-search" class="mh-history__search" placeholder="<?php esc_attr_e( 'Search plans...', 'memberhub' ); ?>">
					</div>
				<?php endif; ?>
			</div>

			<div id="mh-history-list" class="mh-history__list">
			<?php foreach ( $history as $m ) : ?>
				<?php
				$mh_end_text = '';
				if ( $m['end_date'] && 'unlimited' !== $m['end_date'] ) {
					$mh_end_text = MembersModel::membership_end_date_text( $m['end_date'] );
				} elseif ( 'unlimited' === $m['end_date'] && $m['is_active'] ) {
					$mh_end_text = __( 'Lifetime', 'memberhub' );
				}
				?>
				<div class="mh-history__row" data-plan="<?php echo esc_attr( strtolower( $m['plan_name'] ) ); ?>">
					<div class="mh-history__info">
						<div class="mh-history__head">
							<span class="mh-history__plan"><?php echo esc_html( $m['plan_name'] ?: __( 'Plan', 'memberhub' ) ); ?></span>
							<span class="mh-status-badge <?php echo esc_attr( mh_status_badge_cls( $m['raw_status'] ) ); ?>">
								<?php echo esc_html( $m['status_label'] ); ?>
							</span>
						</div>
						<div class="mh-history__meta">
							<?php if ( $m['start_date'] ) : ?>
								<span><?php printf( esc_html__( 'Started %s', 'memberhub' ), esc_html( MembersModel::format_date_col( $m['start_date'] ) ) ); ?></span>
							<?php endif; ?>
							<?php if ( $mh_end_text ) : ?>
								<span>
									<?php
									if ( $m['is_active'] && 'unlimited' === $m['end_date'] ) {
										echo esc_html( $mh_end_text );
									} elseif ( $m['is_active'] ) {
										printf( esc_html__( 'Ends %s', 'memberhub' ), esc_html( $mh_end_text ) );
									} else {
										printf( esc_html__( 'Ended %s', 'memberhub' ), esc_html( $mh_end_text ) );
									}
									?>
								</span>
							<?php endif; ?>
							<?php if ( $m['price'] ) : ?>
								<span class="mh-history__price"><?php echo esc_html( $m['price'] ); ?></span>
							<?php endif; ?>
						</div>
					</div>
					<div class="mh-history__actions">
						<?php if ( $m['is_active'] ) : ?>
							<form method="post" class="mh-history__cancel-form" onsubmit="return confirm('<?php echo esc_js( sprintf( /* translators: %s: plan name */ __( 'Cancel your "%s" membership? You will lose access to its content.', 'memberhub' ), $m['plan_name'] ?: __( 'Plan', 'memberhub' ) ) ); ?>');">
								<?php wp_nonce_field( 'um-account-nonce', 'um-account-nonce' ); ?>
								<input type="hidden" name="cancel_member_id" value="<?php echo absint( $m['member_id'] ); ?>">
								<button type="submit" name="cancel_membership" value="cancel-membership" class="mh-btn-cancel-plan">
									<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
									<?php esc_html_e( 'Cancel Membership', 'memberhub' ); ?>
								</button>
							</form>
						<?php elseif ( $m['cart_url'] ) : ?>
							<a href="<?php echo esc_url( $m['cart_url'] ); ?>" class="mh-btn-cart"><?php esc_html_e( 'Renew', 'memberhub' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
			</div>

			<?php if ( $mh_show_tools ) : ?>
				<p class="mh-history__empty" id="mh-history-empty" style="display:none;"><?php esc_html_e( 'No plans match your search.', 'memberhub' ); ?></p>
				<div class="mh-history__footer">
					<span class="mh-history__range" id="mh-history-range"></span>
					<nav class="mh-history__pagination" id="mh-history-pagination" aria-label="<?php esc_attr_e( 'Membership history pages', 'memberhub' ); ?>"></nav>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $mh_show_tools ) : ?>
	<script>
	(function(){
		var wrap   = document.querySelector('.mh-history');
		var list   = document.getElementById('mh-history-list');
		var search = document.getElementById('mh-history-search');
		var pager  = document.getElementById('mh-history-pagination');
		var range  = document.getElementById('mh-history-range');
		var empty  = document.getElementById('mh-history-empty');
		if (!wrap || !list || !pager) return;

		var perPage = parseInt(wrap.getAttribute('data-per-page'), 10) || 5;
		var rows    = Array.prototype.slice.call(list.querySelectorAll('.mh-history__row'));
		var page    = 1;
		var txtOf   = <?php echo wp_json_encode( __( '%1$s–%2$s of %3$s', 'memberhub' ) ); ?>;

		function btn(label, target, opts) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'mh-page-btn' + (opts.active ? ' mh-page-btn--active' : '');
			b.innerHTML = label;
			if (opts.aria) b.setAttribute('aria-label', opts.aria);
			if (opts.active) b.setAttribute('aria-current', 'page');
			if (opts.disabled) { b.disabled = true; } else { b.addEventListener('click', function(){ page = target; render(); }); }
			pager.appendChild(b);
		}

		function render() {
			var q = search ? search.value.toLowerCase().trim() : '';
			var matches = rows.filter(function(r){ return !q || (r.dataset.plan || '').indexOf(q) !== -1; });
			var pages = Math.max(1, Math.ceil(matches.length / perPage));
			if (page > pages) page = pages;
			var from = (page - 1) * perPage, to = from + perPage;

			rows.forEach(function(r){ r.style.display = 'none'; });
			matches.slice(from, to).forEach(function(r){ r.style.display = ''; });

			if (empty) empty.style.display = matches.length ? 'none' : '';
			if (range) range.textContent = matches.length
				? txtOf.replace('%1$s', from + 1).replace('%2$s', Math.min(to, matches.length)).replace('%3$s', matches.length)
				: '';

			pager.innerHTML = '';
			if (pages < 2) return;
			btn('&lsaquo;', page - 1, { disabled: page === 1, aria: 'Previous' });
			for (var i = 1; i <= pages; i++) {
				if (pages > 7 && i !== 1 && i !== pages && Math.abs(i - page) > 1) {
					if (i === 2 || i === pages - 1) {
						var gap = document.createElement('span');
						gap.className = 'mh-page-gap';
						gap.textContent = '…';
						pager.appendChild(gap);
					}
					continue;
				}
				btn(String(i), i, { active: i === page });
			}
			btn('&rsaquo;', page + 1, { disabled: page === pages, aria: 'Next' });
		}

		if (search) search.addEventListener('input', function(){ page = 1; render(); });
		render();
	})();
	</script>
	<?php endif; ?>

</div>

<?php
if ( function_exists( 'Memberhub' ) && file_exists( \Memberhub::modules_dir() . 'members/views/subscriptions/related-orders.php' ) ) {
	include \Memberhub::modules_dir() . 'members/views/subscriptions/related-orders.php';
}
