<?php

namespace Membership\Core\Models;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Helper;
use Membership\Utils\Singleton;

class Modules {

	use Singleton;

	public function init() {
		add_action( 'init', array( $this, 'save_modules' ) );
		add_action( 'wp_ajax_mh_save_module', array( $this, 'ajax_save_module' ) );
	}

	public function save_modules() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( ! empty( $_POST['save_modules'] ) && 'um-modules' == $_POST['save_modules'] ) {
			$modules                = Helper::get_modules_key();
			$modules['wp_modules']  = ! empty( $_POST['wp_modules'] ) ? sanitize_text_field( wp_unslash( $_POST['wp_modules'] ) ) : 'no';
			$modules['woo_modules'] = ! empty( $_POST['woo_modules'] ) ? sanitize_text_field( wp_unslash( $_POST['woo_modules'] ) ) : 'no';
			update_option( MH_MODULES_SAVINGS, $modules );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	public function ajax_save_module() {
		check_ajax_referer( 'mh_modules_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$key   = sanitize_key( $_POST['module_key'] ?? '' );
		$value = sanitize_text_field( wp_unslash( $_POST['value'] ?? 'no' ) );

		if ( ! in_array( $key, array( 'wp_modules', 'woo_modules', 'stripe_module', 'paypal_module', 'course_module' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid module' ) );
		}

		$modules         = array_merge( Helper::get_modules_key(), Helper::get_modules() );
		$modules[ $key ] = ( $value === 'yes' ) ? 'yes' : 'no';

		update_option( MH_MODULES_SAVINGS, $modules );
		wp_send_json_success( array( 'module' => $key, 'value' => $modules[ $key ] ) );
	}
}
