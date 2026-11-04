<?php

namespace Membership\Core\Modules\Plans;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Helper;
use Membership\Utils\Singleton;

/**
 * Import / Export subscription plans as JSON (Pro feature).
 */
class Import_Export {
	use Singleton;

	const EXPORT_ACTION = 'mh_export_plans';
	const IMPORT_ACTION = 'mh_import_plans';
	const FILE_VERSION  = 1;

	/**
	 * Meta keys never exported/imported.
	 *
	 * @var array
	 */
	private $skip_meta = array( '_edit_lock', '_edit_last', '_wp_old_slug' );

	public function init() {
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( $this, 'handle_export' ) );
		add_action( 'admin_post_' . self::IMPORT_ACTION, array( $this, 'handle_import' ) );
	}

	/**
	 * Plans list URL.
	 */
	private function plans_url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=um-plans' ) );
	}

	/**
	 * Common permission + pro check.
	 */
	private function guard( $nonce_action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'memberhub' ) );
		}
		check_admin_referer( $nonce_action );
		if ( ! Helper::is_pro_active() ) {
			wp_safe_redirect( $this->plans_url( array( 'mh_ie' => 'pro' ) ) );
			exit;
		}
	}

	/**
	 * Download all plans as a JSON file.
	 */
	public function handle_export() {
		$this->guard( self::EXPORT_ACTION );

		$posts = get_posts(
			array(
				'post_type'      => MH_MEMBER_PLAN,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);

		$plans = array();
		foreach ( $posts as $post ) {
			$meta = array();
			foreach ( (array) get_post_custom_keys( $post->ID ) as $key ) {
				if ( in_array( $key, $this->skip_meta, true ) ) {
					continue;
				}
				$meta[ $key ] = get_post_meta( $post->ID, $key, true );
			}

			$plans[] = array(
				'id'      => $post->ID,
				'title'   => $post->post_title,
				'content' => $post->post_content,
				'status'  => $post->post_status,
				'meta'    => $meta,
			);
		}

		$payload = array(
			'plugin'   => 'memberhub',
			'type'     => 'plans',
			'version'  => self::FILE_VERSION,
			'exported' => gmdate( 'c' ),
			'site'     => home_url(),
			'plans'    => $plans,
		);

		$file_name = 'memberhub-plans-' . gmdate( 'Y-m-d' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $file_name . '"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Import plans from uploaded JSON file. Always creates new plans.
	 */
	public function handle_import() {
		$this->guard( self::IMPORT_ACTION );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$file = isset( $_FILES['mh_plans_file'] ) ? $_FILES['mh_plans_file'] : null;

		if ( empty( $file['tmp_name'] ) || ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			wp_safe_redirect( $this->plans_url( array( 'mh_ie' => 'nofile' ) ) );
			exit;
		}

		$ext = strtolower( pathinfo( sanitize_file_name( $file['name'] ), PATHINFO_EXTENSION ) );
		$raw = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( (string) $raw, true );

		if ( 'json' !== $ext || ! is_array( $data ) || ( $data['plugin'] ?? '' ) !== 'memberhub'
			|| ( $data['type'] ?? '' ) !== 'plans' || ! isset( $data['plans'] ) || ! is_array( $data['plans'] ) ) {
			wp_safe_redirect( $this->plans_url( array( 'mh_ie' => 'invalid' ) ) );
			exit;
		}

		$allowed_status = array( 'publish', 'draft', 'pending', 'private' );
		$count          = 0;

		foreach ( $data['plans'] as $plan ) {
			if ( ! is_array( $plan ) ) {
				continue;
			}
			$status = in_array( $plan['status'] ?? '', $allowed_status, true ) ? $plan['status'] : 'publish';

			$post_id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => MH_MEMBER_PLAN,
						'post_title'   => sanitize_text_field( $plan['title'] ?? '' ),
						'post_content' => wp_kses_post( $plan['content'] ?? '' ),
						'post_status'  => $status,
					)
				),
				true
			);

			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}

			foreach ( (array) ( $plan['meta'] ?? array() ) as $key => $value ) {
				$key = sanitize_key( $key );
				if ( '' === $key || in_array( $key, $this->skip_meta, true ) ) {
					continue;
				}
				update_post_meta( $post_id, $key, wp_slash( $value ) );
			}
			++$count;
		}

		wp_safe_redirect( $this->plans_url( array( 'mh_ie' => 'imported', 'mh_count' => $count ) ) );
		exit;
	}

	/**
	 * Admin notice after import/export redirect.
	 */
	public static function notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$state = isset( $_GET['mh_ie'] ) ? sanitize_key( wp_unslash( $_GET['mh_ie'] ) ) : '';
		$count = isset( $_GET['mh_count'] ) ? absint( $_GET['mh_count'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$messages = array(
			/* translators: %d: number of imported plans */
			'imported' => array( 'success', sprintf( _n( '%d subscription imported.', '%d subscriptions imported.', $count, 'memberhub' ), $count ) ),
			'nofile'   => array( 'error', __( 'Please choose a file to import.', 'memberhub' ) ),
			'invalid'  => array( 'error', __( 'Invalid file. Please upload a MemberHub subscriptions JSON export.', 'memberhub' ) ),
			'pro'      => array( 'warning', __( 'Import / Export is a Pro feature.', 'memberhub' ) ),
		);

		if ( ! isset( $messages[ $state ] ) ) {
			return;
		}
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $state ][0] ),
			esc_html( $messages[ $state ][1] )
		);
	}
}
