<?php

use Membership\Utils\Helper;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
$period_badges = array(
	esc_html__( 'Today', 'memberhub' )      => 'rp-badge-today',
	esc_html__( 'This Month', 'memberhub' ) => 'rp-badge-month',
	esc_html__( 'This Year', 'memberhub' )  => 'rp-badge-year',
);

if ( ! function_exists( 'rp_num' ) ) {
	function rp_num( $val ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
		return ( is_numeric( $val ) && (float) $val == 0 )
			? '<span class="rp-zero">0</span>'
			: '<strong>' . esc_html( $val ) . '</strong>';
	}
}

if ( ! function_exists( 'rp_money' ) ) {
	function rp_money( $val ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
		$stripped = wp_strip_all_tags( $val );
		return ( is_numeric( trim( $stripped ) ) && (float) trim( $stripped ) == 0 )
			? '<span class="rp-zero">—</span>'
			: '<strong class="rp-money">' . $val . '</strong>';
	}
}
?>

<h3 class="rp-section-label"><?php esc_html_e( 'States', 'memberhub' ); ?></h3>

<div class="rp-tables-grid">

	<div class="rp-table-card">
		<div class="rp-table-header">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="#3263f8" stroke-width="2" stroke-linecap="round"/><circle cx="9" cy="7" r="4" stroke="#3263f8" stroke-width="2"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke="#3263f8" stroke-width="2" stroke-linecap="round"/></svg>
			<span><?php esc_html_e( 'Membership States', 'memberhub' ); ?></span>
		</div>
		<table class="rp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Period', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Signup', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Cancellations', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Expiration', 'memberhub' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $subscription_report as $value ) :
					$badge = $period_badges[ $value['label'] ] ?? 'rp-badge-today';
				?>
				<tr>
					<td><span class="rp-badge <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $value['label'] ); ?></span></td>
					<td><?php echo rp_num( $value['signup'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td><?php echo rp_num( $value['cancel'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td><?php echo rp_num( $value['expire'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="rp-table-card">
		<div class="rp-table-header">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="2" y="5" width="20" height="14" rx="2" stroke="#3263f8" stroke-width="2"/><path d="M2 10h20" stroke="#3263f8" stroke-width="2"/></svg>
			<span><?php esc_html_e( 'Sales and Revenue', 'memberhub' ); ?></span>
		</div>
		<table class="rp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Period', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Sales', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Revenue', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Refund', 'memberhub' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $sales_report as $value ) :
					$badge = $period_badges[ $value['label'] ] ?? 'rp-badge-today';
				?>
				<tr>
					<td><span class="rp-badge <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $value['label'] ); ?></span></td>
					<td><?php echo rp_num( $value['sales'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td><?php echo rp_money( Helper::kses( $value['revenue'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td><?php echo rp_money( Helper::kses( $value['refund'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

</div>
