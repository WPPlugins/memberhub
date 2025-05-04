<?php
/**
 * Plugin Name:       MemberHub
 * Plugin URI:        https://wpbens.com/plugin/memberhub
 * Description:       Restrict content, manage member subscriptions, Offer discount to Capture and keep users engaged with your business.
 * Version:           1.0.0
 * Requires PHP:      7.4
 * Author:            Wpbens
 * Author URI:        https://wpbens.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       memberhub
 * Domain Path:       /languages
 *
 * @package Membership
 * @category Core
 * @author Membership
 * @version 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * The Main Plugin Requirements Checker
 *
 * @since 1.0.0
 */
final class Memberhub {
	private static $instance;

	/**
	 * Current  Version
	 *
	 * @return string
	 */
	public static function get_version() {		
		if( ! function_exists('get_plugin_data') ){
			require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
		}
		$plugin_data = get_plugin_data( __FILE__, false, false  );
		
		return !empty($plugin_data['Version']) ? $plugin_data['Version'] : '';
		
	}

	/**
	 * Singleton Instance
	 *
	 * @return Memberhub
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Setup Plugin Requirements
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		// Load modules
		add_action( 'init', array( $this, 'load_text_domain' ) );
		add_action( 'plugins_loaded', array( $this, 'initialize_modules' ), 999 );
		$this->define_constants();
	}

	/**
	 * Define Plugin Constants
	 */
	public function define_constants() {
		define( 'MH_SUBSCRIPTION_PRODUCT_TYPE', 'ultimate_member_plan' );
		define( 'MH_MODULES_SAVINGS', 'ultimate_membership_modules' );
		define( 'MH_MEMBER_CANCEL_STATUS', 'cancel' );
		define( 'MH_MEMBERSHIP_MEMBER', 'ultimate_member' );
		define( 'MH_MEMBER_PLAN', 'ultimate_member_plan' );
		define( 'MH_MEM_PLAN_DETAILS', 'member_plan_details' );
		define( 'MH_NEW_MEM_MAIL_SENT', 'ultimate_customer_mail_sent' );
		define( 'MH_UM_ORDERS', 'um_subscription_orders' );
		define( 'MH_SUBSCRIPTION_PAGE', admin_url() . 'admin.php?page=um-plans' );
		define( 'MH_MEMBER_PAGE', admin_url() . 'admin.php?page=um-members' );
	}

	/**
	 * Initialize Modules
	 *
	 * @since 1.1.0
	 */
	public function initialize_modules() {
		do_action( 'memberhub/before_load' );
		require_once plugin_dir_path( __FILE__ ) . 'autoloader.php';
		require_once plugin_dir_path( __FILE__ ) . 'wrapper.php';

		// required plugin check
		$this->required_plugin();
		// Load Plugin modules and classes
		\Membership\Wrapper::instance()->init();
		do_action( 'memberhub/after_load' );
	}

	/**
	 * Check required plugin and throw notice
	 *
	 * @return void
	 */
	public function required_plugin() {
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
		$plugins = array();

		foreach ( $plugins as $key => $value ) {
			if ( ! is_plugin_active( $value['slug'] ) ) {
				add_action( 'admin_notices', array( $this, 'plugin_notice' ) );
			}
		}
	}

	public function plugin_notice() {
		return esc_html__( 'Active required Plugin', 'memberhub' );
	}

	/**
	 * Load Localization Files
	 *
	 */
	public function load_text_domain() {
		load_plugin_textdomain( 'memberhub', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
	}

	/**
	 * Assets Directory Url
	 */
	public static function assets_url() {
		return trailingslashit( self::plugin_url() . 'assets' );
	}

	/**
	 * Build Directory Url
	 */
	public static function build_url() {
		return trailingslashit( self::plugin_url() . 'build' );
	}

	/**
	 * Build Directory Url
	 */
	public static function libs_url() {
		return trailingslashit( self::plugin_url() . 'libs' );
	}

	/**
	 * Assets Folder Directory Path
	 *
	 * @since 1.0.0
	 */
	public static function assets_dir() {
		return trailingslashit( self::plugin_dir() . 'assets' );
	}

	/**
	 * Plugin Core File Directory Url
	 *
	 * @since 1.0.0
	 */
	public static function core_url() {
		return trailingslashit( self::plugin_url() . 'core' );
	}

	/**
	 * Plugin Core File Directory Path
	 *
	 * @since 1.0.0
	 */
	public static function core_dir() {
		return trailingslashit( self::plugin_dir() . 'core' );
	}

	/**
	 * Plugin Libs File Directory Path
	 *
	 * @since 1.0.0
	 */
	public static function libs_dir() {
		return trailingslashit( self::plugin_dir() . 'libs' );
	}

	/**
	 * Plugin Template File Directory Path
	 *
	 * @since 1.0.0
	 */
	public static function template_dir() {
		return trailingslashit( self::plugin_dir() . 'core/templates' );
	}

	/**
	 * Plugin Modules File Directory Path
	 */
	public static function modules_dir() {
		return trailingslashit( self::plugin_dir() . 'core/modules' );
	}


	/**
	 * Plugin Url
	 *
	 * @since 1.0.0
	 */
	public static function plugin_url() {
		return trailingslashit( plugin_dir_url( self::plugin_file() ) );
	}

	/**
	 * Plugin Directory Path
	 *
	 * @since 1.0.0
	 */
	public static function plugin_dir() {
		return trailingslashit( plugin_dir_path( self::plugin_file() ) );
	}

	/**
	 * Plugins Basename
	 *
	 * @since 1.0.0
	 */
	public static function plugins_basename() {
		return plugin_basename( self::plugin_file() );
	}

	/**
	 * Plugin File
	 *
	 * @since 1.0.0
	 */
	public static function plugin_file() {
		return __FILE__;
	}

	/**
	 * Assets Folder Directory Path
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function base_dir() {
		return trailingslashit( self::plugin_dir() . 'base' );
	}
}

// Initiate Plugin
Memberhub::get_instance();
