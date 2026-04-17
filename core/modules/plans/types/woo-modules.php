<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Utils\Helper;

$hide_woo_block = $level_type == 'woo_modules' ? '' : 'd-none';
?>
<div class="woo_modules <?php echo esc_attr( $hide_woo_block ); ?>">
	<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
		<p class="block-desc"><?php esc_html_e( 'WooCommerce is required for these features. Please install and activate WooCommerce.', 'memberhub' ); ?></p>
	<?php else : ?>
	<?php if(class_exists('MemberhubPro')): ?>
	<h2 class="mt-2 mb-0"><?php esc_html_e( 'Product Discount Section:', 'memberhub' ); ?></h2>
	<p class="block-desc mb-2"><?php esc_html_e( 'Offer Discount to specific product or categories into Membership Plan', 'memberhub' ); ?></p>
	<?php
	if ( file_exists( \Memberhub::modules_dir() . 'plans/discounts.php' ) ) {
		include_once \Memberhub::modules_dir() . 'plans/discounts.php';
	}
	?>
	<?php endif; ?>
	<h2 class="mt-2 mb-0"><?php esc_html_e( 'Product Restriction Section:', 'memberhub' ); ?></h2>
	<p class="block-desc mb-2"><?php esc_html_e( 'Control product access, price, and description visibility for non-members.', 'memberhub' ); ?></p>
	<?php
		$args = array(
			'label'           => esc_html__( 'Product Type', 'memberhub' ),
			'docs'            => esc_html__( 'Select "Products" to restrict individual products, or "Categories" to restrict all products in selected categories.', 'memberhub' ),
			'id'              => 'restriction_product_type',
			'type'            => 'random',
			'selected'        => $restriction_product_type,
			'select_type'     => 'single',
			'condition_class' => '',
			'options'         => array(
				'products'   => esc_html__( 'Products', 'memberhub' ),
				'categories' => esc_html__( 'Categories', 'memberhub' ),
			),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_select_field( $args );

		$restriction_products_hidden   = ( $restriction_product_type === 'categories' ) ? 'd-none' : '';
		$restriction_categories_hidden = ( $restriction_product_type === 'categories' ) ? '' : 'd-none';

		$args = array(
			'label'           => esc_html__( 'Select Products', 'memberhub' ),
			'docs'            => esc_html__( 'Select the products to restrict. Leave empty to apply to all products.', 'memberhub' ),
			'id'              => 'restriction_products',
			'type'            => 'random',
			'selected'        => $restriction_products,
			'select_type'     => 'multiple',
			'condition_class' => 'restriction_products_wrap ' . $restriction_products_hidden,
			'options'         => Helper::get_products(),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_select_field( $args );

		$args = array(
			'label'           => esc_html__( 'Select Categories', 'memberhub' ),
			'docs'            => esc_html__( 'Select the product categories to restrict. Leave empty to apply to all categories.', 'memberhub' ),
			'id'              => 'restriction_categories',
			'type'            => 'random',
			'selected'        => $restriction_categories,
			'select_type'     => 'multiple',
			'condition_class' => 'restriction_categories_wrap ' . $restriction_categories_hidden,
			'options'         => Helper::get_categories(),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_select_field( $args );

		$args = array(
			'label'           => esc_html__( 'Restriction Type', 'memberhub' ),
			'docs'            => sprintf( __( 'Not Purchasable: hides Add to Cart. Alternate Content: hides Add to Cart and shows custom content — <a href="%s" target="_blank">add Alternative Content</a>. Redirection: redirects non-members to a different URL.', 'memberhub' ), esc_url( admin_url( 'admin.php?page=um-settings#product-membership' ) ) ),
			'id'              => 'restriction_type',
			'type'            => 'random',
			'selected'        => $restriction_type,
			'select_type'     => 'single',
			'condition_class' => '',
			'options'         => array(
				'not_purchasable'   => esc_html__( 'Not Purchasable', 'memberhub' ),
				'alternate_content' => esc_html__( 'Alternate Content', 'memberhub' ),
				'redirection'       => esc_html__( 'Redirection', 'memberhub' ),
			),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_select_field( $args );

		$restriction_redirect_hidden = ( $restriction_type === 'redirection' ) ? '' : 'd-none';
		?>
		<div class="single-block restriction_redirect_url_wrap <?php echo esc_attr( $restriction_redirect_hidden ); ?>">
			<label class="form-label" for="restriction_redirect_url"><?php esc_html_e( 'Redirection URL', 'memberhub' ); ?></label>
			<div class="input-wrap" style="flex:1;margin-left:20px;">
				<div class="full-section" style="width:100%;">
					<input type="text" name="restriction_redirect_url" id="restriction_redirect_url"
						value="<?php echo esc_attr( $restriction_redirect_url ); ?>"
						placeholder="https://"
						<?php echo Helper::is_pro_active() ? '' : 'disabled'; ?> />
				</div>
				<div class="docs"><?php esc_html_e( 'Enter the URL to redirect non-members who visit the restricted product page.', 'memberhub' ); ?></div>
			</div>
		</div>
		<?php
		$args = array(
			'label'           => esc_html__( 'Button Text', 'memberhub' ),
			'docs'            => esc_html__( 'Label shown on the redirect button. Defaults to "View Product" if left empty.', 'memberhub' ),
			'field_type'      => 'text',
			'id'              => 'restriction_redirect_button_text',
			'condition_class' => 'restriction_redirect_url_wrap ' . $restriction_redirect_hidden,
			'value'           => $restriction_redirect_button_text,
			'placeholder'     => esc_html__( 'View Product', 'memberhub' ),
			'disable'         => Helper::is_pro_active() ? false : true,
		);
		membership_number_input_field( $args );

		$args = array(
			'label'   => esc_html__( 'Hide Price', 'memberhub' ),
			'docs'    => esc_html__( 'Enable to hide the product price from non-members.', 'memberhub' ),
			'id'      => 'restriction_hide_price',
			'checked' => $restriction_hide_price,
			'disable' => Helper::is_pro_active() ? false : true,
		);
		membership_checkbox_field( $args );

		$args = array(
			'label'   => esc_html__( 'Hide Description', 'memberhub' ),
			'docs'    => esc_html__( 'Enable to hide the product description from non-members.', 'memberhub' ),
			'id'      => 'restriction_hide_description',
			'checked' => $restriction_hide_description,
			'disable' => Helper::is_pro_active() ? false : true,
		);
		membership_checkbox_field( $args );

		$args = array(
			'label'   => esc_html__( 'Hide Short Description', 'memberhub' ),
			'docs'    => esc_html__( 'Enable to hide the product short description from non-members.', 'memberhub' ),
			'id'      => 'restriction_hide_short_description',
			'checked' => $restriction_hide_short_description,
			'disable' => Helper::is_pro_active() ? false : true,
		);
		membership_checkbox_field( $args );
	?>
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
	<?php endif; // WooCommerce check ?>
</div>