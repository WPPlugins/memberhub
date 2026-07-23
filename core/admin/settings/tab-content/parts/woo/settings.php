<?php

if ( ! defined( 'ABSPATH' ) ) { exit; }

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

?>
<div class="mh-section-header mb-2">
	<h1 class="font_bold"><?php esc_html_e( 'WooCommerce Membership Settings', 'memberhub' ); ?></h1>
	<p class="block-desc"><?php esc_html_e( 'Configure WooCommerce product restrictions and membership-based settings.', 'memberhub' ); ?></p>
</div>
<?php

$args = array(
	'label'   => esc_html__( 'Show Offer to Non-Member', 'memberhub' ),
	'id'      => 'non_member_offer',
	'checked' => $non_member_offer,
);
membership_checkbox_field( $args );


$non_member_offer_cond = $non_member_offer == 'yes' ? '' : 'd-none';

$args = array(
	'label'           => esc_html__( 'Message for Non-Member', 'memberhub' ),
	'id'              => 'non_member_msg',
	'value'           => $non_member_msg,
	'condition_class' => 'non_member_offer ' . $non_member_offer_cond,
	'settings'        => array(
		'textarea_name' => 'non_member_msg',
		'textarea_rows' => 5,
		'media_buttons' => false,
		'teeny'         => true,
		'quicktags'     => true,
	),
);
membership_wp_editor( $args );

$args = array(
	'label'   => esc_html__( 'Hide Prices', 'memberhub' ),
	'id'      => 'hide_prices',
	'checked' => $hide_prices,
	'docs'    => esc_html__( 'Hide price for Logged out user', 'memberhub' ),
	'disable' => Helper::is_pro_active() ? false : true,
);
membership_checkbox_field( $args );

$hide_prices_cond = $hide_prices == 'yes' ? '' : 'd-none';

$args = array(
	'label'           => esc_html__( 'Product List', 'memberhub' ),
	'id'              => 'hide_prices_products',
	'type'            => 'random',
	'select_type'     => 'multiple',
	'selected'        => ! empty( $hide_prices_products ) ? $hide_prices_products : array( 'all' ),
	'data_label'      => 'hide_prices_products',
	'options'         => array( 'all' => esc_html__( 'All Products', 'memberhub' ) ) + Helper::get_products(),
	'docs'            => esc_html__( 'Select products to hide price for the selected members', 'memberhub' ),
	'condition_class' => 'hide_prices ' . $hide_prices_cond,
	'disable'         => Helper::is_pro_active() ? false : true,
);
membership_select_field( $args );

$user_roles = array( 'all' => esc_html__( 'All', 'memberhub' ) );
foreach ( wp_roles()->roles as $role_key => $role ) {
	$user_roles[ $role_key ] = translate_user_role( $role['name'] );
}

$args = array(
	'label'           => esc_html__( 'User Role', 'memberhub' ),
	'id'              => 'hide_prices_user_role',
	'type'            => 'random',
	'select_type'     => 'multiple',
	'selected'        => ! empty( $hide_prices_user_role ) ? $hide_prices_user_role : array( 'all' ),
	'data_label'      => 'hide_prices_user_role',
	'options'         => $user_roles,
	'condition_class' => 'hide_prices ' . $hide_prices_cond,
	'disable'         => Helper::is_pro_active() ? false : true,
);
membership_select_field( $args );

$args = array(
	'label'    => esc_html__( 'Alternative Content for Restricted Product', 'memberhub' ),
	'id'       => 'alternative_content',
	'value'    => $alternative_content,
	'settings' => array(
		'textarea_name' => 'alternative_content',
		'media_buttons' => false,
		'teeny'         => false,
		'quicktags'     => true,
	),
);
membership_wp_editor( $args );


