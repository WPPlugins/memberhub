<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<h2><?php esc_html_e( 'Message Settings', 'memberhub' ); ?></h2>
<?php
$args = array(
	'label'       => esc_html__( 'Message for Restrict Content', 'memberhub' ),
	'placeholder' => esc_html__( 'Enter Message', 'memberhub' ),
	'docs'        => esc_html__( 'Message will be Shown to Non member and Logged Out user when access to the Content', 'memberhub' ),
	'id'          => 'non_member_text',
	'value'       => $non_member_text,
	'cols'        => '50%',
	'disable'     => Helper::is_pro_active() ? false : true,

);
membership_text_area( $args );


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

?>
<h2><?php esc_html_e( 'Content Settings', 'memberhub' ); ?></h2>
<?php
$args = array(
	'label'           => esc_html__( 'Filter searches and archives', 'memberhub' ),
	'id'              => 'filter_queries',
	'type'            => 'random',
	'select_type'     => 'single',
	'condition_class' => '',
	'selected'        => $filter_queries,
	'options'         => array(
		'yes' => esc_html__( 'Yes - Only Members will See Restricted Posts/Pages in Searches and Archives.', 'memberhub' ),
		'no'  => esc_html__( 'No - Non-Members will See Restricted Posts/Pages in Searches and Archives.', 'memberhub' ),
	),
	'disable'         => Helper::is_pro_active() ? false : true,
);

membership_select_field( $args );

