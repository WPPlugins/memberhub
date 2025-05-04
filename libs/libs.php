<?php

namespace Membership\Libs;

defined( 'ABSPATH' ) || exit;

use Membership\Libs\Onboard\Classes\Onboard_Status;
use Membership\Utils\Singleton;

/**
 * Base Class
 *
 * @since 1.0.0
 */
class Libs {

	use Singleton;

	/**
	 * Initialize all modules.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init() {
		if ( is_admin() ) {
			// Ajax submit
			if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
				Onboard_Status::instance()->init();
			}
		} 

	}
}
