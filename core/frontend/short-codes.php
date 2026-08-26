<?php

namespace Membership\Core\Frontend;

defined( 'ABSPATH' ) || die();

use Membership\Utils\Singleton;
/**
 * Base Class
 *
 * @since 1.0.0
 */
class ShortCodes {

	use Singleton;

	/**
	 * Initialize all modules.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init() {
		$shortcode_arr = array(
			'reg_form'        => 'subscription_reg_form',
			'memberhub_plans' => 'plans_list',
		);

		if ( ! empty( $shortcode_arr ) ) {
			foreach ( $shortcode_arr as $key => $value ) {
				add_shortcode( $key, [$this, $value] );
			}
		}

		add_action( 'template_redirect', array( $this, 'maybe_render_plan_permalink' ) );
	}

	/**
	 * Serve a clean single-plan URL (e.g. /new-plan-2) for any plan that has a
	 * Subscription Slug set. Only runs on an actual 404 — a real page/post at
	 * that path always wins, so this can never shadow existing content.
	 */
	public function maybe_render_plan_permalink() {
		if ( ! is_404() ) {
			return;
		}

		$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
		$home_path = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( $home_path !== '' && strpos( $path, $home_path ) === 0 ) {
			$path = trim( substr( $path, strlen( $home_path ) ), '/' );
		}

		// Only a single path segment — never touch multi-segment URLs, so this
		// can't collide with WooCommerce endpoints, nested pages, etc.
		if ( $path === '' || strpos( $path, '/' ) !== false ) {
			return;
		}

		$slug  = sanitize_title( $path );
		$found = get_posts( array(
			'post_type'      => MH_MEMBER_PLAN,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => 'plan_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		) );

		if ( empty( $found ) ) {
			return;
		}

		status_header( 200 );
		global $wp_query;
		$wp_query->is_404 = false;

		get_header();
		\Membership\Utils\Helper::get_template( 'subscription-page.php', array( 'plan_slug' => $slug ) );
		get_footer();
		exit;
	}

	public function plans_list( $atts ) {
		$atts = shortcode_atts( array( 'columns' => '3' ), $atts );
		ob_start();
		\Membership\Utils\Helper::get_template( 'subscription-page.php', array( 'columns' => absint( $atts['columns'] ) ) );
		return ob_get_clean();
	}

	public function subscription_reg_form( $atts ) {
		// shortcode option
		$atts = extract(
			shortcode_atts(
				array(
					'template' 			=> '1',
					'subscriptions' 	=> ''
				), $atts )
		);
		ob_start();
		if ( file_exists( \Memberhub::template_dir().'reg-form/reg-form.php' ) ) {
			include_once \Memberhub::template_dir().'reg-form/reg-form.php';
		}
		return ob_get_clean();
	}

}
