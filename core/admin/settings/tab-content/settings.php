<?php

use Membership\Utils\Helper;

 if ( ! defined( 'ABSPATH' ) ) {
	exit; }

$args = array(
	'label'   => esc_html__( 'Enable Membership Plan', 'memberhub' ),
	'id'      => 'is_enable_membership',
	'checked' => ( $is_enable_membership == 'default' || $is_enable_membership == 'yes' ) ? 'yes' : '',
);

membership_checkbox_field( $args );

$non_member_offer_cond = $non_member_offer == 'yes' ? '' : 'd-none';
$html = '<ul class="doc_list">
			<li>
				<strong>'.esc_html__('Subscription Level','memberhub').':</strong> <a href="'.esc_url(admin_url().'admin.php?page=um-plans&plan=new-plan').'" target="_blank">
				'.	esc_html__('Create Subscription Level','memberhub').'</a> '. 
					esc_html__('based on','memberhub').'  <strong>'.
					esc_html__('Purchase Subscription Package','memberhub').',</strong>
				 <strong>'.esc_html__('Purchase a Specific Product','memberhub').',</strong> 
				 <strong>'.esc_html__('Based Total Cart Amount','memberhub').'</strong>.
				<i>'.esc_html__('Note: Recurring Subscription will work only for "Purchase Subscription Package','memberhub').'</i>"
			</li>
			<li>
				<strong>'.esc_html__('WooCommerce Subscription','memberhub').':</strong> '.esc_html__('Visit','memberhub').'
				<a href="'.esc_url('https://docs.wpbens.com/docs/memberhub/tutorial/create-subscription-product/').'" target="_blank">
				'.esc_html__('Documentation','memberhub' ).'</a> '
				.esc_html__('to create WooCommerce Subscription with recurring payment','memberhub').'
			</li>
		</ul>';


$args = array(
    'label'     => esc_html__('Subscription Type','memberhub'),
    'id'        => 'plan_cost',
    'docs'      => Helper::kses( $html ),
    'condition_class'   => '',
    'select_type'       => 'single',
    'type'              => 'random',
    'disable_key'       => array(),
    'selected'          => $plan_cost,
    'options'           => array(
        'subscription'  => esc_html__('Purchase Subscription Package','memberhub'), 
        'amount'        => esc_html__('Purchase Amount','memberhub'),
        'product'       => esc_html__('Purchase Specific Product','memberhub') 
    )
);
membership_select_field( $args );