<?php

if ( ! defined( 'ABSPATH' ) ) { exit; }

use Membership\Utils\Helper;

?>
<h1 class="font_bold font_18"><?php esc_html_e( 'WooCommerce Membership Settings', 'memberhub' ); ?></h1>
<p class="block-desc mb-2"><?php esc_html_e( 'Configure WooCommerce product restrictions and membership-based settings.', 'memberhub' ); ?></p>
<?php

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


