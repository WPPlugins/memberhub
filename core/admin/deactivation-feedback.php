<?php
/**
 * Deactivation Feedback
 *
 * Shows a feedback modal when the user deactivates the plugin.
 *
 * @package Memberhub
 */

namespace Membership\Core\Admin;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;

class DeactivationFeedback {

	use Singleton;

	/**
	 * Plugin basename.
	 *
	 * @var string
	 */
	private $plugin_basename;

	/**
	 * API endpoint to receive feedback.
	 *
	 * @var string
	 */
	private $api_url = 'https://wpbens.com/wp-json/bens/v1/deactivation-feedback';

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init() {
		$this->plugin_basename = \Memberhub::plugins_basename();

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_footer', array( $this, 'render_modal' ) );
		add_action( 'wp_ajax_memberhub_deactivation_feedback', array( $this, 'handle_feedback' ) );
	}

	/**
	 * Only load on the plugins page.
	 *
	 * @return bool
	 */
	private function is_plugins_page() {
		$screen = get_current_screen();
		return $screen && 'plugins' === $screen->id;
	}

	/**
	 * Enqueue modal assets on plugins page only.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->is_plugins_page() ) {
			return;
		}

		$css_file = \Memberhub::assets_dir() . 'css/deactivation-feedback.css';
		$js_file  = \Memberhub::assets_dir() . 'js/deactivation-feedback.js';

		// Version by file modified time so browsers never serve a stale copy.
		wp_enqueue_style(
			'memberhub-deactivation-feedback',
			\Memberhub::assets_url() . 'css/deactivation-feedback.css',
			array(),
			file_exists( $css_file ) ? filemtime( $css_file ) : \Memberhub::get_version()
		);

		wp_enqueue_script(
			'memberhub-deactivation-feedback',
			\Memberhub::assets_url() . 'js/deactivation-feedback.js',
			array( 'jquery' ),
			file_exists( $js_file ) ? filemtime( $js_file ) : \Memberhub::get_version(),
			true
		);

		wp_localize_script(
			'memberhub-deactivation-feedback',
			'memberhub_deactivation',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'memberhub_deactivation_feedback' ),
				'slug'     => dirname( $this->plugin_basename ),
			)
		);
	}

	/**
	 * Get feedback reasons.
	 *
	 * @return array
	 */
	private function get_reasons() {
		return array(
			'no_longer_needed'        => esc_html__( 'I no longer need the plugin', 'memberhub' ),
			'found_better_plugin'     => esc_html__( 'I found a better plugin', 'memberhub' ),
			'could_not_get_to_work'   => esc_html__( 'I couldn\'t get the plugin to work', 'memberhub' ),
			'temporary_deactivation'  => esc_html__( 'It\'s a temporary deactivation', 'memberhub' ),
			'plugin_broke_site'       => esc_html__( 'The plugin broke my site', 'memberhub' ),
			'missing_feature'         => esc_html__( 'I need a specific feature that is missing', 'memberhub' ),
			'other'                   => esc_html__( 'Other', 'memberhub' ),
		);
	}

	/**
	 * Render the feedback modal HTML in the admin footer.
	 *
	 * @return void
	 */
	public function render_modal() {
		if ( ! $this->is_plugins_page() ) {
			return;
		}

		$reasons = $this->get_reasons();
		?>
		<div id="memberhub-deactivation-modal" class="memberhub-deactivation-modal" style="display:none;">
			<div class="memberhub-deactivation-modal-overlay"></div>
			<div class="memberhub-deactivation-modal-content">
				<div class="memberhub-deactivation-modal-header">
					<button type="button" class="memberhub-deactivation-close" aria-label="<?php esc_attr_e( 'Close', 'memberhub' ); ?>">&times;</button>
					<h3><?php esc_html_e( 'Quick Feedback', 'memberhub' ); ?></h3>
					<p><?php esc_html_e( 'If you have a moment, please let us know why you are deactivating MemberHub:', 'memberhub' ); ?></p>
				</div>
				<div class="memberhub-deactivation-modal-body">
					<ul class="memberhub-deactivation-reasons">
						<?php foreach ( $reasons as $key => $label ) : ?>
							<li>
								<label>
									<input type="radio" name="memberhub_deactivation_reason" value="<?php echo esc_attr( $key ); ?>" />
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
					<div class="memberhub-deactivation-manual">
						<label for="memberhub-deactivation-message"><?php esc_html_e( 'Anything else you want to tell us?', 'memberhub' ); ?></label>
						<textarea id="memberhub-deactivation-message" class="memberhub-deactivation-message" rows="3" placeholder="<?php esc_attr_e( 'Write your feedback here...', 'memberhub' ); ?>"></textarea>
					</div>
				</div>
				<div class="memberhub-deactivation-modal-footer">
					<button type="button" class="button-link memberhub-deactivation-skip">
						<?php esc_html_e( 'Skip & Deactivate', 'memberhub' ); ?>
					</button>
					<button type="button" class="button button-primary memberhub-deactivation-submit" disabled>
						<?php esc_html_e( 'Submit & Deactivate', 'memberhub' ); ?>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle the AJAX feedback submission.
	 *
	 * @return void
	 */
	public function handle_feedback() {
		check_ajax_referer( 'memberhub_deactivation_feedback', 'nonce' );

		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ) );
		}

		$reason = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		$allowed = array_merge( array_keys( $this->get_reasons() ), array( 'skipped' ) );

		if ( empty( $reason ) ) {
			$reason = '' !== $message ? 'other' : 'skipped';
		}

		if ( ! in_array( $reason, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid reason.' ) );
		}

		$body = array(
			'plugin_name' => 'memberhub',
			'reason'      => $reason,
			'feedback'    => $message,
			'site_url'    => home_url(),
		);

		// Blocking request: non-blocking calls are often dropped before
		// they reach the server, so the feedback never arrives.
		$response = wp_remote_post(
			$this->api_url,
			array(
				'timeout' => 5,
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		wp_send_json_success( array( 'code' => wp_remote_retrieve_response_code( $response ) ) );
	}
}
