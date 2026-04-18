<?php

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Helper;

$cards = array(
	array(
		'title'        => esc_html__( 'Subscriptions', 'memberhub' ),
		'total_data'   => $total_plan,
		'accent'       => '#2563eb',
		'light'        => '#eff6ff',
		'details_link' => admin_url() . 'admin.php?page=um-plans',
		'stats'        => array(
			array( 'label' => esc_html__( 'Active', 'memberhub' ),   'value' => $active_plan,   'color' => '#2563eb' ),
			array( 'label' => esc_html__( 'Inactive', 'memberhub' ), 'value' => $inactive_plan, 'color' => '#94a3b8' ),
		),
		'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M19 3h-1V1h-2v2H8V1H6v2H5C3.9 3 3 3.9 3 5v16c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 18H5V9h14v12zM7 11h2v2H7zm4 0h2v2h-2zm4 0h2v2h-2zm-8 4h2v2H7zm4 0h2v2h-2z"/></svg>',
	),
	array(
		'title'        => esc_html__( 'Members', 'memberhub' ),
		'total_data'   => $total_members,
		'accent'       => '#059669',
		'light'        => '#ecfdf5',
		'details_link' => admin_url() . 'admin.php?page=um-members',
		'stats'        => array(
			array( 'label' => esc_html__( 'Active', 'memberhub' ),   'value' => $active_members,   'color' => '#059669' ),
			array( 'label' => esc_html__( 'Inactive', 'memberhub' ), 'value' => $inactive_members, 'color' => '#94a3b8' ),
		),
		'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>',
	),
	array(
		'title'        => esc_html__( 'Revenue', 'memberhub' ),
		'total_data'   => $orders_count,
		'accent'       => '#7c3aed',
		'light'        => '#f5f3ff',
		'details_link' => class_exists( 'WooCommerce' ) ? admin_url() . 'admin.php?page=wc-orders' : '#',
		'stats'        => array(
			array( 'label' => esc_html__( 'Sales', 'memberhub' ),  'value' => $total_sales,   'color' => '#7c3aed', 'raw' => true ),
			array( 'label' => esc_html__( 'Refund', 'memberhub' ), 'value' => $total_refunds, 'color' => '#e11d48', 'raw' => true ),
		),
		'icon' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>',
	),
);
?>

<h3 class="rp-section-label"><?php esc_html_e( 'Performance Overview', 'memberhub' ); ?></h3>

<div class="rp-summary-grid">
	<?php foreach ( $cards as $card ) : ?>
	<div class="rp-card" style="--rp-accent:<?php echo esc_attr( $card['accent'] ); ?>; --rp-light:<?php echo esc_attr( $card['light'] ); ?>">

		<div class="rp-card-body">
			<div class="rp-card-left">
				<span class="rp-card-label"><?php echo esc_html( $card['title'] ); ?></span>
				<span class="rp-card-total"><?php echo esc_html( $card['total_data'] ); ?></span>
				<div class="rp-stats">
					<?php foreach ( $card['stats'] as $s ) : ?>
					<div class="rp-stat-chip">
						<span class="rp-stat-chip-label"><?php echo esc_html( $s['label'] ); ?></span>
						<span class="rp-stat-chip-val" style="color:<?php echo esc_attr( $s['color'] ); ?>">
							<?php
							if ( ! empty( $s['raw'] ) ) {
								echo Helper::kses( $s['value'] );
							} else {
								echo esc_html( $s['value'] );
							}
							?>
						</span>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="rp-card-icon-wrap" style="background:var(--rp-light); color:var(--rp-accent)">
				<?php echo Helper::kses( $card['icon'] ); ?>
			</div>
		</div>

		<a href="<?php echo esc_url( $card['details_link'] ); ?>" class="rp-card-btn">
			<?php esc_html_e( 'View Details', 'memberhub' ); ?>
			<svg width="13" height="13" viewBox="0 0 24 24" fill="none"><path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</a>

	</div>
	<?php endforeach; ?>
</div>
