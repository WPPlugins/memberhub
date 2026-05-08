<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
use Membership\Core\Models\Plans as PlanModel;
use Membership\Core\Models\Members as MembersModel;
use Membership\Utils\Helper;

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
function mh_badge_cls( $raw ) {
	$map = array( 'yes' => 'mh-plan-hero__badge--active', 'cancel' => 'mh-plan-hero__badge--cancelled', 'expire' => 'mh-plan-hero__badge--expired' );
	return $map[ $raw ] ?? '';
}

// ── Plan display helpers ──────────────────────────────────────────────────
function mh_plan_label( $plan_id ) {
	if ( ! $plan_id ) return '';
	$name = get_post_meta( $plan_id, 'plan_name', true );
	return $name ?: get_the_title( $plan_id ); // fallback: WC product title
}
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
	'meta_query'     => array(
		array( 'key' => 'member_user', 'value' => $user_id, 'compare' => '=' ),
	),
) );

if ( empty( $member_posts ) ) {
	return;
}

// ── Build structured list ─────────────────────────────────────────────────
$memberships = array();
foreach ( $member_posts as $post ) {
	$mid     = $post->ID;
	$plan_id = (int) get_post_meta( $mid, 'member_plan_id', true );
	$raw     = get_post_meta( $mid, 'status', true );
	$memberships[] = array(
		'member_id'    => $mid,
		'plan_id'      => $plan_id,
		'plan_name'    => mh_plan_label( $plan_id ),
		'raw_status'   => $raw,
		'status_label' => $status_map[ $raw ] ?? ucfirst( $raw ),
		'is_active'    => ( $raw === 'yes' ),
		'is_cancelled' => ( $raw === 'cancel' ),
		'is_expired'   => ( $raw === 'expire' ),
		'start_date'   => get_post_field( 'post_date', $mid ),
		'end_date'     => MembersModel::membership_end_date( $mid, $plan_id ),
		'free_shipping'=> $plan_id ? (string) get_post_meta( $plan_id, 'free_shipping', true ) : 'no',
	);
}

// Active plan first
usort( $memberships, fn( $a, $b ) => $b['is_active'] <=> $a['is_active'] );

$primary = $memberships[0];
$history = array_slice( $memberships, 1 );

// ── Recurring details for primary plan ───────────────────────────────────
$is_recurring      = ( $primary['plan_id'] && get_post_meta( $primary['plan_id'], 'recurring_subscription', true ) === 'yes' );
$next_payment_date = '';
$renew_link        = '';

if ( $is_recurring ) {
	$rec = get_user_meta( $user_id, 'um_subscription', true ) ?: array();

	// Only trust the stored date if it is actually in the future.
	if ( ! empty( $rec['next_payment_date'] ) ) {
		$ts = strtotime( $rec['next_payment_date'] );
		if ( $ts && $ts > time() ) {
			$next_payment_date = date_i18n( get_option( 'date_format' ), $ts );
		}
	}

	// Calculate (or recalculate) when stored date is missing or stale.
	if ( ! $next_payment_date && $primary['plan_id'] ) {
		$interval = (int) get_post_meta( $primary['plan_id'], '_subscription_period_interval', true ) ?: 1;
		$period   = (string) get_post_meta( $primary['plan_id'], '_subscription_period', true );
		if ( $period ) {
			$start_ts = strtotime( $primary['start_date'] ) ?: time();
			// Always advance at least one full cycle from the start date first,
			// then keep going until we land in the future.
			$next_ts = strtotime( '+' . $interval . ' ' . $period, $start_ts );
			while ( $next_ts !== false && $next_ts <= time() ) {
				$next_ts = strtotime( '+' . $interval . ' ' . $period, $next_ts );
			}
			if ( $next_ts ) {
				$next_payment_date = date_i18n( get_option( 'date_format' ), $next_ts );
				// Persist the corrected date back to user meta.
				$rec['next_payment_date'] = gmdate( 'Y-m-d H:i:s', $next_ts );
				$rec['billing_period']    = $period;
				$rec['billing_interval']  = $interval;
				update_user_meta( $user_id, 'um_subscription', $rec );
			}
		}
	}

	// Renew → direct to checkout (handler adds product to cart and redirects).
	$renew_link = $primary['plan_id']
		? esc_url( add_query_arg( array( 'mh_renew' => 1, 'plan_id' => $primary['plan_id'] ), wc_get_checkout_url() ) )
		: '';
}

$price_html   = mh_plan_price( $primary['plan_id'], $is_recurring );
$has_shipping = strtolower( $primary['free_shipping'] ) === 'yes';
?>

<div class="mh-account-wrap">

	<!-- ══ HERO ═════════════════════════════════════════════════════ -->
	<div class="mh-plan-hero">
		<div class="mh-plan-hero__left">
			<span class="mh-plan-hero__eyebrow"><?php esc_html_e( 'Current Membership', 'memberhub' ); ?></span>
			<span class="mh-plan-hero__name"><?php echo esc_html( $primary['plan_name'] ?: __( 'Membership Plan', 'memberhub' ) ); ?></span>
			<?php if ( $primary['start_date'] ) : ?>
				<span class="mh-plan-hero__since">
					<?php printf( esc_html__( 'Member since %s', 'memberhub' ), esc_html( MembersModel::format_date_col( $primary['start_date'] ) ) ); ?>
				</span>
			<?php endif; ?>
		</div>
		<div class="mh-plan-hero__badge <?php echo esc_attr( mh_badge_cls( $primary['raw_status'] ) ); ?>">
			<span class="mh-plan-hero__badge-dot"></span>
			<?php echo esc_html( $primary['status_label'] ); ?>
		</div>
	</div>

	<!-- ══ PLAN SUMMARY CARD ════════════════════════════════════════ -->
	<div class="mh-summary-card">
		<!-- Price row -->
		<div class="mh-summary-row">
			<span class="mh-summary-row__label"><?php esc_html_e( 'Price', 'memberhub' ); ?></span>
			<span class="mh-summary-row__value">
				<?php echo $price_html ? wp_kses_post( $price_html ) : '<span style="color:#9ca3af">—</span>'; ?>
			</span>
		</div>

		<?php if ( $is_recurring ) : ?>
			<!-- Renewal row -->
			<div class="mh-summary-row<?php echo $has_shipping ? '' : ' mh-summary-row--last'; ?>">
				<span class="mh-summary-row__label"><?php esc_html_e( 'Next renewal', 'memberhub' ); ?></span>
				<span class="mh-summary-row__value mh-summary-row__value--accent">
					<?php echo $next_payment_date ? esc_html( $next_payment_date ) : '<span style="color:#9ca3af">—</span>'; ?>
				</span>
			</div>
		<?php elseif ( $primary['end_date'] ) : ?>
			<!-- End date row -->
			<div class="mh-summary-row<?php echo $has_shipping ? '' : ' mh-summary-row--last'; ?>">
				<span class="mh-summary-row__label"><?php esc_html_e( 'End date', 'memberhub' ); ?></span>
				<span class="mh-summary-row__value"><?php echo MembersModel::membership_end_date_text( $primary['end_date'] ); ?></span>
			</div>
		<?php endif; ?>

		<?php if ( $has_shipping ) : ?>
		<!-- Free shipping row — only shown when the benefit is active -->
		<div class="mh-summary-row mh-summary-row--last">
			<span class="mh-summary-row__label"><?php esc_html_e( 'Free shipping', 'memberhub' ); ?></span>
			<span class="mh-summary-row__value">
				<span class="mh-perk-yes">✓ <?php esc_html_e( 'Included', 'memberhub' ); ?></span>
			</span>
		</div>
		<?php endif; ?>
	</div>

	<!-- ══ ACTIONS ══════════════════════════════════════════════════ -->
	<?php if ( ! $primary['is_cancelled'] && ! $primary['is_expired'] ) : ?>
		<div class="mh-actions">
			<form method="post">
				<?php echo wp_nonce_field( 'um-account-nonce', 'um-account-nonce', true, false ); ?>
				<button type="submit" name="cancel_membership" value="cancel-membership" class="mh-btn-cancel cancel-membership">
					<?php esc_html_e( 'Cancel Membership', 'memberhub' ); ?>
				</button>
			</form>
			<?php if ( $renew_link ) : ?>
				<a href="<?php echo $renew_link; ?>" class="mh-btn-renew">
					<?php esc_html_e( 'Renew Now', 'memberhub' ); ?> &rarr;
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<!-- ══ MEMBERSHIP HISTORY ═══════════════════════════════════════ -->
	<?php if ( ! empty( $history ) ) : ?>
		<div class="mh-history">
			<div class="mh-history__title"><?php esc_html_e( 'Membership History', 'memberhub' ); ?></div>
			<?php foreach ( $history as $m ) : ?>
				<div class="mh-history__row">
					<div class="mh-history__info">
						<span class="mh-history__plan"><?php echo esc_html( $m['plan_name'] ?: __( 'Plan', 'memberhub' ) ); ?></span>
						<?php if ( $m['start_date'] ) : ?>
							<span class="mh-history__date">
								<?php printf( esc_html__( 'Started %s', 'memberhub' ), esc_html( MembersModel::format_date_col( $m['start_date'] ) ) ); ?>
							</span>
						<?php endif; ?>
					</div>
					<span class="mh-plan-hero__badge mh-history__badge <?php echo esc_attr( mh_badge_cls( $m['raw_status'] ) ); ?>">
						<span class="mh-plan-hero__badge-dot"></span>
						<?php echo esc_html( $m['status_label'] ); ?>
					</span>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

</div>

<?php
if ( function_exists( 'Memberhub' ) && file_exists( \Memberhub::modules_dir() . 'members/views/subscriptions/related-orders.php' ) ) {
	include \Memberhub::modules_dir() . 'members/views/subscriptions/related-orders.php';
}
