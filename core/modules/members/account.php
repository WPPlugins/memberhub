<?php

namespace Membership\Core\Modules\Members;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Membership\Core\Models\Members;
use Membership\Core\Models\Plans as PlanModel;
use Membership\Core\Modules\Members\Emails\Send_Email;
use Membership\Utils\Helper;
use Membership\Utils\Singleton;

class Account {

    use Singleton;

    /**
     * Initialize hooks
     */
    public function init() {

        // Register endpoint
        add_action( 'init', [ $this, 'register_endpoint' ] );

        // Add menu items
        add_filter( 'woocommerce_account_menu_items', [ $this, 'add_menu_item' ] );
        add_filter( 'user_registration_account_menu_items', [ $this, 'add_menu_item' ] );

        // Endpoint content
        add_action(
            'woocommerce_account_memberhub-details_endpoint',
            [ $this, 'membership_content' ]
        );

        add_action(
            'user_registration_memberhub-details_endpoint_content',
            [ $this, 'membership_content' ]
        );

        // Membership check on login
        add_action( 'wp_login', [ $this, 'check_membership_limit' ], 10, 2 );

        // Handle cancellation
        add_action( 'template_redirect', [ $this, 'cancel_membership' ] );
    }

    /**
     * Register My Account endpoint
     */
    public function register_endpoint() {
        add_rewrite_endpoint( 'memberhub-details', EP_ROOT | EP_PAGES );
    }

    /**
     * Check membership on login
     */
    public function check_membership_limit( $user_login, $user ) {
        if ( empty( $user ) ) {
            return;
        }

        return $this->get_plan_details( $user->ID );
    }

    /**
     * Get member plan details
     */
    public function get_plan_details( $user_id = null ) {

        $user_id = $user_id ?: get_current_user_id();
        if ( ! $user_id ) {
            return [];
        }

        $plan_details = get_user_meta( $user_id, MH_MEM_PLAN_DETAILS, true );
        if ( empty( $plan_details ) ) {
            return [];
        }

        $plan_details = PlanModel::instance()->plan_expire_status( $plan_details );

        if ( ! empty( $plan_details['member_id'] ) ) {
            $member = Members::instance()->get_single_data( $plan_details['member_id'] );
            return array_merge( $plan_details, $member );
        }

        return $plan_details;
    }

    /**
     * Add Membership menu item
     */
    public function add_menu_item( $items ) {

        if ( empty( $this->get_plan_details() ) ) {
            return $items;
        }

        $new_items = [];

        foreach ( $items as $key => $label ) {
            if ( 'customer-logout' === $key ) {
                $new_items['memberhub-details'] = esc_html__( 'Membership', 'memberhub' );
            }
            $new_items[ $key ] = $label;
        }

        return $new_items;
    }

    /**
     * Render endpoint content
     */
    public function membership_content() {
        Helper::um_get_template(
            'modules_dir',
            'members/views/plan-details.php'
        );
    }

    /**
     * Handle membership cancellation
     */
    public function cancel_membership() {

        if (
            empty( $_POST['cancel_membership'] ) ||
            ! is_user_logged_in()
        ) {
            return;
        }

        Helper::instance()->verify_nonce(
            'um-account-nonce',
            sanitize_key( $_POST['um-account-nonce'] )
        );

        if ( 'cancel-membership' !== sanitize_key( $_POST['cancel_membership'] ) ) {
            return;
        }

        $user_id      = get_current_user_id();
        $plan_details = get_user_meta( $user_id, MH_MEM_PLAN_DETAILS, true );

        if ( empty( $plan_details['member_id'] ) ) {
            return;
        }

        $member_id = $plan_details['member_id'];

        update_post_meta( $member_id, 'status', MH_MEMBER_CANCEL_STATUS );
        update_user_meta( $member_id, MH_NEW_MEM_MAIL_SENT, '' );

        $this->send_cancel_email( $user_id, $plan_details['plan_id'] );

        wp_safe_redirect( wc_get_account_endpoint_url( 'dashboard' ) );
        exit;
    }

    /**
     * Send cancellation email
     */
    private function send_cancel_email( $user_id, $plan_id ) {

        extract( Helper::get_settings() );

        $args = [
            'data'      => [ 'mail_type' => 'cancel_membership' ],
            'recipient' => get_userdata( $user_id )->user_email,
            'subject'   => $cancel_subject,
            'title'     => $cancel_title,
            'message'   => self::cancel_member_mail_body( $plan_id, $cancel_message ),
        ];

        return ( new Send_Email( $args ) )->send();
    }

    /**
     * Email body
     */
    public static function cancel_member_mail_body( $plan_id, $cancel_message ) {

        $plan_name = get_post_meta( $plan_id, 'plan_name', true );

        $default_body = sprintf(
            '<p>%s <strong>%s</strong> %s</p>',
            esc_html__( 'You have cancelled membership from', 'memberhub' ),
            esc_html( $plan_name ),
            esc_html__( 'plan.', 'memberhub' )
        );

        $body = $cancel_message ?: $default_body;
        $body = Helper::add_template_tags( $plan_name, $body );

        return '<h2>' . esc_html__( 'Membership Cancellation', 'memberhub' ) . '</h2>' . $body;
    }
}
