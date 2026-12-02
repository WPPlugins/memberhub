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

        // Same dashboard without WooCommerce: [memberhub_account] on a page.
        add_shortcode( 'memberhub_account', [ $this, 'account_shortcode' ] );
        add_action( 'memberhub_account_content', [ $this, 'output_dashboard_open' ],  5  );
        add_action( 'memberhub_account_content', [ $this, 'membership_content' ] );
        add_action( 'memberhub_account_content', [ $this, 'membership_details_style_overrides' ], 30 );
        add_action( 'memberhub_account_content', [ $this, 'output_dashboard_close' ], 35 );
        add_action( 'admin_init', [ $this, 'maybe_create_account_page' ] );
        add_filter( 'login_redirect', [ $this, 'login_redirect' ], 30, 3 );
        add_action( 'template_redirect', [ $this, 'save_account_details' ] );

        // Membership check on login
        add_action( 'wp_login', [ $this, 'check_membership_limit' ], 10, 2 );

        // Handle cancellation
        add_action( 'template_redirect', [ $this, 'cancel_membership' ] );
    }

    /** Option holding the "Membership Account" page id (sites without WooCommerce). */
    const ACCOUNT_PAGE_OPTION = 'mh_account_page';

    /**
     * [memberhub_account] — the member's membership dashboard (plan, renewal
     * date, history, cancel). Used when WooCommerce's My Account isn't there.
     *
     * @return string
     */
    public function account_shortcode() {
        if ( ! is_user_logged_in() ) {
            return '<div class="mh-account-login"><p>' . esc_html__( 'Please log in to see your membership.', 'memberhub' ) . '</p>'
                . wp_login_form( [ 'echo' => false, 'redirect' => get_permalink() ?: home_url( '/' ) ] ) . '</div>';
        }

        // Membership tab.
        ob_start();
        if ( empty( $this->get_plan_details() ) ) {
            $plans_url = '';
            $settings  = Helper::get_settings();
            foreach ( [ 'subscription_page', 'membership_page' ] as $key ) {
                if ( ! empty( $settings[ $key ] ) && get_permalink( $settings[ $key ] ) ) {
                    $plans_url = get_permalink( $settings[ $key ] );
                    break;
                }
            }
            echo '<div class="mh-account-empty"><span class="mh-account-empty__icon" aria-hidden="true">' . self::icon( 'crown', 26 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
            echo '<p class="mh-account-empty__title">' . esc_html__( 'You do not have a membership yet.', 'memberhub' ) . '</p>';
            echo '<p class="mh-account-empty__text">' . esc_html__( 'Pick a plan to unlock members-only content.', 'memberhub' ) . '</p>';
            if ( $plans_url ) {
                echo '<p><a class="mh-account-empty__link" href="' . esc_url( $plans_url ) . '">' . esc_html__( 'View membership plans', 'memberhub' ) . '</a></p>';
            }
            echo '</div>';
        } else {
            do_action( 'memberhub_account_content' );
        }
        $membership_html = (string) ob_get_clean();

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice code.
        $notice = isset( $_GET['mh_acct'] ) ? sanitize_key( wp_unslash( $_GET['mh_acct'] ) ) : '';
        $active = '' !== $notice ? 'details' : 'membership';

        ob_start();
        ?>
        <style>
            .mh-acct-tabs{display:flex;align-items:flex-end;gap:4px;border-bottom:1px solid #e5e7eb;margin:0 0 20px;flex-wrap:wrap}
            .mh-acct-tab{display:inline-flex;align-items:center;gap:7px;appearance:none;background:none;border:0;border-bottom:2px solid transparent;margin:0 0 -1px;padding:10px 14px;font-size:14px;font-weight:600;color:#6b7280;cursor:pointer;line-height:1.2;border-radius:0;box-shadow:none}
            .mh-acct-tab:hover{color:#111827;background:none}
            .mh-acct-tab[aria-selected="true"]{color:#1a56db;border-bottom-color:#1a56db;background:none}
            .mh-acct-tab:focus-visible{outline:2px solid #1a56db;outline-offset:2px}
            .mh-acct-tabs__out{margin:0 0 8px auto;display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-size:13px;font-weight:600;color:#374151;text-decoration:none!important;line-height:1.2}
            .mh-acct-tabs__out:hover{color:#dc2626;border-color:#fecaca;background:#fef2f2}
            .mh-acct-panel[hidden]{display:none!important}
        </style>
        <div class="mh-acct-wrap">
            <div class="mh-acct-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Account', 'memberhub' ); ?>">
                <button type="button" class="mh-acct-tab" role="tab" id="mh-acct-tab-membership" aria-controls="mh-acct-panel-membership" aria-selected="<?php echo 'membership' === $active ? 'true' : 'false'; ?>" tabindex="<?php echo 'membership' === $active ? '0' : '-1'; ?>" data-tab="membership"><?php echo self::icon( 'crown' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Membership', 'memberhub' ); ?></button>
                <button type="button" class="mh-acct-tab" role="tab" id="mh-acct-tab-details" aria-controls="mh-acct-panel-details" aria-selected="<?php echo 'details' === $active ? 'true' : 'false'; ?>" tabindex="<?php echo 'details' === $active ? '0' : '-1'; ?>" data-tab="details"><?php echo self::icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Account details', 'memberhub' ); ?></button>
                <a class="mh-acct-tabs__out" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php echo self::icon( 'logout', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Log out', 'memberhub' ); ?></a>
            </div>
            <div class="mh-acct-panel" role="tabpanel" id="mh-acct-panel-membership" aria-labelledby="mh-acct-tab-membership" <?php echo 'membership' === $active ? '' : 'hidden'; ?>>
                <?php echo $membership_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by templates above. ?>
            </div>
            <div class="mh-acct-panel" role="tabpanel" id="mh-acct-panel-details" aria-labelledby="mh-acct-tab-details" <?php echo 'details' === $active ? '' : 'hidden'; ?>>
                <?php echo $this->account_details_panel( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
            </div>
        </div>
        <script>
        ( function () {
            var tabs = document.querySelectorAll( '.mh-acct-tab' );
            function show( name, focus ) {
                tabs.forEach( function ( t ) {
                    var on = t.getAttribute( 'data-tab' ) === name;
                    t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
                    t.tabIndex = on ? 0 : -1;
                    document.getElementById( t.getAttribute( 'aria-controls' ) ).hidden = ! on;
                    if ( on && focus ) { t.focus(); }
                } );
            }
            tabs.forEach( function ( t, i ) {
                t.addEventListener( 'click', function () {
                    show( t.getAttribute( 'data-tab' ) );
                    try { history.replaceState( null, '', '#' + t.getAttribute( 'data-tab' ) ); } catch ( e ) {}
                } );
                t.addEventListener( 'keydown', function ( e ) {
                    if ( 'ArrowRight' !== e.key && 'ArrowLeft' !== e.key ) { return; }
                    var next = tabs[ ( i + ( 'ArrowRight' === e.key ? 1 : tabs.length - 1 ) ) % tabs.length ];
                    show( next.getAttribute( 'data-tab' ), true );
                } );
            } );
            var h = ( location.hash || '' ).slice( 1 );
            if ( 'details' === h || 'membership' === h ) { show( h ); }
        } )();
        </script>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * "Account details" tab: profile summary and a form to change name,
     * email and password.
     *
     * @param string $notice Result code of the last save ('' when none).
     * @return string
     */
    private function account_details_panel( $notice = '' ) {
        $user = wp_get_current_user();
        if ( ! $user->exists() ) {
            return '';
        }
        $name     = trim( $user->first_name . ' ' . $user->last_name );
        $messages = [
            'saved'    => [ 'ok', __( 'Your account details were saved.', 'memberhub' ) ],
            'email'    => [ 'err', __( 'Please enter a valid email address.', 'memberhub' ) ],
            'taken'    => [ 'err', __( 'That email address is already used by another account.', 'memberhub' ) ],
            'mismatch' => [ 'err', __( 'The new passwords do not match.', 'memberhub' ) ],
            'short'    => [ 'err', __( 'The new password must be at least 8 characters.', 'memberhub' ) ],
            'failed'   => [ 'err', __( 'Your details could not be saved. Please try again.', 'memberhub' ) ],
        ];

        $eye = self::icon( 'eye' );
        ob_start();
        ?>
        <div class="mh-acct-details">
            <?php if ( isset( $messages[ $notice ] ) ) : ?>
                <div class="mh-acct-notice mh-acct-notice--<?php echo esc_attr( $messages[ $notice ][0] ); ?>" role="status">
                    <?php echo self::icon( 'ok' === $messages[ $notice ][0] ? 'check' : 'alert', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php echo esc_html( $messages[ $notice ][1] ); ?>
                </div>
            <?php endif; ?>

            <div class="mh-acct-profile">
                <?php echo get_avatar( $user->ID, 64 ); ?>
                <div class="mh-acct-profile__text">
                    <p class="mh-acct-profile__name"><?php echo esc_html( '' !== $name ? $name : $user->display_name ); ?></p>
                    <p class="mh-acct-profile__email"><?php echo esc_html( $user->user_email ); ?></p>
                </div>
                <ul class="mh-acct-profile__stats">
                    <li>
                        <span><?php esc_html_e( 'Member since', 'memberhub' ); ?></span>
                        <strong><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $user->user_registered ) ) ); ?></strong>
                    </li>
                    <li>
                        <span><?php esc_html_e( 'Username', 'memberhub' ); ?></span>
                        <strong><?php echo esc_html( $user->user_login ); ?></strong>
                    </li>
                </ul>
            </div>

            <form class="mh-acct-form" method="post" action="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>">
                <?php wp_nonce_field( 'mh-account-details', 'mh_account_nonce' ); ?>
                <input type="hidden" name="mh_account_save" value="1" />

                <section class="mh-acct-card">
                    <header class="mh-acct-card__head">
                        <h4><?php esc_html_e( 'Personal information', 'memberhub' ); ?></h4>
                        <p><?php esc_html_e( 'Your name and the email address we use to contact you.', 'memberhub' ); ?></p>
                    </header>
                    <div class="mh-acct-card__body">
                        <div class="mh-acct-field">
                            <label for="mh-acct-first"><?php esc_html_e( 'First name', 'memberhub' ); ?></label>
                            <input type="text" id="mh-acct-first" name="first_name" value="<?php echo esc_attr( $user->first_name ); ?>" autocomplete="given-name" />
                        </div>
                        <div class="mh-acct-field">
                            <label for="mh-acct-last"><?php esc_html_e( 'Last name', 'memberhub' ); ?></label>
                            <input type="text" id="mh-acct-last" name="last_name" value="<?php echo esc_attr( $user->last_name ); ?>" autocomplete="family-name" />
                        </div>
                        <div class="mh-acct-field">
                            <label for="mh-acct-email"><?php esc_html_e( 'Email address', 'memberhub' ); ?></label>
                            <input type="email" id="mh-acct-email" name="email" value="<?php echo esc_attr( $user->user_email ); ?>" autocomplete="email" required />
                        </div>
                        <div class="mh-acct-field">
                            <label for="mh-acct-user"><?php esc_html_e( 'Username', 'memberhub' ); ?></label>
                            <input type="text" id="mh-acct-user" value="<?php echo esc_attr( $user->user_login ); ?>" readonly />
                            <p class="mh-acct-field__hint"><?php esc_html_e( 'Usernames cannot be changed.', 'memberhub' ); ?></p>
                        </div>
                    </div>
                </section>

                <section class="mh-acct-card">
                    <header class="mh-acct-card__head">
                        <h4><?php esc_html_e( 'Password', 'memberhub' ); ?></h4>
                        <p><?php esc_html_e( 'Leave these blank to keep your current password.', 'memberhub' ); ?></p>
                    </header>
                    <div class="mh-acct-card__body">
                        <div class="mh-acct-field">
                            <label for="mh-acct-pass1"><?php esc_html_e( 'New password', 'memberhub' ); ?></label>
                            <div class="mh-acct-pass">
                                <input type="password" id="mh-acct-pass1" name="pass1" autocomplete="new-password" minlength="8" />
                                <button type="button" class="mh-acct-pass__toggle" data-target="mh-acct-pass1" aria-label="<?php esc_attr_e( 'Show password', 'memberhub' ); ?>"><?php echo $eye; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                            </div>
                            <p class="mh-acct-field__hint"><?php esc_html_e( 'At least 8 characters.', 'memberhub' ); ?></p>
                        </div>
                        <div class="mh-acct-field">
                            <label for="mh-acct-pass2"><?php esc_html_e( 'Confirm new password', 'memberhub' ); ?></label>
                            <div class="mh-acct-pass">
                                <input type="password" id="mh-acct-pass2" name="pass2" autocomplete="new-password" minlength="8" />
                                <button type="button" class="mh-acct-pass__toggle" data-target="mh-acct-pass2" aria-label="<?php esc_attr_e( 'Show password', 'memberhub' ); ?>"><?php echo $eye; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
                            </div>
                            <p class="mh-acct-field__hint" id="mh-acct-match" aria-live="polite"></p>
                        </div>
                    </div>
                </section>

                <div class="mh-acct-actions">
                    <button type="submit" class="mh-acct-form__save"><?php esc_html_e( 'Save changes', 'memberhub' ); ?></button>
                </div>
            </form>
        </div>
        <script>
        ( function () {
            var txtShow = <?php echo wp_json_encode( __( 'Show password', 'memberhub' ) ); ?>,
                txtHide = <?php echo wp_json_encode( __( 'Hide password', 'memberhub' ) ); ?>;
            document.querySelectorAll( '.mh-acct-pass__toggle' ).forEach( function ( b ) {
                b.addEventListener( 'click', function () {
                    var i = document.getElementById( b.getAttribute( 'data-target' ) );
                    var show = 'password' === i.type;
                    i.type = show ? 'text' : 'password';
                    b.classList.toggle( 'is-on', show );
                    b.setAttribute( 'aria-label', show ? txtHide : txtShow );
                } );
            } );
            var p1 = document.getElementById( 'mh-acct-pass1' ), p2 = document.getElementById( 'mh-acct-pass2' ), m = document.getElementById( 'mh-acct-match' );
            function check() {
                if ( ! p2.value ) { m.textContent = ''; m.className = 'mh-acct-field__hint'; return; }
                var ok = p1.value === p2.value;
                m.textContent = ok ? <?php echo wp_json_encode( __( 'Passwords match.', 'memberhub' ) ); ?> : <?php echo wp_json_encode( __( 'Passwords do not match yet.', 'memberhub' ) ); ?>;
                m.className = 'mh-acct-field__hint ' + ( ok ? 'is-ok' : 'is-err' );
            }
            if ( p1 && p2 && m ) { p1.addEventListener( 'input', check ); p2.addEventListener( 'input', check ); }
        } )();
        </script>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Inline SVG icon (stroke style) for the account screen.
     *
     * @param string $name Icon key.
     * @param int    $size Pixel size.
     * @return string
     */
    private static function icon( $name, $size = 16 ) {
        $paths = [
            'crown'  => '<path d="M2 8l4 10h12l4-10-6 4-4-7-4 7-6-4z"/>',
            'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
            'eye'    => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
            'check'  => '<circle cx="12" cy="12" r="9"/><polyline points="8 12.5 11 15.5 16 9.5"/>',
            'alert'  => '<circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="13"/><line x1="12" y1="16.5" x2="12" y2="16.5"/>',
        ];
        if ( ! isset( $paths[ $name ] ) ) {
            return '';
        }
        $size = (int) $size;
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
    }

    /**
     * Save the "Account details" form (the member's own name, email, password).
     */
    public function save_account_details() {
        if ( empty( $_POST['mh_account_save'] ) || ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            return;
        }
        if ( ! isset( $_POST['mh_account_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mh_account_nonce'] ) ), 'mh-account-details' ) ) {
            return;
        }

        $user_id = get_current_user_id();
        $back    = remove_query_arg( 'mh_acct', wp_get_referer() ?: ( self::account_page_url() ?: home_url( '/' ) ) );
        $go      = function ( $code ) use ( $back ) {
            wp_safe_redirect( add_query_arg( 'mh_acct', $code, $back ) . '#details' );
            exit;
        };

        $first = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
        $last  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $pass1 = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are not sanitized.
        $pass2 = isset( $_POST['pass2'] ) ? (string) wp_unslash( $_POST['pass2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        if ( ! is_email( $email ) ) {
            $go( 'email' );
        }
        $owner = email_exists( $email );
        if ( $owner && (int) $owner !== $user_id ) {
            $go( 'taken' );
        }
        if ( '' !== $pass1 || '' !== $pass2 ) {
            if ( $pass1 !== $pass2 ) {
                $go( 'mismatch' );
            }
            if ( strlen( $pass1 ) < 8 ) {
                $go( 'short' );
            }
        }

        $data = [
            'ID'         => $user_id,
            'first_name' => $first,
            'last_name'  => $last,
            'user_email' => $email,
        ];
        $full = trim( $first . ' ' . $last );
        if ( '' !== $full ) {
            $data['display_name'] = $full;
        }
        if ( '' !== $pass1 ) {
            $data['user_pass'] = $pass1; // wp_update_user keeps the current user logged in.
        }

        $result = wp_update_user( $data );
        $go( is_wp_error( $result ) ? 'failed' : 'saved' );
    }

    /**
     * Without WooCommerce, members land on the Membership Account page after
     * logging in, unless a specific destination was asked for or an
     * "After login" page is set. Staff keep the dashboard.
     *
     * @param string             $redirect_to           Destination.
     * @param string             $requested_redirect_to Requested destination.
     * @param \WP_User|\WP_Error $user                  User.
     * @return string
     */
    public function login_redirect( $redirect_to, $requested_redirect_to, $user ) {
        if ( class_exists( 'WooCommerce' ) || ! $user instanceof \WP_User || user_can( $user, 'edit_posts' ) ) {
            return $redirect_to;
        }
        // Honour a real destination (a locked page, ?redirect_to=…), not wp-admin.
        if ( '' !== $requested_redirect_to && 0 !== strpos( $requested_redirect_to, admin_url() ) ) {
            return $redirect_to;
        }
        $settings = Helper::get_settings();
        if ( ! empty( $settings['after_login_redirect'] ) ) {
            return $redirect_to;
        }
        // Another plugin (e.g. Site Lock's "After Login, Go To") already chose a page.
        if ( '' !== (string) $redirect_to && 0 !== strpos( (string) $redirect_to, admin_url() ) && untrailingslashit( (string) $redirect_to ) !== untrailingslashit( home_url() ) ) {
            return $redirect_to;
        }
        $account = self::account_page_url();
        return '' !== $account ? $account : $redirect_to;
    }

    /**
     * Without WooCommerce there is no My Account page, so create a
     * "Membership Account" page with [memberhub_account] once. If the admin
     * deletes it, it is not created again.
     */
    public function maybe_create_account_page() {
        if ( class_exists( 'WooCommerce' ) || wp_doing_ajax() || ! current_user_can( 'edit_pages' ) ) {
            return;
        }
        if ( get_option( self::ACCOUNT_PAGE_OPTION ) ) {
            return;
        }

        $page_id = wp_insert_post( [
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => __( 'Membership Account', 'memberhub' ),
            'post_name'    => 'membership-account',
            'post_content' => '<!-- wp:shortcode -->[memberhub_account]<!-- /wp:shortcode -->',
        ], true );

        update_option( self::ACCOUNT_PAGE_OPTION, is_wp_error( $page_id ) ? -1 : (int) $page_id, false );
    }

    /**
     * URL of the "Membership Account" page, or '' when there is none.
     *
     * @return string
     */
    public static function account_page_url() {
        $page_id = (int) get_option( self::ACCOUNT_PAGE_OPTION );
        if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
            return (string) get_permalink( $page_id );
        }
        return '';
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

        $back = function_exists( 'wc_get_account_endpoint_url' )
            ? wc_get_account_endpoint_url( 'memberhub-details' )
            : ( self::account_page_url() ?: wp_get_referer() );
        wp_safe_redirect( $back ?: home_url( '/' ) );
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
