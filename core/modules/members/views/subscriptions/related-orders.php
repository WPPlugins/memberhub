<?php

if ( ! defined( 'ABSPATH' ) ) { exit; }

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$user_id = get_current_user_id();
if ( empty( $user_id ) ) {
	return;
}

$um_subscription = get_user_meta( $user_id, 'um_subscription', true );
$related_orders  = get_user_meta( $user_id, MH_UM_ORDERS, true );

// ── Subscription details ──────────────────────────────────────────────────
$billing_period   = ! empty( $um_subscription['billing_period'] )   ? $um_subscription['billing_period']        : '';
$billing_interval = ! empty( $um_subscription['billing_interval'] ) ? (int) $um_subscription['billing_interval'] : 1;
$next_payment     = ! empty( $um_subscription['next_payment_date'] ) ? $um_subscription['next_payment_date']      : '';
$sign_up_fee      = ! empty( $um_subscription['sign_up_fees'] ) && is_numeric( $um_subscription['sign_up_fees'] )
	? (float) $um_subscription['sign_up_fees'] : 0;
$trial_length     = ! empty( $um_subscription['trial_length'] ) ? (int) $um_subscription['trial_length'] : 0;
$trial_period     = ! empty( $um_subscription['trial_period'] ) ? $um_subscription['trial_period']        : '';

$next_payment_ts = $next_payment ? strtotime( $next_payment ) : 0;
// Only show if in the future
$next_date_fmt   = ( $next_payment_ts && $next_payment_ts > time() )
	? date_i18n( get_option( 'date_format' ), $next_payment_ts )
	: '';

$period_str = '';
if ( $billing_period ) {
	$period_str = function_exists( 'um_get_subscription_period_strings' )
		? um_get_subscription_period_strings( $billing_interval, $billing_period )
		: ( $billing_interval > 1 ? $billing_interval . ' ' . $billing_period . 's' : $billing_period );
}

$has_sub_details = $billing_period || $next_date_fmt || $sign_up_fee > 0 || ( $trial_length > 0 && $trial_period );

// ── Valid orders ──────────────────────────────────────────────────────────
$valid_orders = array();
if ( ! empty( $related_orders ) && is_array( $related_orders ) ) {
	foreach ( $related_orders as $entry ) {
		$order = wc_get_order( $entry['order_id'] );
		if ( $order ) {
			$valid_orders[] = array( 'order' => $order, 'relationship' => $entry['relationship'] );
		}
	}
}

if ( empty( $valid_orders ) ) {
	return;
}

// ── Renew button ──────────────────────────────────────────────────────────
$plan_details = get_user_meta( $user_id, MH_MEM_PLAN_DETAILS, true );
$plan_id      = ! empty( $plan_details['plan_id'] ) ? (int) $plan_details['plan_id'] : 0;
$renew_link = '';
if ( $plan_id && get_post_meta( $plan_id, 'recurring_subscription', true ) === 'yes' ) {
	$renew_link = esc_url( add_query_arg( array( 'mh_renew' => 1, 'plan_id' => $plan_id ), wc_get_checkout_url() ) );
}
?>

<div class="mh-related-wrap">

	<?php if ( ! empty( $valid_orders ) ) : ?>
	<!-- ── Order history ── -->
	<div class="mh-related-section">
		<div class="mh-related-section__title"><?php esc_html_e( 'Order History', 'memberhub' ); ?></div>
		<div class="mh-order-list">
			<?php foreach ( $valid_orders as $entry ) :
				$order        = $entry['order'];
				$is_parent    = ( $entry['relationship'] === 'parent_order' );
				$status       = $order->get_status();
				$status_label = wc_get_order_status_name( $status );
				$is_paid      = in_array( $status, array( 'completed', 'processing' ), true );
			?>
			<div class="mh-order-row">
				<div class="mh-order-row__left">
					<a class="mh-order-row__id" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
						#<?php echo intval( $order->get_id() ); ?>
					</a>
					<span class="mh-order-row__type">
						<?php echo $is_parent ? esc_html__( 'Initial', 'memberhub' ) : esc_html__( 'Renewal', 'memberhub' ); ?>
					</span>
					<span class="mh-order-row__date">
						<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $order->get_date_created() ) ) ); ?>
					</span>
				</div>
				<div class="mh-order-row__right">
					<span class="mh-order-row__status mh-order-row__status--<?php echo esc_attr( $status ); ?>">
						<?php echo esc_html( $status_label ); ?>
					</span>
					<span class="mh-order-row__total">
						<?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?>
					</span>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php endif; ?>

</div>

<style>
.mh-related-wrap { max-width: 680px; margin-top: 24px; }
.mh-related-section { margin-bottom: 20px; }
.mh-related-section__title {
	font-size: 11px; font-weight: 700; letter-spacing: 0.7px;
	text-transform: uppercase; color: #9ca3af; margin-bottom: 10px;
}

/* Subscription detail card */
.mh-sub-detail-card {
	border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; background: #fff;
}
.mh-sub-detail-row {
	display: flex; justify-content: space-between; align-items: center;
	padding: 12px 18px; border-bottom: 1px solid #f3f4f6; gap: 12px;
}
.mh-sub-detail-row:last-child { border-bottom: none; }
.mh-sub-detail-row--action { background: #f9fafb; justify-content: flex-end; }
.mh-sub-detail-row__label { font-size: 13px; color: #6b7280; font-weight: 500; }
.mh-sub-detail-row__value { font-size: 14px; font-weight: 600; color: #111827; text-align: right; }
.mh-sub-detail-row__value--accent { color: #1164cb; }
.mh-sub-detail-row__value--green  { color: #16a34a; }

/* Order list */
.mh-order-list { display: flex; flex-direction: column; gap: 8px; }
.mh-order-row {
	display: flex; justify-content: space-between; align-items: center;
	padding: 12px 16px; background: #f9fafb;
	border: 1px solid #e5e7eb; border-radius: 10px; gap: 12px; flex-wrap: wrap;
}
.mh-order-row__left  { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.mh-order-row__right { display: flex; align-items: center; gap: 12px; }
.mh-order-row__id { font-size: 14px; font-weight: 700; color: #1164cb; text-decoration: none; }
.mh-order-row__id:hover { text-decoration: underline; }
.mh-order-row__type {
	font-size: 11px; font-weight: 600; padding: 2px 8px;
	background: #eff6ff; color: #1164cb; border-radius: 999px;
}
.mh-order-row__date { font-size: 12px; color: #9ca3af; }
.mh-order-row__status {
	font-size: 12px; font-weight: 600; padding: 3px 10px;
	border-radius: 999px; background: #f3f4f6; color: #6b7280;
}
.mh-order-row__status--completed,
.mh-order-row__status--processing { background: #dcfce7; color: #15803d; }
.mh-order-row__status--pending,
.mh-order-row__status--on-hold    { background: #fef9c3; color: #854d0e; }
.mh-order-row__status--cancelled,
.mh-order-row__status--failed     { background: #fee2e2; color: #dc2626; }
.mh-order-row__total { font-size: 14px; font-weight: 700; color: #111827; }
</style>
