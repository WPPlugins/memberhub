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

    /** Whether the dashboard two-column wrapper was opened. */
    private $dashboard_open = false;

    /**
     * Initialize hooks
     */
    public function init() {

        // Register endpoint
        add_action( 'init', [ $this, 'register_endpoint' ] );

        // Add menu items
        add_filter( 'woocommerce_account_menu_items', [ $this, 'add_menu_item' ] );
        add_filter( 'user_registration_account_menu_items', [ $this, 'add_menu_item' ] );

        // Inject styled nav into the WooCommerce account nav slot
        add_action( 'woocommerce_before_account_navigation', [ $this, 'render_styled_woo_nav' ], 5 );

        // Dashboard layout wrappers (sidebar + main)
        add_action( 'woocommerce_account_memberhub-details_endpoint',          [ $this, 'output_dashboard_open' ],  5  );
        add_action( 'woocommerce_account_memberhub-details_endpoint',          [ $this, 'output_dashboard_close' ], 35 );
        add_action( 'user_registration_memberhub-details_endpoint_content',    [ $this, 'output_dashboard_open' ],  5  );
        add_action( 'user_registration_memberhub-details_endpoint_content',    [ $this, 'output_dashboard_close' ], 35 );

        // Endpoint content
        add_action(
            'woocommerce_account_memberhub-details_endpoint',
            [ $this, 'membership_content' ]
        );
        add_action(
            'woocommerce_account_memberhub-details_endpoint',
            [ $this, 'membership_details_style_overrides' ],
            30
        );

        add_action(
            'user_registration_memberhub-details_endpoint_content',
            [ $this, 'membership_content' ]
        );
        add_action(
            'user_registration_memberhub-details_endpoint_content',
            [ $this, 'membership_details_style_overrides' ],
            30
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

        if ( 'yes' !== get_option( 'memberhub_memberhub_details_endpoint_flushed' ) ) {
            flush_rewrite_rules( false );
            update_option( 'memberhub_memberhub_details_endpoint_flushed', 'yes', false );
        }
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
     * Get member plan details.
     * Prefers the most recently created ACTIVE membership record for the user.
     * Falls back to stored meta only when no better record is found.
     */
    public function get_plan_details( $user_id = null ) {

        $user_id = $user_id ?: get_current_user_id();
        if ( ! $user_id ) {
            return [];
        }

        // Recover any mh_plan orders that never got a member record (runs once per hour).
        $cache_key = 'mh_recovery_done_' . $user_id;
        if ( ! get_transient( $cache_key ) ) {
            self::recover_missing_member_records( $user_id );
            set_transient( $cache_key, 1, HOUR_IN_SECONDS );
        }

        // Query all membership records for this user, newest first.
        $member_posts = get_posts( array(
            'post_type'      => MH_MEMBERSHIP_MEMBER,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                array(
                    'key'     => 'member_user',
                    'value'   => $user_id,
                    'compare' => '=',
                ),
            ),
        ) );

        if ( empty( $member_posts ) ) {
            // Nothing found in posts — fall back to stored meta.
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

        // Find the best record: prefer active ('yes'), then most recent anything.
        $best_id = null;
        foreach ( $member_posts as $post ) {
            $status = Members::membership_status( $post->ID );
            if ( $status === 'yes' ) {
                $best_id = $post->ID;
                break;
            }
        }
        // No active record — use the most recent one.
        if ( ! $best_id ) {
            $best_id = $member_posts[0]->ID;
        }

        $member       = Members::instance()->get_single_data( $best_id );
        $plan_id      = $member['member_plan_id'] ?? '';
        $plan_details = array( 'plan_id' => $plan_id, 'member_id' => $best_id );
        $plan_details = PlanModel::instance()->plan_expire_status( $plan_details );

        // Keep the stored meta in sync so other parts of the plugin stay consistent.
        // A pending (unpaid) record must not become the user's access-granting plan.
        if ( 'pending' !== get_post_meta( $best_id, 'status', true ) ) {
            update_user_meta( $user_id, MH_MEM_PLAN_DETAILS, array(
                'plan_id'   => $plan_id,
                'member_id' => $best_id,
            ) );
        }

        return array_merge( $plan_details, $member );
    }

    /**
     * Scan the user's completed WC orders for mh_plan products that have no
     * MH_MEMBERSHIP_MEMBER record yet, and create one for each missing entry.
     * Fixes orders placed before _package_id was saved to the order item.
     */
    public static function recover_missing_member_records( $user_id ) {
        if ( ! function_exists( 'wc_get_orders' ) ) {
            return;
        }

        $orders = wc_get_orders( array(
            'customer' => $user_id,
            'status'   => array( 'wc-completed', 'wc-processing' ),
            'limit'    => -1,
        ) );

        foreach ( $orders as $order ) {
            foreach ( $order->get_items() as $item ) {
                $product = $item->get_product();
                if ( ! $product || $product->get_type() !== 'mh_plan' ) {
                    continue;
                }
                $plan_id = $product->get_id();

                // Check if a member record for this user + plan already exists.
                $existing = get_posts( array(
                    'post_type'      => MH_MEMBERSHIP_MEMBER,
                    'post_status'    => 'publish',
                    'posts_per_page' => 1,
                    'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                        'relation' => 'AND',
                        array( 'key' => 'member_user',    'value' => $user_id, 'compare' => '=' ),
                        array( 'key' => 'member_plan_id', 'value' => $plan_id, 'compare' => '=' ),
                    ),
                ) );

                if ( ! empty( $existing ) ) {
                    continue; // Record already exists.
                }

                // Create the missing member record.
                \Membership\Base\Actions::instance()->save_member( array(
                    'member_user'    => $user_id,
                    'member_plan_id' => $plan_id,
                    'status'         => 'yes',
                ), false );
            }
        }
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
     * Render the styled navigation into the WooCommerce account nav slot.
     * Uses the actual WooCommerce menu items so all endpoints are represented.
     */
    public function render_styled_woo_nav() {
        if ( ! function_exists( 'wc_get_account_menu_items' ) ) {
            return;
        }

        $user         = wp_get_current_user();
        $user_id      = $user->ID;
        $plan_details = $this->get_plan_details( $user_id );

        $plan_id   = isset( $plan_details['plan_id'] ) ? (int) $plan_details['plan_id'] : 0;
        $plan_name = '';
        if ( $plan_id ) {
            $plan_name = (string) get_post_meta( $plan_id, 'plan_name', true );
            if ( ! $plan_name ) {
                $plan_name = (string) get_the_title( $plan_id );
            }
        }

        $member_role = ! empty( $plan_details )
            ? ( $plan_name ? $plan_name . ' ' . __( 'Member', 'memberhub' ) : __( 'Member', 'memberhub' ) )
            : '';

        $nav_icons = [
            'dashboard'          => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
            'orders'             => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
            'downloads'          => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
            'edit-address'       => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
            'edit-account'       => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
            'memberhub-details'  => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>',
            'customer-logout'    => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
        ];

        $default_icon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>';

        ?>
        <div class="mhp-nav">
            <div class="mhp-nav__profile">
                <div class="mhp-nav__avatar-wrap">
                    <?php echo get_avatar( $user->ID, 44, '', '', [ 'class' => 'mhp-nav__avatar' ] ); ?>
                    <span class="mhp-nav__online"></span>
                </div>
                <div class="mhp-nav__profile-text">
                    <p class="mhp-nav__name"><?php echo esc_html( $user->display_name ); ?></p>
                    <?php if ( $member_role ) : ?>
                        <span class="mhp-nav__role"><?php echo esc_html( $member_role ); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <nav class="mhp-nav__menu">
                <?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) :
                    $classes   = wc_get_account_menu_item_classes( $endpoint );
                    $is_active = false !== strpos( $classes, 'is-active' );
                    $icon      = $nav_icons[ $endpoint ] ?? $default_icon;
                    $url       = 'customer-logout' === $endpoint
                        ? wc_logout_url( wc_get_page_permalink( 'myaccount' ) )
                        : wc_get_account_endpoint_url( $endpoint );
                ?>
                    <a href="<?php echo esc_url( $url ); ?>" class="mhp-nav__item<?php echo $is_active ? ' is-active' : ''; ?>">
                        <?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        <?php echo esc_html( $label ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php
    }

    /**
     * Open the dashboard content wrapper.
     */
    public function output_dashboard_open() {
        $user_id      = get_current_user_id();
        $plan_details = $this->get_plan_details( $user_id );
        if ( empty( $plan_details ) ) {
            return;
        }

        $this->dashboard_open = true;
        ?>
        <div class="mh-dashboard">
            <div class="mh-main">
        <?php
    }

    /**
     * Close the two-column dashboard layout.
     */
    public function output_dashboard_close() {
        if ( ! $this->dashboard_open ) {
            return;
        }
        $this->dashboard_open = false;
        ?>
            </div><!-- /.mh-main -->
        </div><!-- /.mh-dashboard -->
        <?php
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
     * Late account-page overrides for content rendered by add-ons on this endpoint.
     */
    public function membership_details_style_overrides() {
        ?>
        <style>
            .mh-stat-card__label,
            .mh-history__date {
                font-size: 12px !important;
            }
            .mh-stat-card__value,
            .mh-history__plan {
                font-size: 13px !important;
            }
            .mh-course-report-head h3 {
                font-size: 20px !important;
            }
            .mh-account-courses {
                margin-top: 0 !important;
            }
            .mh-course-badge,
            .course-badge,
            .mh-course-progress,
            .course-progress,
            .progressbar,
            .progress-bar,
            progress {
                display: none !important;
            }
            .mh-history .mh-btn-cancel-plan,
            .mh-history .mh-btn-cancel-plan:hover,
            .mh-history .mh-btn-cancel-plan:focus,
            .mh-history .mh-btn-cancel-plan:active {
                outline: none !important;
                box-shadow: none !important;
                text-decoration: none !important;
            }
            .mh-history .mh-btn-cancel-plan {
                display: inline-flex !important;
                align-items: center;
                gap: 6px;
                height: 32px;
                margin: 0;
                padding: 0 12px !important;
                background: #fff !important;
                border: 1px solid #fecaca !important;
                border-radius: 6px !important;
                color: #dc2626 !important;
                font-size: 12px !important;
                font-weight: 600 !important;
                line-height: 1 !important;
                letter-spacing: 0;
                text-transform: none !important;
                white-space: nowrap;
                cursor: pointer;
                transition: background .15s, border-color .15s, color .15s;
            }
            .mh-history .mh-btn-cancel-plan svg { flex-shrink: 0; }
            .mh-history .mh-btn-cancel-plan:hover,
            .mh-history .mh-btn-cancel-plan:focus {
                background: #fef2f2 !important;
                border-color: #f87171 !important;
                color: #b91c1c !important;
            }
            .mh-history .mh-btn-cancel-plan:active {
                background: #fee2e2 !important;
                border-color: #ef4444 !important;
            }
            .mh-history .mh-btn-cancel-plan:focus-visible {
                box-shadow: 0 0 0 3px rgba(239, 68, 68, .2) !important;
            }
        </style>
        <?php
    }

    /**
     * Handle membership cancellation
     */
    public function cancel_membership() {

        if (
            empty( $_POST['cancel_membership'] ) || // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ! is_user_logged_in()
        ) {
            return;
        }

        Helper::instance()->verify_nonce(
            'um-account-nonce',
            isset( $_POST['um-account-nonce'] ) ? sanitize_key( wp_unslash( $_POST['um-account-nonce'] ) ) : '' // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        );

        if ( 'cancel-membership' !== sanitize_key( wp_unslash( $_POST['cancel_membership'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return;
        }

        $user_id = get_current_user_id();

        // Support per-plan cancellation via cancel_member_id POST field.
        $posted_member_id = isset( $_POST['cancel_member_id'] ) ? absint( $_POST['cancel_member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

        if ( $posted_member_id ) {
            // Verify the post is an actual membership record.
            $post = get_post( $posted_member_id );
            if ( ! $post || $post->post_type !== MH_MEMBERSHIP_MEMBER ) {
                return;
            }
            // Allow cancel if member_user matches current user OR is unset (admin-created records).
            $owner = (int) get_post_meta( $posted_member_id, 'member_user', true );
            if ( $owner && $owner !== $user_id ) {
                return;
            }
            $member_id = $posted_member_id;
            $plan_id   = (int) get_post_meta( $member_id, 'member_plan_id', true );
        } else {
            $plan_details = get_user_meta( $user_id, MH_MEM_PLAN_DETAILS, true );
            if ( empty( $plan_details['member_id'] ) ) {
                return;
            }
            $member_id = $plan_details['member_id'];
            $plan_id   = $plan_details['plan_id'];
        }

        update_post_meta( $member_id, 'status', MH_MEMBER_CANCEL_STATUS );
        update_user_meta( $user_id, MH_NEW_MEM_MAIL_SENT, '' );

        $this->send_cancel_email( $user_id, $plan_id );

        wp_safe_redirect( wc_get_account_endpoint_url( 'memberhub-details' ) );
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

        $result = ( new Send_Email( $args ) )->send();
        Helper::notify_admin_email( $args );

        return $result;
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

        $body = $cancel_message ? do_blocks( html_entity_decode( $cancel_message ) ) : $default_body;
        $body = Helper::add_template_tags( $plan_name, $body );

        return '<h2>' . esc_html__( 'Membership Cancellation', 'memberhub' ) . '</h2>' . $body;
    }
}
