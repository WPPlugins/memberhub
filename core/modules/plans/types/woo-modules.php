<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

use Membership\Utils\Helper;

$is_pro = Helper::is_pro_active();
?>
<div class="woo_modules mh-access-section">

	<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
	<p class="mh-field-hint" style="color:#c0392b"><?php esc_html_e( 'WooCommerce is required for these features.', 'memberhub' ); ?></p>
	<?php else : ?>

	<?php if ( $is_pro && file_exists( \Memberhub::modules_dir() . 'plans/discounts.php' ) ) :
		include_once \Memberhub::modules_dir() . 'plans/discounts.php';
	endif; ?>

	<!-- Product Restriction Section -->
	<div class="mh-access-section-header">
		<span class="mh-access-section-title"><?php esc_html_e( 'WooCommerce Restrictions', 'memberhub' ); ?></span>
		<span class="mh-access-section-desc"><?php esc_html_e( 'Control product access for non-members.', 'memberhub' ); ?></span>
	</div>

	<?php
	$restriction_products_hidden   = ( $restriction_product_type === 'categories' ) ? 'd-none' : '';
	$restriction_categories_hidden = ( $restriction_product_type === 'categories' ) ? '' : 'd-none';
	$restriction_redirect_hidden   = ( $restriction_type === 'redirection' ) ? '' : 'd-none';
	?>

	<!-- Product Type -->
	<div class="mh-field-group">
		<label class="mh-label" for="restriction_product_type">
			<?php esc_html_e( 'Restrict By', 'memberhub' ); ?>
			<?php if ( ! $is_pro ) : ?><span class="mh-pro-badge">Pro</span><?php endif; ?>
		</label>
		<select id="restriction_product_type" name="restriction_product_type"
			class="mh-select<?php echo ! $is_pro ? ' mh-select--disabled' : ''; ?>"
			<?php echo ! $is_pro ? 'disabled' : ''; ?>>
			<option value="products"   <?php selected( $restriction_product_type, 'products' ); ?>><?php esc_html_e( 'Products', 'memberhub' ); ?></option>
			<option value="categories" <?php selected( $restriction_product_type, 'categories' ); ?>><?php esc_html_e( 'Categories', 'memberhub' ); ?></option>
		</select>
		<span class="mh-field-hint"><?php esc_html_e( 'Restrict individual products or all products in selected categories.', 'memberhub' ); ?></span>
	</div>

	<!-- Select Products -->
	<div class="mh-field-group restriction_products_wrap <?php echo esc_attr( $restriction_products_hidden ); ?>">
		<label class="mh-label" for="restriction_products">
			<?php esc_html_e( 'Select Products', 'memberhub' ); ?>
			<?php if ( ! $is_pro ) : ?><span class="mh-pro-badge">Pro</span><?php endif; ?>
		</label>
		<select id="restriction_products" name="restriction_products"
			class="mh-select<?php echo ! $is_pro ? ' mh-select--disabled' : ''; ?>"
			multiple <?php echo ! $is_pro ? 'disabled' : ''; ?>>
			<?php foreach ( Helper::get_products() as $key => $label ) :
				$sel = is_array( $restriction_products ) ? in_array( $key, $restriction_products ) : $key == $restriction_products;
			?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php echo $sel ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<!-- Select Categories -->
	<div class="mh-field-group restriction_categories_wrap <?php echo esc_attr( $restriction_categories_hidden ); ?>">
		<label class="mh-label" for="restriction_categories">
			<?php esc_html_e( 'Select Categories', 'memberhub' ); ?>
			<?php if ( ! $is_pro ) : ?><span class="mh-pro-badge">Pro</span><?php endif; ?>
		</label>
		<select id="restriction_categories" name="restriction_categories"
			class="mh-select<?php echo ! $is_pro ? ' mh-select--disabled' : ''; ?>"
			multiple <?php echo ! $is_pro ? 'disabled' : ''; ?>>
			<?php foreach ( Helper::get_categories() as $key => $label ) :
				$sel = is_array( $restriction_categories ) ? in_array( $key, $restriction_categories ) : $key == $restriction_categories;
			?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php echo $sel ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<!-- Restriction Type -->
	<div class="mh-field-group">
		<label class="mh-label" for="restriction_type">
			<?php esc_html_e( 'Restriction Type', 'memberhub' ); ?>
			<?php if ( ! $is_pro ) : ?><span class="mh-pro-badge">Pro</span><?php endif; ?>
		</label>
		<select id="restriction_type" name="restriction_type"
			class="mh-select<?php echo ! $is_pro ? ' mh-select--disabled' : ''; ?>"
			<?php echo ! $is_pro ? 'disabled' : ''; ?>>
			<option value="not_purchasable"   <?php selected( $restriction_type, 'not_purchasable' ); ?>><?php esc_html_e( 'Not Purchasable', 'memberhub' ); ?></option>
			<option value="alternate_content" <?php selected( $restriction_type, 'alternate_content' ); ?>><?php esc_html_e( 'Alternate Content', 'memberhub' ); ?></option>
			<option value="redirection"       <?php selected( $restriction_type, 'redirection' ); ?>><?php esc_html_e( 'Redirection', 'memberhub' ); ?></option>
		</select>
	</div>

	<!-- Redirection URL (shown when restriction_type = redirection) -->
	<div class="mh-field-group restriction_redirect_url_wrap <?php echo esc_attr( $restriction_redirect_hidden ); ?>">
		<label class="mh-label" for="restriction_redirect_url"><?php esc_html_e( 'Redirection URL', 'memberhub' ); ?></label>
		<input type="text" id="restriction_redirect_url" name="restriction_redirect_url"
			value="<?php echo esc_attr( $restriction_redirect_url ); ?>"
			placeholder="https://"
			class="mh-input"
			<?php echo ! $is_pro ? 'disabled' : ''; ?>>
		<span class="mh-field-hint"><?php esc_html_e( 'Redirect non-members to this URL.', 'memberhub' ); ?></span>
	</div>

	<!-- Button Text (shown when redirection) -->
	<div class="mh-field-group restriction_redirect_url_wrap <?php echo esc_attr( $restriction_redirect_hidden ); ?>">
		<label class="mh-label" for="restriction_redirect_button_text"><?php esc_html_e( 'Button Text', 'memberhub' ); ?></label>
		<input type="text" id="restriction_redirect_button_text" name="restriction_redirect_button_text"
			value="<?php echo esc_attr( $restriction_redirect_button_text ); ?>"
			placeholder="<?php esc_attr_e( 'View Product', 'memberhub' ); ?>"
			class="mh-input"
			<?php echo ! $is_pro ? 'disabled' : ''; ?>>
	</div>

	<!-- Visibility toggles -->
	<div class="mh-toggle-row">
		<div class="mh-toggle-item">
			<label class="input-section custom-switcher">
				<input type="checkbox" id="restriction_hide_price" name="restriction_hide_price"
					value="restriction_hide_price" class="switcher-ui-toggle"
					<?php checked( $restriction_hide_price, 'yes' ); ?>
					<?php echo ! $is_pro ? 'disabled' : ''; ?>>
				<span class="slider round"></span>
			</label>
			<div class="mh-toggle-label">
				<div class="mh-toggle-title">
					<strong><?php esc_html_e( 'Hide Price', 'memberhub' ); ?></strong>
					<?php if ( ! $is_pro ) : ?><span class="mh-pro-badge">Pro</span><?php endif; ?>
				</div>
				<span class="mh-field-hint"><?php esc_html_e( 'Hide product price from non-members.', 'memberhub' ); ?></span>
			</div>
		</div>
		<div class="mh-toggle-item">
			<label class="input-section custom-switcher">
				<input type="checkbox" id="restriction_hide_description" name="restriction_hide_description"
					value="restriction_hide_description" class="switcher-ui-toggle"
					<?php checked( $restriction_hide_description, 'yes' ); ?>
					<?php echo ! $is_pro ? 'disabled' : ''; ?>>
				<span class="slider round"></span>
			</label>
			<div class="mh-toggle-label">
				<div class="mh-toggle-title">
					<strong><?php esc_html_e( 'Hide Description', 'memberhub' ); ?></strong>
					<?php if ( ! $is_pro ) : ?><span class="mh-pro-badge">Pro</span><?php endif; ?>
				</div>
				<span class="mh-field-hint"><?php esc_html_e( 'Hide product description from non-members.', 'memberhub' ); ?></span>
			</div>
		</div>
		<div class="mh-toggle-item">
			<label class="input-section custom-switcher">
				<input type="checkbox" id="restriction_hide_short_description" name="restriction_hide_short_description"
					value="restriction_hide_short_description" class="switcher-ui-toggle"
					<?php checked( $restriction_hide_short_description, 'yes' ); ?>
					<?php echo ! $is_pro ? 'disabled' : ''; ?>>
				<span class="slider round"></span>
			</label>
			<div class="mh-toggle-label">
				<div class="mh-toggle-title">
					<strong><?php esc_html_e( 'Hide Short Description', 'memberhub' ); ?></strong>
					<?php if ( ! $is_pro ) : ?><span class="mh-pro-badge">Pro</span><?php endif; ?>
				</div>
				<span class="mh-field-hint"><?php esc_html_e( 'Hide product short description from non-members.', 'memberhub' ); ?></span>
			</div>
		</div>
	</div>

	<!-- Cart/Shipping Discount -->
	<div class="mh-access-section-header" style="margin-top:8px">
		<span class="mh-access-section-title"><?php esc_html_e( 'Cart & Shipping', 'memberhub' ); ?></span>
	</div>

	<div class="mh-toggle-item">
		<label class="input-section custom-switcher">
			<input type="checkbox" id="free_shipping" name="free_shipping"
				value="free_shipping" class="switcher-ui-toggle"
				<?php checked( $free_shipping, 'yes' ); ?>>
			<span class="slider round"></span>
		</label>
		<div class="mh-toggle-label">
			<strong><?php esc_html_e( 'Free Shipping', 'memberhub' ); ?></strong>
			<span class="mh-field-hint"><?php esc_html_e( 'Grant free shipping to members on this plan.', 'memberhub' ); ?></span>
		</div>
	</div>

	<div class="mh-field-group">
		<label class="mh-label"><?php esc_html_e( 'Cart Discount', 'memberhub' ); ?></label>
		<div class="mh-side-by-side">
			<div class="mh-field-group">
				<label class="mh-label" style="font-size:12px;color:#888" for="cart_discount_type"><?php esc_html_e( 'Type', 'memberhub' ); ?></label>
				<?php $currency = class_exists( 'WooCommerce' ) ? get_woocommerce_currency_symbol() : ''; ?>
				<select id="cart_discount_type" name="cart_discount_type" class="mh-select">
					<option value="percentage" <?php selected( $cart_discount_type, 'percentage' ); ?>><?php esc_html_e( 'Percentage (%)', 'memberhub' ); ?></option>
					<option value="fix"        <?php selected( $cart_discount_type, 'fix' ); ?>><?php echo esc_html__( 'Fixed', 'memberhub' ) . ( $currency ? ' (' . esc_html( $currency ) . ')' : '' ); ?></option>
				</select>
			</div>
			<div class="mh-field-group">
				<label class="mh-label" style="font-size:12px;color:#888" for="cart_discount"><?php esc_html_e( 'Amount', 'memberhub' ); ?></label>
				<input type="number" id="cart_discount" name="cart_discount"
					value="<?php echo esc_attr( $cart_discount ?: '' ); ?>"
					min="0" step="0.01" class="mh-input" placeholder="0">
			</div>
		</div>
	</div>

	<?php endif; // WooCommerce check ?>
</div>
