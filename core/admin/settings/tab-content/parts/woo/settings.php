<?php

if ( ! defined( 'ABSPATH' ) ) { exit; }

use Membership\Utils\Helper;

?>
<h1 class="font_bold font_18"><?php echo esc_html__( 'WooCommerce Membership Settings', 'memberhub' ); ?></h1>
<div class="documentation mb-1"><i class="doc"><?php echo esc_html__( 'Set WooCommerce Membership settings to enable offer for the members', 'memberhub' ); ?></i></div>
<?php

$args = array(
	'label'           => esc_html__( 'Hide Price Message', 'memberhub' ),
	'placeholder'     => '',
	'docs'            => esc_html__( 'Message will be display to hide price product', 'memberhub' ),
	'field_type'      => 'text',
	'id'              => 'hide_price_txt',
	'condition_class' => '',
	'value'           => $hide_price_txt,
	'disable'         => Helper::is_pro_active() ? false : true,
);
membership_number_input_field( $args );

$args = array(
	'label'   => esc_html__( 'Show Offer to Non-Member', 'memberhub' ),
	'id'      => 'non_member_offer',
	'checked' => $non_member_offer,
	'disable' => Helper::is_pro_active() ? false : true,
);
membership_checkbox_field( $args );


$non_member_offer_cond = $non_member_offer == 'yes' ? '' : 'd-none';

$args = array(
	'label'           => esc_html__( 'Message for Non-Member', 'memberhub' ),
	'placeholder'     => esc_html__( 'Enter Message for Non-Member', 'memberhub' ),
	'field_type'      => 'text',
	'id'              => 'non_member_msg',
	'value'           => $non_member_msg,
	'disable'         => Helper::is_pro_active() ? false : true,
	'condition_class' => 'non_member_offer ' . $non_member_offer_cond,
);
membership_number_input_field( $args );


$args = array(
	'label'           => esc_html__( 'Re-Direct Page', 'memberhub' ),
	'desc'            => esc_html__( 'Re-Direct to the Page if click to the Restrict page', 'memberhub' ),
	'id'              => 'redirect_content',
	'type'            => 'random',
	'select_type'     => 'single',
	'condition_class' => '',
	'selected'        => $redirect_content,
	'options'         => Helper::get_content_pages(),
	'disable'         => Helper::is_pro_active() ? false : true,
);

membership_select_field( $args );

