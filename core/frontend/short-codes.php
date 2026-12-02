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

		add_action( 'template_redirect', array( $this, 'maybe_render_plan_permalink' ), 1 );
		add_filter( 'the_content', array( $this, 'maybe_render_subscription_page' ), 20 );
	}

	/**
	 * Auto-render the plans list on the page chosen in
	 * Settings → General Settings → Subscription page, so selecting the page
	 * is enough. Skipped when the page already contains the shortcode.
	 */
	public function maybe_render_subscription_page( $content ) {
		if ( is_admin() || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$settings = \Membership\Utils\Helper::get_settings();
		$page_id  = ! empty( $settings['membership_page'] ) ? absint( $settings['membership_page'] ) : 0;

		$page_content = (string) get_post_field( 'post_content', $page_id );
		if ( ! $page_id || get_the_ID() !== $page_id || has_shortcode( $page_content, 'memberhub_plans' ) || has_block( 'memberhub-pro/plans', $page_content ) ) {
			return $content;
		}

		return $content . $this->plans_list( array() );
	}

	/**
	 * Serve a clean single-plan URL (e.g. /new-plan-2) for any plan that has a
	 * Subscription Slug set. Runs on a 404 or an attachment page — a real
	 * page/post at that path always wins.
	 */
	public function maybe_render_plan_permalink() {
		// Fallback URL for plans without a slug: /?mh_plan=ID.
		if ( isset( $_GET['mh_plan'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$plan_id = absint( wp_unslash( $_GET['mh_plan'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $plan_id && get_post_type( $plan_id ) === MH_MEMBER_PLAN && get_post_status( $plan_id ) === 'publish' ) {
				$this->render_plan_details( $plan_id );
			}
			return;
		}

		// Attachment pages share the top-level URL space (an uploaded
		// "full-site-access.png" claims /full-site-access/), so a plan slug
		// takes priority over them. Real pages/posts still win.
		if ( ! is_404() && ! is_attachment() ) {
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

		$this->render_plan_details( (int) $found[0] );
	}

	/**
	 * Render a full page with one plan's details (image, price, description,
	 * features, Add to Cart) using the product-style subscription form.
	 *
	 * @param int $plan_id Plan post ID.
	 */
	private function render_plan_details( $plan_id ) {
		status_header( 200 );

		// Reset the main query so the theme doesn't render this as whatever WP
		// matched for the URL (e.g. an attachment page sharing the plan slug,
		// which themes show in a narrow media layout with "Edit Media").
		global $wp_query, $post;
		$wp_query->init_query_flags();
		$wp_query->is_404            = false;
		$wp_query->posts             = array();
		$wp_query->post              = null;
		$wp_query->post_count        = 0;
		$wp_query->found_posts       = 0;
		$wp_query->queried_object    = null;
		$wp_query->queried_object_id = 0;
		$post                        = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$plan_name = (string) get_post_meta( $plan_id, 'plan_name', true );
		if ( '' === $plan_name ) {
			$plan_name = get_the_title( $plan_id );
		}
		add_filter(
			'pre_get_document_title',
			static function () use ( $plan_name ) {
				return $plan_name . ' – ' . get_bloginfo( 'name' );
			}
		);

		get_header();
		echo '<main id="primary" class="site-main mh-plan-single">';
		if ( get_post_meta( $plan_id, 'status', true ) !== 'yes' ) {
			echo '<p class="mh-rf__empty">' . esc_html__( 'This subscription is not available right now.', 'memberhub' ) . '</p>';
		} else {
			echo $this->subscription_reg_form( array( 'subscriptions' => (string) $plan_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template output is escaped.
		}
		echo '</main>';
		get_footer();
		exit;
	}

	/**
	 * [memberhub_plans columns="3" title="" subtitle="" show_header="yes"
	 *  show_filter="yes" show_search="yes" per_page="6" plans="12,15"
	 *  category="" button_text="" title_link="yes"]
	 *
	 * Also used by the "MemberHub Plans" block. Empty title/subtitle/button_text
	 * keep the default text.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function plans_list( $atts ) {
		$atts = shortcode_atts(
			array(
				'columns'     => '3',
				'title'       => '',
				'subtitle'    => '',
				'show_header' => 'yes',
				'show_filter' => 'yes',
				'show_search' => 'yes',
				'per_page'    => '6',
				'plans'       => '',
				'category'    => '',
				'button_text' => '',
				'title_link'  => 'yes',
			),
			$atts,
			'memberhub_plans'
		);
		$yes  = function ( $v ) {
			return ! in_array( strtolower( (string) $v ), array( 'no', 'false', '0', 'off', '' ), true );
		};
		$ids  = is_array( $atts['plans'] ) ? $atts['plans'] : explode( ',', (string) $atts['plans'] );

		ob_start();
		\Membership\Utils\Helper::get_template(
			'subscription-page.php',
			array(
				'columns'     => max( 1, min( 6, absint( $atts['columns'] ) ) ),
				'title'       => sanitize_text_field( (string) $atts['title'] ),
				'subtitle'    => sanitize_textarea_field( (string) $atts['subtitle'] ),
				'show_header' => $yes( $atts['show_header'] ),
				'show_filter' => $yes( $atts['show_filter'] ),
				'show_search' => $yes( $atts['show_search'] ),
				'per_page'    => max( 1, absint( $atts['per_page'] ) ),
				'plan_ids'    => array_filter( array_map( 'absint', $ids ) ),
				'category'    => is_array( $atts['category'] ) ? $atts['category'] : (string) $atts['category'], // Comma list allowed; sanitized in the template.
				'button_text' => sanitize_text_field( (string) $atts['button_text'] ),
				'title_link'  => $yes( $atts['title_link'] ),
			)
		);
		return ob_get_clean();
	}

	public function subscription_reg_form( $atts ) {
		// shortcode option
		$atts = extract(
			shortcode_atts(
				array(
					'template' 			=> '1',
					'subscriptions' 	=> '',
					'button_text'   	=> '',
				), $atts )
		);
		ob_start();
		if ( file_exists( \Memberhub::template_dir().'reg-form/reg-form.php' ) ) {
			include_once \Memberhub::template_dir().'reg-form/reg-form.php';
		}
		return ob_get_clean();
	}

}
