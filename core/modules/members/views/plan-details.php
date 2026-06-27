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
			$price    = (float) get_post_meta( $plan_id, '_subscription_price', true )
			         ?: (float) get_post_meta( $plan_id, 'subscription_price', true );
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
if ( $is_recurring && $next_payment_date ) {
	$date_label = __( 'Renewal Date', 'memberhub' );
	$date_value = esc_html( $next_payment_date );
} elseif ( $primary['end_date'] ) {
	$date_label = __( 'Renewal Date', 'memberhub' );
	$date_value = MembersModel::membership_end_date_text( $primary['end_date'] );
} else {
	$date_label = __( 'Renewal Date', 'memberhub' );
	$date_value = '';
}

// ── Course count ──────────────────────────────────────────────────────────
$course_count = 0;
if ( class_exists( 'MembershipPro\Core\Modules\Courses\Courses' ) ) {
	$course_count = count( \MembershipPro\Core\Modules\Courses\Courses::instance()->get_user_available_courses( $user_id ) );
}
?>

<div class="mh-account-wrap">

	<!-- ══ TOP BOX ══════════════════════════════════════════════════ -->
	<div class="mh-top-box">
		<div class="mh-top-box__info">
			<h1 class="mh-top-box__title"><?php esc_html_e( 'Membership Dashboard', 'memberhub' ); ?></h1>
			<p class="mh-top-box__subtitle"><?php esc_html_e( 'Manage your membership and course details.', 'memberhub' ); ?></p>
		</div>
		<?php if ( ! $primary['is_cancelled'] && ! $primary['is_expired'] ) : ?>
		<div class="mh-top-buttons">
			<?php if ( $renew_link ) : ?>
				<a href="<?php echo esc_url( $renew_link ); ?>" class="mh-btn-top-primary">
					<?php esc_html_e( 'Renew Membership', 'memberhub' ); ?>
				</a>
			<?php endif; ?>
			<form method="post" class="mh-top-buttons__form">
				<?php echo wp_nonce_field( 'um-account-nonce', 'um-account-nonce', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<button type="submit" name="cancel_membership" value="cancel-membership" class="mh-btn-top-ghost cancel-membership">
					<?php esc_html_e( 'Cancel Membership', 'memberhub' ); ?>
				</button>
			</form>
		</div>
		<?php endif; ?>
	</div>

	<!-- ══ STATS GRID ════════════════════════════════════════════════ -->
	<div class="mh-stats-grid">
		<div class="mh-stat-card">
			<p class="mh-stat-card__label"><?php esc_html_e( 'Active Plan', 'memberhub' ); ?></p>
			<h2 class="mh-stat-card__value"><?php echo esc_html( $primary['plan_name'] ?: '—' ); ?></h2>
		</div>
		<div class="mh-stat-card">
			<p class="mh-stat-card__label"><?php esc_html_e( 'Courses', 'memberhub' ); ?></p>
			<h2 class="mh-stat-card__value"><?php echo esc_html( $course_count ); ?></h2>
		</div>
		<div class="mh-stat-card">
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
	<?php if ( count( $history ) > 0 ) : ?>
		<div class="mh-history">
			<div class="mh-history__header">
				<div class="mh-history__title"><?php esc_html_e( 'Membership History', 'memberhub' ); ?></div>
				<div class="mh-history__search-wrap">
					<input type="text" id="mh-history-search" class="mh-history__search" placeholder="<?php esc_attr_e( 'Search plans...', 'memberhub' ); ?>">
				</div>
			</div>
			<div id="mh-history-list">
			<?php foreach ( $history as $m ) : ?>
				<div class="mh-history__row" data-plan="<?php echo esc_attr( strtolower( $m['plan_name'] ) ); ?>">
					<div class="mh-history__info">
						<span class="mh-history__plan"><?php echo esc_html( $m['plan_name'] ?: __( 'Plan', 'memberhub' ) ); ?></span>
						<span class="mh-history__meta">
							<?php if ( $m['start_date'] ) : ?>
								<span class="mh-history__date"><?php printf( esc_html__( 'Started %s', 'memberhub' ), esc_html( MembersModel::format_date_col( $m['start_date'] ) ) ); ?></span>
							<?php endif; ?>
							<?php if ( $m['price'] ) : ?>
								<span class="mh-history__price"><?php echo esc_html( $m['price'] ); ?></span>
							<?php endif; ?>
						</span>
					</div>
					<div class="mh-history__actions">
						<?php if ( $m['cart_url'] ) : ?>
							<a href="<?php echo esc_url( $m['cart_url'] ); ?>" class="mh-btn-cart"><?php esc_html_e( 'Add to Cart', 'memberhub' ); ?></a>
						<?php endif; ?>
						<span class="mh-status-badge <?php echo esc_attr( mh_status_badge_cls( $m['raw_status'] ) ); ?>">
							<?php echo esc_html( $m['status_label'] ); ?>
						</span>
					</div>
				</div>
			<?php endforeach; ?>
			</div>
			<div id="mh-history-pagination" class="mh-history__pagination"></div>
		</div>
	<?php endif; ?>

	<script>
	(function(){
		var PER_PAGE = 5;
		var list     = document.getElementById('mh-history-list');
		var search   = document.getElementById('mh-history-search');
		var pagWrap  = document.getElementById('mh-history-pagination');
		if (!list) return;

		function rows() { return Array.from(list.querySelectorAll('.mh-history__row')); }

		function filter() {
			var q = search ? search.value.toLowerCase().trim() : '';
			rows().forEach(function(r){
				var match = !q || (r.dataset.plan || '').indexOf(q) !== -1;
				r.style.display = match ? '' : 'none';
			});
			paginate(1);
		}

		function paginate(page) {
			var visible = rows().filter(function(r){ return r.style.display !== 'none'; });
			var total   = Math.ceil(visible.length / PER_PAGE);
			page        = Math.max(1, Math.min(page, total || 1));
			visible.forEach(function(r, i){
				r.style.display = (i >= (page-1)*PER_PAGE && i < page*PER_PAGE) ? '' : 'none';
			});
			renderPager(page, total);
		}

		function renderPager(cur, total) {
			if (!pagWrap) return;
			if (total <= 1) { pagWrap.innerHTML = ''; return; }
			var html = '';
			for (var i = 1; i <= total; i++) {
				html += '<button class="mh-page-btn' + (i===cur ? ' mh-page-btn--active' : '') + '" data-page="'+i+'">'+i+'</button>';
			}
			pagWrap.innerHTML = html;
			pagWrap.querySelectorAll('.mh-page-btn').forEach(function(btn){
				btn.addEventListener('click', function(){ paginate(+this.dataset.page); });
			});
		}

		if (search) search.addEventListener('input', filter);
		paginate(1);
	})();
	</script>

</div>

<?php
if ( function_exists( 'Memberhub' ) && file_exists( \Memberhub::modules_dir() . 'members/views/subscriptions/related-orders.php' ) ) {
	include \Memberhub::modules_dir() . 'members/views/subscriptions/related-orders.php';
}
