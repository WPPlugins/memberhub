<?php

namespace Membership;

use Memberhub;

class Wrapper {

	private static $instance;

	/**
	 * __construct function
	 *
	 * @since 1.0.0
	 */
	public function __construct() {

		// Load autoload method.
		Autoloader::run();
		// pro & others menu
		add_filter( 'plugin_action_links_' . Memberhub::plugins_basename(), array( $this, 'add_action_links' ) );
	}

		/**
		 * Add required links
		 *
		 * @param [type] $actions
		 * @return array
		 */
	public function add_action_links( $actions ) {
		$this->custom_css();
		$actions[] = '<a href="' . esc_url( get_admin_url( null, 'admin.php?page=um-settings' ) ) . '">' .
		esc_html__( 'Settings', 'memberhub' ) . '</a>';
		if ( ! class_exists( 'MemberHubPro' ) ) {
			$actions[] = '<a href="https://wpbens.com/plugin/memberhub" class="membership-go-pro" target="_blank">' . esc_html__( 'Go To Premium', 'memberhub' ) . '</a>';
		}

		return $actions;
	}

	/**
	 * Custom css
	 *
	 * @param string $template
	 * @return void
	 */
	public function custom_css() {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
			global $custom_css;
			$custom_css = '
				.membership-go-pro {
					color: #086808;
					font-weight: bold;
				}
			';

		wp_register_style( 'membership-go-pro', false, array(), \Memberhub::get_version() );
		wp_enqueue_style( 'membership-go-pro' );
		wp_add_inline_style( 'membership-go-pro', $custom_css );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	}

	/**
	 * Load License module
	 */
	public function init() {
		// Core files
		\Membership\Core\Core::instance()->init();
		// Enqueue Assets
		\Membership\Base\Enqueue::instance()->init();
		// Deactivation Feedback
		\Membership\Core\Admin\DeactivationFeedback::instance()->init();
	}


	/**
	 * Singleton Instance
	 *
	 * @return Wrapper
	 */
	public static function instance() {

		if ( ! self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}
}
