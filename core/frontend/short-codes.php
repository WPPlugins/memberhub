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
			'reg_form' 	=> 'subscription_reg_form',
		);

		if ( ! empty( $shortcode_arr ) ) {
			foreach ( $shortcode_arr as $key => $value ) {
				add_shortcode( $key, [$this, $value] );
			}
		}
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
