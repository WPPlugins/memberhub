<?php

namespace Membership\Base;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;

/**
 * MemberHub Pro 50% discount banner.
 * Shown only on MemberHub admin pages while MemberHub Pro is not active.
 */
class PromoBanner {

	use Singleton;

	const META_KEY     = 'memberhub_pro_discount_banner_dismissed';
	const DISMISS_DAYS = 7;
	const URL          = 'https://wpbens.com/deals/#memberhub';

	/**
	 * Initialize
	 */
	public function init() {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'wp_ajax_memberhub_dismiss_discount_banner', array( $this, 'dismiss' ) );
	}

	/**
	 * Is Pro active
	 */
	private function is_pro_active() {
		return class_exists( 'MemberhubPro' ) || class_exists( '\MembershipPro\Wrapper' );
	}

	/**
	 * Is current screen a MemberHub admin page
	 */
	private function is_memberhub_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return 'ultimate-membership' === $page || 0 === strpos( $page, 'um-' );
	}

	/**
	 * Should banner be shown for current user
	 */
	private function should_show() {
		if ( $this->is_pro_active() || ! current_user_can( 'manage_options' ) || ! $this->is_memberhub_page() ) {
			return false;
		}

		$dismissed = (int) get_user_meta( get_current_user_id(), self::META_KEY, true );

		return ! $dismissed || ( time() - $dismissed ) > ( self::DISMISS_DAYS * DAY_IN_SECONDS );
	}

	/**
	 * Render banner
	 */
	public function render() {
		if ( ! $this->should_show() ) {
			return;
		}

		$nonce = wp_create_nonce( 'memberhub_dismiss_discount_banner' );
		?>
		<div class="notice inline memberhub-ltd-banner is-dismissible" data-nonce="<?php echo esc_attr( $nonce ); ?>">
			<div class="memberhub-ltd-banner__badge"><?php echo esc_html__( '50% OFF', 'memberhub' ); ?></div>
			<div class="memberhub-ltd-banner__content">
				<strong><?php echo esc_html__( 'MemberHub Pro — 50% Off!', 'memberhub' ); ?></strong>
				<span><?php echo esc_html__( 'Unlock advanced access rules, members-only pricing, free shipping rules and every Pro feature at half price.', 'memberhub' ); ?></span>
			</div>
			<a class="memberhub-ltd-banner__btn" href="<?php echo esc_url( self::URL ); ?>" target="_blank" rel="noopener noreferrer">
				<?php echo esc_html__( 'Grab the Deal', 'memberhub' ); ?>
			</a>
		</div>
		<style>
			.memberhub-ltd-banner{display:flex;align-items:center;gap:18px;padding:16px 44px 16px 20px!important;margin:0!important;border:0!important;border-radius:0;background:linear-gradient(120deg,#4f46e5 0%,#7c3aed 55%,#db2777 100%)!important;box-shadow:0 6px 20px rgba(79,70,229,.25);color:#fff}
			.memberhub-ltd-banner__badge{flex-shrink:0;background:#facc15;color:#1e1b4b;font-weight:800;font-size:15px;padding:10px 12px;border-radius:6px;line-height:1;transform:rotate(-3deg);box-shadow:0 3px 8px rgba(0,0,0,.2)}
			.memberhub-ltd-banner__content{flex:1;display:flex;flex-direction:column;gap:4px;font-size:13px;color:rgba(255,255,255,.88)}
			.memberhub-ltd-banner__content strong{font-size:16px;color:#fff}
			.memberhub-ltd-banner__btn{flex-shrink:0;background:#facc15;color:#1e1b4b!important;text-decoration:none;font-weight:700;padding:10px 20px;border-radius:6px;transition:transform .15s,background .15s}
			.memberhub-ltd-banner__btn:hover{background:#fde047;transform:translateY(-1px)}
			.memberhub-ltd-banner .notice-dismiss:before{color:rgba(255,255,255,.8)}
			.memberhub-ltd-banner .notice-dismiss:hover:before{color:#fff}
			@media (max-width:782px){.memberhub-ltd-banner{flex-wrap:wrap}}
		</style>
		<script>
			jQuery(function($){
				$(document).on('click', '.memberhub-ltd-banner .notice-dismiss', function(){
					var $b = $(this).closest('.memberhub-ltd-banner');
					$.post(ajaxurl, { action: 'memberhub_dismiss_discount_banner', nonce: $b.data('nonce') });
				});
			});
		</script>
		<?php
	}

	/**
	 * AJAX dismiss
	 */
	public function dismiss() {
		check_ajax_referer( 'memberhub_dismiss_discount_banner', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}

		update_user_meta( get_current_user_id(), self::META_KEY, time() );
		wp_send_json_success();
	}
}
