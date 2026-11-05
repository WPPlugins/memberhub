<?php

if ( ! defined( 'ABSPATH' ) ) { exit; }

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$is_pro                = Helper::is_pro_active();
$pro_url               = 'https://wpbens.com/plugin/memberhub';
$non_member_offer_cond = 'yes' === $non_member_offer ? '' : 'd-none';
$hide_prices_cond      = 'yes' === $hide_prices ? '' : 'd-none';
$hide_products_sel     = ! empty( $hide_prices_products ) ? (array) $hide_prices_products : array( 'all' );
$hide_roles_sel        = ! empty( $hide_prices_user_role ) ? (array) $hide_prices_user_role : array( 'all' );

$product_options = array( 'all' => esc_html__( 'All products', 'memberhub' ) ) + Helper::get_products();
$user_roles      = array( 'all' => esc_html__( 'All roles', 'memberhub' ) );
foreach ( wp_roles()->roles as $role_key => $role ) {
	$user_roles[ $role_key ] = translate_user_role( $role['name'] );
}
?>
<div class="mh-set">

	<!-- Non-member offer -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'Offer for non-members', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Encourage shoppers to join by showing a message on product pages.', 'memberhub' ); ?></p>
		</header>

		<div class="mh-set-card">
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="non_member_offer"><?php esc_html_e( 'Show offer to non-members', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Display a membership offer message to visitors who are not members.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control mh-set-control--end">
					<label class="mh-set-switch">
						<input type="checkbox" name="non_member_offer" id="non_member_offer" value="yes" <?php checked( $non_member_offer, 'yes' ); ?> />
						<span class="mh-set-switch-track" aria-hidden="true"></span>
					</label>
				</div>
			</div>

			<div class="mh-set-row non_member_offer <?php echo esc_attr( $non_member_offer_cond ); ?>">
				<div class="mh-set-info">
					<label class="mh-set-label" for="non_member_msg"><?php esc_html_e( 'Offer message', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Shown to non-members on product pages. Links and basic formatting are supported.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<?php
					wp_editor(
						$non_member_msg,
						'non_member_msg',
						array(
							'textarea_name' => 'non_member_msg',
							'textarea_rows' => 5,
							'media_buttons' => false,
							'teeny'         => true,
							'quicktags'     => true,
						)
					);
					?>
				</div>
			</div>
		</div>
	</section>

	<!-- Price visibility -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2>
				<?php esc_html_e( 'Price visibility', 'memberhub' ); ?>
				<?php if ( ! $is_pro ) : ?>
					<a class="mh-set-pro" href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Pro', 'memberhub' ); ?></a>
				<?php endif; ?>
			</h2>
			<p><?php esc_html_e( 'Hide product prices from logged-out visitors to drive signups.', 'memberhub' ); ?></p>
		</header>

		<div class="mh-set-card <?php echo $is_pro ? '' : 'mh-set-card--locked'; ?>">
			<?php if ( ! $is_pro ) : ?>
				<div class="mh-set-locked-note">
					<span><?php esc_html_e( 'Price visibility rules are available in MemberHub Pro.', 'memberhub' ); ?></span>
					<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Upgrade to Pro', 'memberhub' ); ?> &rarr;</a>
				</div>
			<?php endif; ?>

			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="hide_prices"><?php esc_html_e( 'Hide prices', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Replace prices with a login prompt for logged-out visitors.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control mh-set-control--end">
					<label class="mh-set-switch">
						<input type="checkbox" name="hide_prices" id="hide_prices" value="yes" <?php checked( $hide_prices, 'yes' ); ?> <?php disabled( ! $is_pro ); ?> />
						<span class="mh-set-switch-track" aria-hidden="true"></span>
					</label>
				</div>
			</div>

			<div class="mh-set-row hide_prices <?php echo esc_attr( $hide_prices_cond ); ?>">
				<div class="mh-set-info">
					<label class="mh-set-label" for="hide_prices_products"><?php esc_html_e( 'Products', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Which products have their price hidden.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<select name="hide_prices_products" id="hide_prices_products" data-option="hide_prices_products" multiple <?php disabled( ! $is_pro ); ?>>
						<?php foreach ( $product_options as $product_id => $product_name ) : ?>
							<option value="<?php echo esc_attr( $product_id ); ?>" <?php selected( in_array( (string) $product_id, array_map( 'strval', $hide_products_sel ), true ) ); ?>><?php echo esc_html( $product_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>

			<div class="mh-set-row hide_prices <?php echo esc_attr( $hide_prices_cond ); ?>">
				<div class="mh-set-info">
					<label class="mh-set-label" for="hide_prices_user_role"><?php esc_html_e( 'User roles', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Roles the price is hidden from.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<select name="hide_prices_user_role" id="hide_prices_user_role" data-option="hide_prices_user_role" multiple <?php disabled( ! $is_pro ); ?>>
						<?php foreach ( $user_roles as $role_key => $role_name ) : ?>
							<option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( in_array( (string) $role_key, array_map( 'strval', $hide_roles_sel ), true ) ); ?>><?php echo esc_html( $role_name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</div>
	</section>

</div>
