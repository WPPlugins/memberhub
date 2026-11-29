<?php

namespace Membership\Core;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;
use Membership\Core\Modules\Members;
use Membership\Core\Frontend as Frontend;

/**
 * Base Class
 *
 * @since 1.0.0
 */
class Core {

	use Singleton;

	/**
	 * Initialize all modules.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'mh_daily_expiry_check', array( '\Membership\Core\Models\Members', 'send_expiry_reminder_mail' ) );
		if ( ! wp_next_scheduled( 'mh_daily_expiry_check' ) ) {
			wp_schedule_event( time(), 'daily', 'mh_daily_expiry_check' );
		}

		if ( class_exists( 'WooCommerce' ) && \Membership\Utils\Helper::is_module_enabled( 'woo_modules' ) ) {
			if ( file_exists(\Memberhub::core_dir() . '/package/subscription-data-store.php' ) ) {
				include_once \Memberhub::core_dir() . '/package/subscription-data-store.php'; 
			}	
			if ( file_exists( \Memberhub::core_dir() . 'package/subscription-order-item.php' ) ) {
				include_once \Memberhub::core_dir() . 'package/subscription-order-item.php';
			}
			\Membership\Core\Package\Package::instance()->init();
			// Order → membership sync must run on admin, frontend, REST and gateway webhook requests.
			\Membership\Core\Package\Order_Membership::instance()->init();
		}
		
		if ( is_admin() ) {
			add_action( 'admin_init', array( '\Membership\Utils\Helper', 'migrate_email_templates' ) );
			\Membership\Core\Admin\Hooks::instance()->init();
			\Membership\Core\Models\Modules::instance()->init();
			// Plans import / export (Pro).
			\Membership\Core\Modules\Plans\Import_Export::instance()->init();

			// Load admin menus
			\Membership\Core\Admin\Menus::instance()->init();
			// Pro discount banner
			\Membership\Base\PromoBanner::instance()->init();
			// Ajax submit
			if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
				\Membership\Base\Actions::instance()->init();
			}
		} else {
			add_action( 'init', array( $this, 'frontend_actions' ) );
		}

		Members\Wrap::instance()->init();

		// Members (subscriber / customer) don't get the WordPress toolbar on the site.
		add_filter( 'show_admin_bar', array( $this, 'maybe_hide_admin_bar' ), 20 );

	}

	/**
	 * Hide the front-end admin bar for users who can't edit content
	 * (subscribers, customers). Staff keep it.
	 *
	 * Filter `memberhub_hide_admin_bar` (bool, WP_User) to change this.
	 *
	 * @param bool $show Current value.
	 * @return bool
	 */
	public function maybe_hide_admin_bar( $show ) {
		if ( ! $show || ! is_user_logged_in() ) {
			return $show;
		}
		$hide = ! current_user_can( 'edit_posts' );
		return apply_filters( 'memberhub_hide_admin_bar', $hide, wp_get_current_user() ) ? false : $show;
	}

	/**
	 * Frontend actions
	 *
	 * @return void
	 */	
	public function frontend_actions() {		
		Frontend\ShortCodes::instance()->init();
		Frontend\Frontend::instance()->init();
		Frontend\ContentRestriction\Content::instance()->init();
	}
}
