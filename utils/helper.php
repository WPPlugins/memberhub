<?php

namespace Membership\Utils;

use Membership\Core\Models\Plans;

defined( 'ABSPATH' ) || exit;

/**
 * Helper function
 */
class Helper {

	use Singleton;

	/**
	 * Html markup validation
	 */
	public static function kses( $raw ) {
		if ( $raw === null ) {
			return '';
		}
		$allowed_tags = array(
			'svg'                           => array(
				'class'           => true,
				'aria-hidden'     => true,
				'aria-labelledby' => true,
				'role'            => true,
				'xmlns'           => true,
				'width'           => true,
				'height'          => true,
				'viewbox'         => true, // <= Must be lower case!
			),
			'g'                             => array( 'fill' => true ),
			'title'                         => array( 'title' => true ),
			'path'                          => array(
				'd'    => true,
				'fill' => true,
			),
			'circle'                        => array(
				'opacity' => true,
				'cx'      => true,
				'cy'      => true,
				'r'       => true,
				'fill'    => true,
			),
			'a'                             => array(
				'class'  => array(),
				'href'   => array(),
				'rel'    => array(),
				'style'  => array(),
				'title'  => array(),
				'target' => array(),
			),
			'button'                        => array(
				'type'      => array(),
				'name'      => array(),
				'class'     => array(),
				'id'        => array(),
				'style'     => array(),
				'data-name' => array(),
			),
			'input'                         => array(
				'value'       => array(),
				'type'        => array(),
				'size'        => array(),
				'name'        => array(),
				'checked'     => array(),
				'placeholder' => array(),
				'id'          => array(),
				'class'       => array(),
				'data-label'  => array(),
				'step'        => array(),
			),

			'select'                        => array(
				'value'       => array(),
				'type'        => array(),
				'size'        => array(),
				'name'        => array(),
				'placeholder' => array(),
				'id'          => array(),
				'class'       => array(),
				'multiple'    => array(),
				'data-option' => array(),
			),
			'option'                        => array(
				'selected' => array(),
				'value'    => array(),
				'disabled' => array(),
			),
			'textarea'                      => array(
				'value'       => array(),
				'type'        => array(),
				'size'        => array(),
				'name'        => array(),
				'rows'        => array(),
				'cols'        => array(),
				'placeholder' => array(),
				'id'          => array(),
				'class'       => array(),
			),
			'abbr'                          => array(
				'title' => array(),
			),
			'b'                             => array(),
			'blockquote'                    => array(
				'cite' => array(),
			),
			'cite'                          => array(
				'title' => array(),
			),
			'code'                          => array(),
			'del'                           => array(
				'datetime' => array(),
				'title'    => array(),
			),
			'dd'                            => array(),
			'div'                           => array(
				'data'  => array(),
				'class' => array(),
				'title' => array(),
				'style' => array(),
			),
			'dl'                            => array(),
			'dt'                            => array(),
			'em'                            => array(),
			'h1'                            => array(
				'class' => array(),
				'style' => array(),
			),
			'h2'                            => array(
				'class' => array(),
				'style' => array(),
			),
			'h3'                            => array(
				'class' => array(),
				'style' => array(),
			),
			'h4'                            => array(
				'class' => array(),
				'style' => array(),
			),
			'h5'                            => array(
				'class' => array(),
				'style' => array(),
			),
			'h6'                            => array(
				'class' => array(),
				'style' => array(),
			),
			'i'                             => array(
				'class' => array(),
			),
			'img'                           => array(
				'alt'    => array(),
				'class'  => array(),
				'height' => array(),
				'src'    => array(),
				'width'  => array(),
			),
			'li'                            => array(
				'class' => array(),
			),
			'ol'                            => array(
				'class' => array(),
			),
			'p'                             => array(
				'class' => array(),
				'style' => array(),
			),
			'q'                             => array(
				'cite'  => array(),
				'title' => array(),
			),
			'span'                          => array(
				'class' => array(),
				'title' => array(),
				'style' => array(),
			),
			'small'                         => array(
				'class' => array(),
				'title' => array(),
				'style' => array(),
			),
			'iframe'                        => array(
				'width'       => array(),
				'height'      => array(),
				'scrolling'   => array(),
				'frameborder' => array(),
				'allow'       => array(),
				'src'         => array(),
			),
			'strike'                        => array(),
			'br'                            => array(),
			'strong'                        => array(),
			'data-wow-duration'             => array(),
			'data-wow-delay'                => array(),
			'data-wallpaper-options'        => array(),
			'data-stellar-background-ratio' => array(),
			'ul'                            => array(
				'class' => array(),
			),
			'label'                         => array(
				'class' => array(),
				'for'   => array(),
			),
		);

		if ( function_exists( 'wp_kses' ) ) { // WP is here
			return wp_kses( $raw, $allowed_tags );
		} else {
			return $raw;
		}
	}

	/**
	 * Auto generate classname from path.
	 */
	public static function make_classname( $dirname ) {
		$dirname    = pathinfo( $dirname, PATHINFO_FILENAME );
		$class_name = explode( '-', $dirname );
		$class_name = array_map( 'ucfirst', $class_name );
		$class_name = implode( '_', $class_name );

		return $class_name;
	}

	/**
	 * Show Notices
	 */
	public static function push( $notice ) {

		$defaults = array(
			'id'               => '',
			'type'             => 'info',
			'show_if'          => true,
			'message'          => '',
			'class'            => 'active-notice',
			'dismissible'      => false,
			'btn'              => array(),
			'dismissible-meta' => 'user',
			'dismissible-time' => WEEK_IN_SECONDS,
			'data'             => '',
		);

		$notice = wp_parse_args( $notice, $defaults );

		$classes = array( 'notice', 'notice' );

		$classes[] = $notice['class'];

		if ( isset( $notice['type'] ) ) {
			$classes[] = 'notice-' . $notice['type'];
		}

		// Is notice dismissible?
		if ( true === $notice['dismissible'] ) {
			$classes[] = 'is-dismissible';

			// Dismissable time.
			$notice['data'] = ' dismissible-time=' . esc_attr( $notice['dismissible-time'] ) . ' ';
		}

		// Notice ID.
		$notice_id    = 'sites-notice-id-' . $notice['id'];
		$notice['id'] = $notice_id;

		if ( ! isset( $notice['id'] ) ) {
			$notice_id    = 'sites-notice-id-' . $notice['id'];
			$notice['id'] = $notice_id;
		} else {
			$notice_id = $notice['id'];
		}

		$notice['classes'] = implode( ' ', $classes );

		// User meta.
		$notice['data'] .= ' dismissible-meta=' . esc_attr( $notice['dismissible-meta'] ) . ' ';

		if ( 'user' === $notice['dismissible-meta'] ) {
			$expired = get_user_meta( get_current_user_id(), $notice_id, true );
		} elseif ( 'transient' === $notice['dismissible-meta'] ) {
			$expired = get_transient( $notice_id );
		}

		// Notice visible after transient expire.
		if ( isset( $notice['show_if'] ) ) {
			if ( true === $notice['show_if'] ) {
				// Is transient expired?
				if ( false === $expired || empty( $expired ) ) {
					self::markup( $notice );
				}
			}
		} else {
			self::markup( $notice );
		}
	}

	/**
	 * Markup Notice.
	 */
	public static function markup( $notice = array() ) {
		?>
		<div id="<?php echo esc_attr( $notice['id'] ); ?>" class="<?php echo esc_attr( $notice['classes'] ); ?>" <?php echo esc_html( $notice['data'] ); ?>>
			<p>
				<?php echo esc_html( $notice['message'] ); ?>
			</p>

			<?php if ( ! empty( $notice['btn'] ) ) : ?>
				<p>
					<a href="<?php echo esc_url( $notice['btn']['url'] ); ?>" class="button-primary"><?php echo esc_html( $notice['btn']['label'] ); ?></a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Admin pages array
	 *
	 * @return array
	 */
	public static function admin_unique_id() {
		
		$admin_pages = array(
			'edit-category',
			'edit-post_tag',
			'memberhub_page_um-settings',
			'toplevel_page_ultimate-membership',
			'memberhub_page_um-overview',
			'memberhub_page_um-sales-report',
			'memberhub_page_um-modules',
			'memberhub_page_um-plans',
			'memberhub_page_um-members',
			'memberhub_page_um-member-emails',
			'memberhub_page_um-plan-categories',
			'memberhub_page_um-access-rules',
			'memberhub_page_um-drip-content',
			'memberhub_page_um-license',
			'woocommerce_page_wc-orders',
			'memberhub_page_um-onboard',
			'product',
			'edit-product_cat',
			'product_cat',
			'post',
			'page',
		);

		return $admin_pages;
	}

	/**
	 * Settings option
	 *
	 * @return array
	 */
	public static function get_settings_key() {
		$non_member_text = __( 'This content is for {package} members only.', 'memberhub' ) . '<a href="{package_url}">' . __( 'Join Now', 'memberhub' ) . '</a>';

		$settings_key = array(
			'non_member_text'          => $non_member_text,
			'subscription_page'        => '',
			'filter_queries'           => 'no',
			'notification_type'        => 'all_members',
			'non_member_offer'         => '',
			'non_member_msg'           => __( 'Become a member to get access to this offer.', 'memberhub' ),
			'hide_prices'              => '',
			'hide_prices_products'     => '',
			'hide_prices_user_role'    => '',
			'redirect_content'         => '',
			'new_member_subject'       => esc_html__( 'New Member', 'memberhub' ),
			'new_member_title'         => esc_html__( 'New Member', 'memberhub' ),
			'new_member_message'       => self::default_email_template( 'new_member' ),
			'expiry_reminder_subject'  => esc_html__( 'Membership Expiry Reminder', 'memberhub' ),
			'expiry_reminder_title'    => esc_html__( 'Membership Expiry Reminder', 'memberhub' ),
			'expiry_reminder_message'  => self::default_email_template( 'expiry_reminder' ),
			'cancel_subject'           => esc_html__( 'Cancelled Membership', 'memberhub' ),
			'cancel_title'             => esc_html__( 'Cancelled Membership', 'memberhub' ),
			'cancel_message'           => self::default_email_template( 'cancel_member' ),
			'membership_page'          => '',
			'thank_you_page'           => '',
			'after_login_redirect'     => '',
			'cancellation_behavior'    => 'end_of_period',
			'email_welcome'            => 'yes',
			'email_expiry_reminder'    => 'yes',
			'email_cancellation'       => 'yes',
			'notify_admin'             => 'yes',
			'admin_notify_email'       => get_option( 'admin_email' ),
			'from_name'                => get_bloginfo( 'name' ),
			'from_email'               => get_option( 'admin_email' ),
			'payment_gateway'          => 'woocommerce',
			'stripe_test_mode'         => 'no',
			'stripe_publishable_key'   => '',
			'stripe_secret_key'        => '',
			'stripe_test_publishable_key' => '',
			'stripe_test_secret_key'   => '',
			'paypal_client_id'         => '',
			'paypal_secret'            => '',
			'paypal_sandbox_mode'      => 'no',
			'paypal_sandbox_client_id' => '',
			'paypal_sandbox_secret'    => '',
			'paypal_brand_name'        => get_bloginfo( 'name' ), // Shown on the PayPal checkout page.
			'currency'                 => '', // Stripe / PayPal currency ('' = WooCommerce's, else USD).
		);

		return $settings_key;
	}

	/**
	 * Plain text from a value that was HTML-entity encoded one or more times
	 * (e.g. "they&#38;#38;#39;re" → "they're"). Older saves re-encoded the plan
	 * description on every save, so legacy values can be nested several levels deep.
	 *
	 * @param string $value Stored value.
	 * @return string
	 */
	public static function decode_entities( $value ) {
		$value = (string) $value;
		for ( $i = 0; $i < 20; $i++ ) {
			$decoded = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( $decoded === $value ) {
				break;
			}
			$value = $decoded;
		}
		return $value;
	}

	/**
	 * Admin settings
	 */
	public static function get_settings() {
		$settings     = array();
		$get_settings = get_option( 'membership_settings', true );
		$settings_key = self::get_settings_key();
		foreach ( $settings_key as $key => $value ) {
			$settings[ $key ] = ! empty( $get_settings[ $key ] ) ? $get_settings[ $key ] : $value;
		}

		return $settings;
	}

	/**
	 * Send a copy of a member notification email to the admin, if enabled.
	 *
	 * @param array $args Send_Email args (data, recipient, subject, title, message).
	 */
	public static function notify_admin_email( $args ) {
		$settings = self::get_settings();
		if ( empty( $settings['notify_admin'] ) || $settings['notify_admin'] !== 'yes' ) {
			return;
		}

		$admin_email = ! empty( $settings['admin_notify_email'] ) ? $settings['admin_notify_email'] : get_option( 'admin_email' );
		if ( empty( $admin_email ) || ! is_email( $admin_email ) ) {
			return;
		}

		$args['recipient'] = $admin_email;
		( new \Membership\Core\Modules\Members\Emails\Send_Email( $args ) )->send();
	}



	public static function get_modules_key() {
		return array(
			'wp_modules'     => 'yes',
			'woo_modules'    => 'yes',
			'stripe_module'  => 'yes',
			'paypal_module'  => 'yes',
			'course_module'  => 'yes', // Courses on the member dashboard.
		);
	}
	public static function currency_symbol() {
		// Stripe / PayPal checkout: the symbol of the currency they charge in.
		if ( self::uses_direct_gateway() ) {
			$code = self::gateway_currency();
			$sym  = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol( $code ) : '';
			if ( '' === $sym ) {
				$list = self::currencies();
				$sym  = isset( $list[ $code ] ) ? $list[ $code ][1] : $code . ' ';
			}
			return (string) apply_filters( 'memberhub_currency_symbol', $sym, $code );
		}
		return class_exists( 'WooCommerce' ) ? get_woocommerce_currency_symbol() : (string) apply_filters( 'memberhub_currency_symbol', '$', 'USD' );
	}

	/**
	 * Whether the chosen payment gateway is Stripe or PayPal (not WooCommerce).
	 *
	 * @return bool
	 */
	public static function uses_direct_gateway() {
		$settings = get_option( 'membership_settings', array() );
		$gateway  = is_array( $settings ) && ! empty( $settings['payment_gateway'] ) ? $settings['payment_gateway'] : 'woocommerce';
		return in_array( $gateway, array( 'stripe', 'paypal' ), true );
	}

	/**
	 * Currencies offered for Stripe / PayPal: code => array( name, symbol ).
	 * All are supported by Stripe; PayPal supports the ones in paypal_currencies().
	 *
	 * @return array
	 */
	public static function currencies() {
		return array(
			'USD' => array( __( 'US Dollar', 'memberhub' ), '$' ),
			'EUR' => array( __( 'Euro', 'memberhub' ), '€' ),
			'GBP' => array( __( 'Pound Sterling', 'memberhub' ), '£' ),
			'AUD' => array( __( 'Australian Dollar', 'memberhub' ), 'A$' ),
			'CAD' => array( __( 'Canadian Dollar', 'memberhub' ), 'C$' ),
			'NZD' => array( __( 'New Zealand Dollar', 'memberhub' ), 'NZ$' ),
			'CHF' => array( __( 'Swiss Franc', 'memberhub' ), 'CHF ' ),
			'SEK' => array( __( 'Swedish Krona', 'memberhub' ), 'kr ' ),
			'NOK' => array( __( 'Norwegian Krone', 'memberhub' ), 'kr ' ),
			'DKK' => array( __( 'Danish Krone', 'memberhub' ), 'kr. ' ),
			'PLN' => array( __( 'Polish Zloty', 'memberhub' ), 'zł ' ),
			'CZK' => array( __( 'Czech Koruna', 'memberhub' ), 'Kč ' ),
			'HUF' => array( __( 'Hungarian Forint', 'memberhub' ), 'Ft ' ),
			'ILS' => array( __( 'Israeli New Shekel', 'memberhub' ), '₪' ),
			'JPY' => array( __( 'Japanese Yen', 'memberhub' ), '¥' ),
			'CNY' => array( __( 'Chinese Yuan', 'memberhub' ), '¥' ),
			'HKD' => array( __( 'Hong Kong Dollar', 'memberhub' ), 'HK$' ),
			'TWD' => array( __( 'New Taiwan Dollar', 'memberhub' ), 'NT$' ),
			'SGD' => array( __( 'Singapore Dollar', 'memberhub' ), 'S$' ),
			'MYR' => array( __( 'Malaysian Ringgit', 'memberhub' ), 'RM' ),
			'THB' => array( __( 'Thai Baht', 'memberhub' ), '฿' ),
			'PHP' => array( __( 'Philippine Peso', 'memberhub' ), '₱' ),
			'MXN' => array( __( 'Mexican Peso', 'memberhub' ), 'MX$' ),
			'BRL' => array( __( 'Brazilian Real', 'memberhub' ), 'R$' ),
			// Stripe only.
			'INR' => array( __( 'Indian Rupee', 'memberhub' ), '₹' ),
			'BDT' => array( __( 'Bangladeshi Taka', 'memberhub' ), '৳' ),
			'PKR' => array( __( 'Pakistani Rupee', 'memberhub' ), '₨' ),
			'IDR' => array( __( 'Indonesian Rupiah', 'memberhub' ), 'Rp' ),
			'KRW' => array( __( 'South Korean Won', 'memberhub' ), '₩' ),
			'VND' => array( __( 'Vietnamese Dong', 'memberhub' ), '₫' ),
			'AED' => array( __( 'UAE Dirham', 'memberhub' ), 'AED ' ),
			'SAR' => array( __( 'Saudi Riyal', 'memberhub' ), 'SAR ' ),
			'TRY' => array( __( 'Turkish Lira', 'memberhub' ), '₺' ),
			'ZAR' => array( __( 'South African Rand', 'memberhub' ), 'R' ),
			'NGN' => array( __( 'Nigerian Naira', 'memberhub' ), '₦' ),
			'EGP' => array( __( 'Egyptian Pound', 'memberhub' ), 'E£' ),
		);
	}

	/**
	 * Currency codes PayPal accepts for checkout and subscriptions.
	 *
	 * @return string[]
	 */
	public static function paypal_currencies() {
		return array( 'AUD', 'BRL', 'CAD', 'CNY', 'CZK', 'DKK', 'EUR', 'HKD', 'HUF', 'ILS', 'JPY', 'MYR', 'MXN', 'TWD', 'NZD', 'NOK', 'PHP', 'PLN', 'GBP', 'SGD', 'SEK', 'CHF', 'THB', 'USD' );
	}

	/**
	 * Currency Stripe / PayPal charge in: the "currency" setting, else
	 * WooCommerce's store currency, else USD. Upper-case ISO code.
	 *
	 * @return string
	 */
	public static function gateway_currency() {
		$settings = get_option( 'membership_settings', array() );
		$code     = is_array( $settings ) && ! empty( $settings['currency'] ) ? strtoupper( sanitize_key( $settings['currency'] ) ) : '';
		if ( '' === $code || ! array_key_exists( $code, self::currencies() ) ) {
			$code = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
		}
		return strtoupper( (string) apply_filters( 'memberhub_gateway_currency', $code ) );
	}

	/**
	 * Decimal places a currency is charged with (0 for JPY, KRW, ...).
	 *
	 * @param string $code   ISO code.
	 * @param string $gateway 'stripe' or 'paypal'.
	 * @return int
	 */
	public static function currency_decimals( $code, $gateway = 'stripe' ) {
		$code = strtoupper( (string) $code );
		$zero = 'paypal' === $gateway
			? array( 'HUF', 'JPY', 'TWD' )
			: array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );
		return in_array( $code, $zero, true ) ? 0 : 2;
	}

	public static function subscription_period() {
		$length = array(
				'day'   => esc_html__( 'Day(s)', 'memberhub' ),
				'month' => esc_html__( 'Month(s)', 'memberhub' ),
				'year'  => esc_html__( 'Year(s)', 'memberhub' ),
		);
		return $length;
	}

	/**
	 * Admin settings
	 */
	public static function get_modules() {
		$modules     = array();
		$get_modules = get_option( MH_MODULES_SAVINGS, true );
		$modules_key = self::get_modules_key();
		foreach ( $modules_key as $key => $value ) {
			$modules[ $key ] = ! empty( $get_modules[ $key ] ) ? $get_modules[ $key ] : $value;
		}

		return $modules;
	}

	/**
	 * Check whether a module is enabled.
	 */
	public static function is_module_enabled( $module_key ) {
		$modules = self::get_modules();

		return ! empty( $modules[ $module_key ] ) && 'no' !== $modules[ $module_key ];
	}

	/**
	 * Locate and load a plugin template, allowing theme overrides.
	 * Theme can override by placing the file at {theme}/memberhub/{template_name}.
	 */
	public static function get_template( $template_name, $args = [] ) {
		$theme_path  = get_stylesheet_directory() . '/memberhub/' . $template_name;
		$plugin_path = \Memberhub::template_dir() . $template_name;
		$path        = file_exists( $theme_path ) ? $theme_path : $plugin_path;
		if ( ! empty( $args ) ) {
			extract( $args ); // phpcs:ignore WordPress.PHP.DontExtract
		}
		if ( file_exists( $path ) ) {
			include $path;
		}
	}

	/**
	 * Get categories
	 *
	 * @return array
	 */
	public static function get_categories( $type = 'product_cat' ) {
		$cat_arr = array();
		if ( $type == 'product_cat' && ! class_exists( 'WooCommerce' ) ) {
			return $cat_arr;
		}
		$categories = get_categories(
			array(
				'taxonomy'   => $type,
				'hide_empty' => 0,
				'order'      => 'DESC',
			)
		);

		foreach ( $categories as $key => $value ) {
			if ( $value->slug !== 'uncategorized' ) {
				$cat_arr[ $value->term_id ] = $value->name;
			}
		}

		return $cat_arr;
	}

	public static function get_all_post( $post_type = 'post' ) {
		$all_posts = array();
		$posts     = get_posts(
			array(
				'post_type' => $post_type,
				'limit'     => -1,
				'status'    => 'publish',
			)
		);
		if ( empty( $posts ) ) {
			return $all_posts;}

		foreach ( $posts as $key => $value ) {
			$all_posts[ $value->ID ] = $value->post_title;
		}
		return $all_posts;
	}

	/**
	 * woo products array
	 *
	 * @return array
	 */
	public static function get_products() {
		$products_arr = array();

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $products_arr;
		}
		$products = wc_get_products(
			array(
				'limit'  => -1,
				'status' => 'publish',
			)
		);

		foreach ( $products as $value ) {
			// Exclude MemberHub Pro's internal "mh_plan" subscription-plan product
			// type (Recurring Level module) — not a real, sellable store product.
			if ( $value->get_type() === 'mh_plan' ) {
				continue;
			}
			$products_arr[ $value->get_id() ] = $value->get_name();
		}

		return $products_arr;
	}

	/**
	 * wp pages array
	 *
	 * @return array
	 */
	public static function get_content_pages( $item = 'post_title' ) {
		$pages = get_pages( array( 'parent' => 0 ) );
		$ids   = wp_list_pluck( $pages, $item );

		return $ids;
	}

	public static function get_pages_for_select() {
		$pages_arr = array();
		$pages     = get_pages();
		foreach ( $pages as $page ) {
			$pages_arr[ $page->ID ] = $page->post_title;
		}
		return $pages_arr;
	}

	/**
	 * check nonce
	 */
	public function verify_nonce( $nonce_index, $nonce_value ) {
		if ( is_null( $nonce_index ) || ! wp_verify_nonce( $nonce_value, $nonce_index ) ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'Security check failed', 'memberhub' ),
					'code'    => 401,
				)
			);
		}
	}

	/**
	 * Get Path of template
	 */
	public static function um_get_template( $dir, $path ) {
		switch ( $dir ) {
			case 'modules_dir':
				if ( file_exists( \Memberhub::modules_dir() . $path ) ) {
					include \Memberhub::modules_dir() . $path;
				}
				break;

			default:
				break;
		}
	}

	/**
	 * Get Path of template
	 */
	public static function is_pro_active() {
		return class_exists( 'MemberhubPro' ) ? true : false;
	}

	/**
	 * Pro Text
	 */
	public static function pro_text() {
		$pro = '';
		if ( ! self::is_pro_active() ) {
			$pro = ' ' . '(' . esc_html__( 'Pro', 'memberhub' ) . ')';
		}

		return $pro;
	}

	/**
	 * Email body with template tags
	 *
	 * @param [type] $values
	 * @param [type] $content
	 * @return string
	 */
	public static function add_template_tags( $values, $content ) {
		$tags = array( '{plan_name}' );

		return str_replace( $tags, $values, $content );
	}

	/**
	 * Designed default block templates for email bodies.
	 */
	public static function default_email_template( $type ) {
		// Uses only structural block attributes (no inline styles) so Gutenberg
		// re-serializes identically and never triggers "invalid content" errors.
		$btn = '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->' .
			'<div class="wp-block-buttons is-content-justification-center">';
		$btn_end = '</div><!-- /wp:buttons -->';

		$templates = array(
			'new_member' =>
				'<!-- wp:heading {"textAlign":"center","level":3} -->' .
				'<h3 class="wp-block-heading has-text-align-center">Welcome to {plan_name}</h3>' .
				'<!-- /wp:heading -->' .
				'<!-- wp:paragraph {"align":"center"} -->' .
				'<p class="has-text-align-center">Thank you for becoming a member. Your membership is active and your benefits are ready.</p>' .
				'<!-- /wp:paragraph -->' .
				$btn .
				'<!-- wp:button -->' .
				'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">View membership</a></div>' .
				'<!-- /wp:button -->' .
				$btn_end,

			'expiry_reminder' =>
				'<!-- wp:heading {"textAlign":"center","level":3} -->' .
				'<h3 class="wp-block-heading has-text-align-center">Your {plan_name} membership is expiring soon</h3>' .
				'<!-- /wp:heading -->' .
				'<!-- wp:paragraph {"align":"center"} -->' .
				'<p class="has-text-align-center">Renew now to keep access to your membership benefits without interruption.</p>' .
				'<!-- /wp:paragraph -->' .
				$btn .
				'<!-- wp:button -->' .
				'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Renew membership</a></div>' .
				'<!-- /wp:button -->' .
				$btn_end,

			'cancel_member' =>
				'<!-- wp:heading {"textAlign":"center","level":3} -->' .
				'<h3 class="wp-block-heading has-text-align-center">Your {plan_name} membership was cancelled</h3>' .
				'<!-- /wp:heading -->' .
				'<!-- wp:paragraph {"align":"center"} -->' .
				'<p class="has-text-align-center">We are sorry to see you go. You can rejoin any time to restore your membership access.</p>' .
				'<!-- /wp:paragraph -->' .
				$btn .
				'<!-- wp:button -->' .
				'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Join again</a></div>' .
				'<!-- /wp:button -->' .
				$btn_end,

			'all_members' =>
				'<!-- wp:heading {"textAlign":"center","level":3} -->' .
				'<h3 class="wp-block-heading has-text-align-center">Member update for {plan_name}</h3>' .
				'<!-- /wp:heading -->' .
				'<!-- wp:paragraph {"align":"center"} -->' .
				'<p class="has-text-align-center">Here is an important update for your membership. Thank you for being part of our community.</p>' .
				'<!-- /wp:paragraph -->' .
				$btn .
				'<!-- wp:button -->' .
				'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button">Read more</a></div>' .
				'<!-- /wp:button -->' .
				$btn_end,
		);

		return isset( $templates[ $type ] ) ? $templates[ $type ] : '';
	}

	/**
	 * Product  with discount
	 */
	public static function discount_product( $product_id, $filter_by_products ) {
		if ( is_array( $filter_by_products ) && in_array( $product_id, $filter_by_products ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Product  with discount
	 */
	public static function discount_category( $product_id, $filter_by_categories ) {
		$product_cats_ids = wc_get_product_term_ids( $product_id, 'product_cat' );

		if ( is_array( $filter_by_categories ) && count( array_intersect( $product_cats_ids, $filter_by_categories ) ) > 0 ) {
			return true;
		}

		return false;
	}

	/**
	 * All modules for membership
	 *
	 * @return array
	 */
	public static function membership_modules() {
		$options = array(
			'woo_modules' => esc_html__( 'WooCommerce Membership', 'memberhub' ),
			'wp_modules'  => esc_html__( 'WordPress Membership', 'memberhub' ),
		);

		$modules = self::get_modules();
		foreach ( $modules as $key => $value ) {
			if ( 'no' === $value && isset( $options[ $key ] ) ) {
				unset( $options[ $key ] );
			}
		}

		return $options;
	}

	public static function hide_block( $module_name ) {
		$modules = array_keys( self::membership_modules() );
		return ( ! in_array( $module_name, $modules ) ) ? 'd-none' : '';
	}

	/**
	 * Check an associative array or not
	 *
	 * @param array $array
	 *
	 * @return bool
	 */
	public static function is_associative_array( $array ) {
		return is_array( $array ) && count( array_filter( array_keys( $array ), 'is_string' ) ) > 0;
	}

	public static function level_price($level) {
		$price = '';
		if (!empty($level['price'])) {
			$price = self::currency_symbol() . $level['price'] . ' /' . esc_html__( 'now', 'memberhub' )
			. $level['recurring_level_txt'];
		}

		return $price;
	}

	/**
	 * Template redirect
	 */
	public static function hide_page_redirect() {
		$get_settings = get_option( 'membership_settings', true );
		$redirect_content = isset($get_settings['redirect_content']) ? $get_settings['redirect_content'] : '';
		$redirect = $redirect_content == '' ?  home_url() : get_permalink( $redirect_content );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * One-time migration: refresh stored email templates to current defaults.
	 */
	public static function migrate_email_templates() {
		if ( get_option( 'mh_email_template_v7' ) ) {
			return;
		}

		$saved = get_option( 'membership_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$saved['new_member_message']      = self::default_email_template( 'new_member' );
		$saved['expiry_reminder_message'] = self::default_email_template( 'expiry_reminder' );
		$saved['cancel_message']          = self::default_email_template( 'cancel_member' );

		update_option( 'membership_settings', $saved );
		update_option( 'mh_email_template_v7', true );
	}
}
