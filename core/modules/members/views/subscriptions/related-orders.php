<?php

if ( ! defined( 'ABSPATH' ) ) { exit; }

$user_id = get_current_user_id();
if ( empty( $user_id ) ) {
	return;
}

$related_orders = get_user_meta( $user_id, MH_UM_ORDERS, true );
$um_subscription = get_user_meta( $user_id, 'um_subscription', true );

// Build subscription detail rows to check if there's anything to show.
$has_subscription_details = false;
$billing_period   = '';
$billing_interval = 0;
$next_payment     = '';
$sign_up_fee      = 0;
$trial_length     = 0;
$trial_period     = '';

if ( ! empty( $um_subscription ) && is_array( $um_subscription ) ) {
	$billing_period   = ! empty( $um_subscription['billing_period'] ) ? $um_subscription['billing_period'] : '';
	$billing_interval = ! empty( $um_subscription['billing_interval'] ) ? (int) $um_subscription['billing_interval'] : 0;
	$next_payment     = ! empty( $um_subscription['next_payment_date'] ) ? $um_subscription['next_payment_date'] : '';
	$sign_up_fee      = ! empty( $um_subscription['sign_up_fees'] ) && is_numeric( $um_subscription['sign_up_fees'] ) ? (float) $um_subscription['sign_up_fees'] : 0;
	$trial_length     = ! empty( $um_subscription['trial_length'] ) ? (int) $um_subscription['trial_length'] : 0;
	$trial_period     = ! empty( $um_subscription['trial_period'] ) ? $um_subscription['trial_period'] : '';

	if ( ( $billing_interval && $billing_period ) || $next_payment || $sign_up_fee > 0 || ( $trial_length > 0 && $trial_period ) ) {
		$has_subscription_details = true;
	}
}

// Build valid related orders list.
$valid_orders = array();
if ( ! empty( $related_orders ) && is_array( $related_orders ) ) {
	foreach ( $related_orders as $value ) {
		$order = wc_get_order( $value['order_id'] );
		if ( $order ) {
			$valid_orders[] = array(
				'order'        => $order,
				'relationship' => $value['relationship'],
			);
		}
	}
}

// Nothing to show — exit early.
if ( ! $has_subscription_details && empty( $valid_orders ) ) {
	return;
}
?>
<h3 class="mt-3"><?php esc_html_e( 'Related orders', 'memberhub' ); ?></h3>

<?php if ( $has_subscription_details ) : ?>
<div class="subscription-details" style="margin-bottom: 20px;">
	<table class="shop_table shop_table_responsive">
		<tbody>
			<?php if ( $billing_interval && $billing_period ) :
				$period_string = function_exists( 'um_get_subscription_period_strings' )
					? um_get_subscription_period_strings( $billing_interval, $billing_period )
					: ( $billing_interval > 1 ? $billing_interval . ' ' . $billing_period . 's' : $billing_period );
			?>
			<tr>
				<th><?php esc_html_e( 'Billing period', 'memberhub' ); ?></th>
				<td><?php echo esc_html( __( 'Every', 'memberhub' ) . ' ' . $period_string ); ?></td>
			</tr>
			<?php endif; ?>

			<?php if ( $next_payment ) :
				$next_date_formatted = date_i18n( get_option( 'date_format' ), strtotime( $next_payment ) );
			?>
			<tr>
				<th><?php esc_html_e( 'Next payment date', 'memberhub' ); ?></th>
				<td><?php echo esc_html( $next_date_formatted ); ?></td>
			</tr>
			<?php endif; ?>

			<?php if ( $sign_up_fee > 0 ) : ?>
			<tr>
				<th><?php esc_html_e( 'Sign up fee', 'memberhub' ); ?></th>
				<td><?php echo wc_price( $sign_up_fee ); ?></td>
			</tr>
			<?php endif; ?>

			<?php if ( $trial_length > 0 && $trial_period ) :
				$trial_string = function_exists( 'um_get_subscription_trial_period_strings' )
					? um_get_subscription_trial_period_strings( $trial_length, $trial_period )
					: $trial_length . ' ' . $trial_period . ( $trial_length > 1 ? 's' : '' );
			?>
			<tr>
				<th><?php esc_html_e( 'Free trial', 'memberhub' ); ?></th>
				<td><?php echo esc_html( $trial_string ); ?></td>
			</tr>
			<?php endif; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>

<?php if ( ! empty( $valid_orders ) ) : ?>
<div class="related-orders">
	<table class="shop_table shop_table_responsive">
		<thead>
			<tr>
				<?php if ( ! empty( $um_view_type ) && $um_view_type == 'order' ) : ?>
					<th><?php esc_html_e( 'Relation', 'memberhub' ); ?></th>
				<?php endif; ?>
				<th><?php esc_html_e( 'Order', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Date', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Status', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Total', 'memberhub' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $valid_orders as $entry ) :
				$order = $entry['order'];
			?>
			<tr>
				<?php if ( ! empty( $um_view_type ) && $um_view_type == 'order' ) : ?>
					<td data-title="<?php esc_attr_e( 'Relation', 'memberhub' ); ?>">
						<?php echo $entry['relationship'] == 'parent_order' ? esc_html__( 'Parent', 'memberhub' ) : esc_html__( 'Renewal', 'memberhub' ); ?>
					</td>
				<?php endif; ?>
				<td data-title="<?php esc_attr_e( 'Order', 'memberhub' ); ?>">
					<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
						#<?php echo intval( $order->get_id() ); ?>
					</a>
				</td>
				<td data-title="<?php esc_attr_e( 'Date', 'memberhub' ); ?>">
					<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $order->get_date_created() ) ) ); ?>
				</td>
				<td data-title="<?php esc_attr_e( 'Status', 'memberhub' ); ?>">
					<?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
				</td>
				<td data-title="<?php esc_attr_e( 'Total', 'memberhub' ); ?>">
					<?php echo wc_price( $order->get_total() ); ?>
				</td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>
