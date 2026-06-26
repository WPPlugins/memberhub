<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Membership\Core\Models\Plans as PlansModel;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// subscription registration form
?>
<div class="input-group-field bg-white">
	<div class="form-label"><?php esc_html_e( 'Subscription Form', 'memberhub' ); ?></div>
	<div class="input-group-wrapper shortcode-block input-group-auto-4" data-name="reg_form">
	<?php
		$args = array(
			'wrapper_class'   => 'shortcode_value group-block',
			'label'           => esc_html__( 'Select Style', 'memberhub' ),
			'desc'            => esc_html__( 'Select subscription form style', 'memberhub' ),
			'id'              => 'template',
			'type'            => 'template',
			'selected'        => '',
			'select_type'     => 'single',
			'data_label'      => 'template',
			'condition_class' => '',
			'options'         => array(1,2,3),
		);
		membership_select_field( $args );

		$args = array(
			'wrapper_class'   => 'shortcode_value group-block',
			'label'           => esc_html__( 'Select Subscription', 'memberhub' ),
			'desc'            => esc_html__( 'Selected subscription will be displayed in the registration form', 'memberhub' ),
			'id'              => 'short_code_module',
			'type'            => 'random',
			'selected'        => '',
			'select_type'     => 'multiple',
			'data_label'      => 'subscriptions',
			'condition_class' => '',
			'options'         => PlansModel::packages_by_modules(),
		);
		membership_select_field( $args );

		$args = array(
			'label'         => esc_html__( 'Copy the Shortcode', 'memberhub' ),
			'docs'          => esc_html__( 'Place the shortcode in any pages to show subscription form. Default showing all subscriptions.', 'memberhub' ),
			'field_type'    => 'text',
			'wrapper_class' => 'group-block',
			'id'            => 'full_input',
			'input_class'   => 'full_input',
			'value'         => "[reg_form subscriptions='']",
		);
		membership_number_input_field( $args );

		$args = array(
			'btn_txt'       => esc_html__( 'Copy', 'memberhub' ),
			'field_type'    => 'button',
			'btn_class'     => 'button button-primary',
			'wrapper_class' => 'generate-block group-block center-align',
			'id'            => 'reg-form',
		);
		membership_btn_field( $args );
		?>
	</div>    
</div>

