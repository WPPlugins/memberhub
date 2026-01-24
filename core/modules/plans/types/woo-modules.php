<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Utils\Helper;

$hide_woo_block = $level_type == 'woo_modules' ? '' : 'd-none';
?>
<div class="woo_modules <?php echo esc_attr( $hide_woo_block ); ?>">
	<?php if(class_exists('MemberhubPro')): ?>
	<h2 class="mt-2 mb-0"><?php esc_html_e( 'Product Discount Section:', 'memberhub' ); ?></h2>
	<p class="block-desc mb-2"><?php esc_html_e( 'Offer Discount to specific product or categories into Membership Plan', 'memberhub' ); ?></p>
	<?php
	if ( file_exists( \Memberhub::modules_dir() . 'plans/discounts.php' ) ) {
		include_once \Memberhub::modules_dir() . 'plans/discounts.php';
	}
	?>
	<h2 class="mt-2 mb-0"><?php esc_html_e( 'Restrict Product/Price Section:', 'memberhub' ); ?></h2>
	<p class="block-desc mb-2"><?php esc_html_e( 'ONLY MEMBERS can buy these products, view prices and can access the pages', 'memberhub' ); ?></p>
	
	<?php
		$args = array(
			'label'           => esc_html__( 'Show Products to this Subscription', 'memberhub' ),
			'docs'            => esc_html__( 'Only members in this subscription can access these products.', 'memberhub' ),
			'id'              => 'restrict_products',
			'type'            => 'random',
			'selected'        => $restrict_products,
			'select_type'     => 'multiple',
			'condition_class' => '',
			'options'         => Helper::get_products(),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_select_field( $args );

		$args = array(
			'label'           => esc_html__( 'Show Pages', 'memberhub' ),
			'docs'            => esc_html__( 'Only members in this subscription can access these pages.', 'memberhub' ),
			'id'              => 'restrict_contents',
			'type'            => 'random',
			'selected'        => $restrict_contents,
			'select_type'     => 'multiple',
			'condition_class' => '',
			'options'         => Helper::get_content_pages(),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_select_field( $args );
		$args = array(
			'label'   => esc_html__( 'Enable Hide Price for Non-Members', 'memberhub' ),
			'id'      => 'enable_hide_price',
			'checked' => $enable_hide_price,
		);
		membership_checkbox_field( $args );
		$condition_hide_price = $enable_hide_price == 'yes' ? '' : 'd-none';

		$args = array(
			'label'           => esc_html__( 'Hide price from Non-Members', 'memberhub' ),
			'docs'            => esc_html__( 'Only members of this subscription can see the price of these products.', 'memberhub' ),
			'id'              => 'restrict_prices',
			'type'            => 'random',
			'selected'        => $restrict_prices,
			'select_type'     => 'multiple',
			'condition_class' => 'enable_hide_price '.$condition_hide_price ,
			'options'         => Helper::get_products(),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_select_field( $args );

		$args = array(
			'label'           => esc_html__( 'Button Label', 'memberhub' ),
			'placeholder'     => '',
			'docs'            => esc_html__( 'Enter the button label shown to non-members instead of the price.', 'memberhub' ),
			'field_type'      => 'text',
			'id'              => 'hide_price_button_label',
			'condition_class' => 'enable_hide_price '.$condition_hide_price ,
			'value'           => $hide_price_button_label,
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_number_input_field( $args );

		$args = array(
			'label'           => esc_html__( 'Button Url', 'memberhub' ),
			'placeholder'     => '',
			'docs'            => esc_html__( 'Set the button link where non-members will be redirected.', 'memberhub' ),
			'field_type'      => 'text',
			'id'              => 'hide_price_button_url',
			'condition_class' => 'enable_hide_price '.$condition_hide_price ,
			'value'           => $hide_price_button_url,
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_number_input_field( $args );



		?>
	<?php endif; ?>
	<h2 class="mt-2 mb-0"><?php esc_html_e( 'Cart/Shipping Discount Section:', 'memberhub' ); ?></h2>
	<p class="block-desc mb-2"><?php esc_html_e( 'Offer Discount on total spend into specific Membership Plan', 'memberhub' ); ?></p>
	<?php
		$args = array(
			'label'   => esc_html__( 'Free Shipping', 'memberhub' ),
			'id'      => 'free_shipping',
			'checked' => $free_shipping,
		);
		membership_checkbox_field( $args );
		?>
	<div class="input-group-field bg-white">
		<div class="form-label"><?php esc_html_e( 'Cart Discount', 'memberhub' ); ?></div>
		<div class="input-group-wrapper input-group-3">
		<?php
			$args = array(
				'label'           => esc_html__( 'Cart Amount', 'memberhub' ),
				'wrapper_class'   => 'group-block',
				'placeholder'     => '',
				'field_type'      => 'text',
				'id'              => 'cart_amount',
				'condition_class' => '',
				'value'           => $cart_amount,
			);
			membership_number_input_field( $args );

			$currency = class_exists( 'WooCommerce' ) ? get_woocommerce_currency_symbol() : '';
			$args     = array(
				'label'           => esc_html__( 'Discount Type', 'memberhub' ),
				'id'              => 'cart_discount_type',
				'wrapper_class'   => 'group-block',
				'type'            => 'random',
				'selected'        => $cart_discount_type,
				'select_type'     => 'single',
				'condition_class' => '',
				'options'         => array(
					'percentage' => esc_html__( 'Percentage(%)', 'memberhub' ),
					'fix'        => esc_html__( 'Fix Discount', 'memberhub' ) . '(' . $currency . ')',
				),
			);
			membership_select_field( $args );

			$args = array(
				'label'           => esc_html__( 'Discount Amount', 'memberhub' ),
				'wrapper_class'   => 'group-block',
				'placeholder'     => '',
				'field_type'      => 'text',
				'id'              => 'cart_discount',
				'condition_class' => '',
				'value'           => $cart_discount,
			);
			membership_number_input_field( $args );
			?>
		</div>    
	</div>
</div>