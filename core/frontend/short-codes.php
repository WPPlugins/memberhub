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
