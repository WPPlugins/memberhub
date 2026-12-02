<?php

namespace Membership\Base;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Helper;
use Membership\Utils\Singleton;
use Membership\Core\Models\Plans as PlansModel;

/**
 * Enqueue all css and js file class
 */
class Enqueue {

	use Singleton;


	/**
	 * Main calling function
	 */
	public function init() {
		// backend asset
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_assets' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
		// frontend asset
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_enqueue_assets' ) );
	}

	/**
	 * Add module state classes to MemberHub/WooCommerce admin screens.
	 */
	public function admin_body_class( $classes ) {
		if ( ! Helper::is_module_enabled( 'woo_modules' ) ) {
			$classes .= ' memberhub-woo-module-disabled';
		}

		return $classes;
	}


	/**
	 * all admin js files function
	 */
	public function admin_get_scripts() {
		$js_dir     = \Memberhub::assets_dir() . 'js/';
		$script_arr = array(
			'um-chart'                => array(
				'src'     => \Memberhub::assets_url() . 'js/um-chart.js',
				'version' => \Memberhub::get_version(),
				'deps'    => array( 'jquery' ),
			),
			'um-admin-js'             => array(
				'src'     => \Memberhub::assets_url() . 'js/admin.js',
				'version' => file_exists( $js_dir . 'admin.js' ) ? filemtime( $js_dir . 'admin.js' ) : \Memberhub::get_version(),
				'deps'    => array( 'jquery', 'ultimate-member-select2', 'um-flat-picker', 'um-chart', 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-block-library', 'wp-format-library', 'wp-editor', 'wp-i18n' ),
			),
			'ultimate-member-select2' => array(
				'src'     => \Memberhub::assets_url() . 'js/select2.js',
				'version' => \Memberhub::get_version(),
				'deps'    => array( 'jquery' ),
			),
			'um-flat-picker'          => array(
				'src'     => \Memberhub::assets_url() . 'js/um-flatpickr.min.js',
				'version' => \Memberhub::get_version(),
				'deps'    => array( 'jquery' ),
			),
		);

		return $script_arr;
	}

	/**
	 * all admin css files function
	 *
	 * @param array
	 */
	public function admin_get_styles() {
		$css_dir = \Memberhub::assets_dir() . 'css/';
		return array(
			'ultimate-member-admin'   => array(
				'src'     => \Memberhub::assets_url() . 'css/admin.css',
				'version' => file_exists( $css_dir . 'admin.css' ) ? filemtime( $css_dir . 'admin.css' ) : \Memberhub::get_version(),
			),
			'ultimate-member-select2' => array(
				'src'     => \Memberhub::assets_url() . 'css/select2.css',
				'version' => \Memberhub::get_version(),
			),
			'ultimate-flatpickr'      => array(
				'src'     => \Memberhub::assets_url() . 'css/member-flatpickr.min.css',
				'version' => \Memberhub::get_version(),
			),
		);
	}

	/**
	 * Enqueue admin js and css function
	 *
	 * @param  $var
	 */
	public function admin_enqueue_assets() {
		$screen = get_current_screen();
		$pages  = Helper::admin_unique_id();

		// load js in specific pages
		if ( is_admin() && ( in_array( $screen->id, $pages ) ) ) {

			foreach ( $this->admin_get_scripts() as $key => $value ) {
				$deps    = ! empty( $value['deps'] ) ? $value['deps'] : false;
				$version = ! empty( $value['version'] ) ? $value['version'] : false;
				wp_enqueue_script( $key, $value['src'], $deps, $version, true );
			}

			// css
			foreach ( $this->admin_get_styles() as $key => $value ) {
				$deps    = isset( $value['deps'] ) ? $value['deps'] : false;
				$version = ! empty( $value['version'] ) ? $value['version'] : false;
				wp_enqueue_style( $key, $value['src'], $deps, $version, 'all' );
			}

			// Block editor styles (already registered by WordPress core).
			wp_enqueue_style( 'wp-block-editor' );
			wp_enqueue_style( 'wp-edit-blocks' );
			wp_enqueue_style( 'wp-block-library' );
			wp_enqueue_style( 'wp-block-library-theme' );
			wp_enqueue_style( 'wp-components' );
			wp_enqueue_script( 'wp-block-library' );
			wp_enqueue_script( 'wp-format-library' );
			wp_enqueue_script( 'wp-editor' );

			// MemberHub → Member Emails (compose, preview, retry).
			if ( 'memberhub_page_um-member-emails' === $screen->id ) {
				$me_js = \Memberhub::assets_dir() . 'js/member-emails.js';
				wp_enqueue_script( 'mh-member-emails', \Memberhub::assets_url() . 'js/member-emails.js', array( 'um-admin-js', 'wp-i18n' ), file_exists( $me_js ) ? filemtime( $me_js ) : \Memberhub::get_version(), true );
				wp_set_script_translations( 'mh-member-emails', 'memberhub' );
			}

			// Media library for the plan feature image picker.
			if ( isset( $_GET['plan'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_enqueue_media();
			}

			extract( Helper::instance()->get_settings() );
			// localize for admin
			$form_data                      = array();
			$form_data['ajax_url']          = admin_url( 'admin-ajax.php' );
			$form_data['currency']          = Helper::currency_symbol();
			$form_data['is_pro_active']     = class_exists( 'MemberhubPro' ) ? true : false;
			$form_data['woo_module_enabled'] = Helper::is_module_enabled( 'woo_modules' );
			$form_data['ult_mem_nonce']     = wp_create_nonce( 'ult_mem_nonce' );
			$form_data['subscription_page'] = MH_SUBSCRIPTION_PAGE;
			$form_data['MH_MEMBER_PAGE']    = MH_MEMBER_PAGE;
			wp_localize_script( 'um-admin-js', 'membership_admin', $form_data );
			wp_localize_script( 'um-admin-js', 'mh_i18n', array(
				'enabled'       => __( 'Enabled', 'memberhub' ),
				'disabled'      => __( 'Disabled', 'memberhub' ),
				'welcome'       => __( 'Welcome Email', 'memberhub' ),
				'expiry'        => __( 'Expiry Reminder', 'memberhub' ),
				'cancellation'  => __( 'Cancellation Email', 'memberhub' ),
			) );
		}
	}



	/**
	 * all js files function
	 */
	public function frontend_get_scripts() {
		$public_js = \Memberhub::assets_dir() . 'js/public.js';
        $script_arr =  array(
			'member_hub-public-js'    => array(
                'src'     => \Memberhub::assets_url() . 'js/public.js',
                'version' => file_exists( $public_js ) ? filemtime( $public_js ) : \Memberhub::get_version(),
                'deps'    => ['jquery'],
            ),
		);
        
        return $script_arr;
	}

	/**
	 * all css files function
	 */
	public function frontend_get_styles() {
		$public_css = \Memberhub::assets_dir() . 'css/public.css';
		$enqueue = array(
			'ultimate-member-public' => array(
				'src'     => \Memberhub::assets_url() . 'css/public.css',
				'version' => file_exists( $public_css ) ? filemtime( $public_css ) : \Memberhub::get_version(),
			),
		);

		return $enqueue;
	}

	/**
	 * Enqueue admin js and css function
	 */
	public function frontend_enqueue_assets() {
		// js
		$scripts = $this->frontend_get_scripts();

		foreach ( $scripts as $key => $value ) {
			$deps    = isset( $value['deps'] ) ? $value['deps'] : false;
			$version = ! empty( $value['version'] ) ? $value['version'] : false;
			wp_enqueue_script( $key, $value['src'], $deps, $version, true );
		}

		// css
		$styles = $this->frontend_get_styles();

		foreach ( $styles as $key => $value ) {
			$deps    = isset( $value['deps'] ) ? $value['deps'] : false;
			$version = ! empty( $value['version'] ) ? $value['version'] : false;
			wp_enqueue_style( $key, $value['src'], $deps, $version, 'all' );
		}
	}
}
