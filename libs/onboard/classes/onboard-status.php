<?php

namespace Membership\Libs\Onboard\Classes;

use Membership\Utils\Helper;
use Membership\Utils\Singleton;

defined( 'ABSPATH' ) || exit;

class Onboard_Status{

    use Singleton;

    private $onboard_key = 'create_members_onboard';
    private $onboard_value = 'active';

    public function init() {
		$callback = array( 'send_onboard_data' );
		if ( ! empty( $callback ) ) {
			foreach ( $callback as $key => $value ) {
				add_action( 'wp_ajax_' . $value, array( $this, $value ) );
				add_action( 'wp_ajax_nopriv_' . $value, array( $this, $value ) );
			}
		}
	}

    public function send_onboard_data() {

		Helper::instance()->verify_nonce( 'ult_mem_nonce', sanitize_key( $_POST['ult_mem_nonce'] ) );

		$this->is_onboard();

		if ( isset( $_POST['params']['newsletter_email'] ) && ! empty( $_POST['params']['newsletter_email'] ) ) {

			$data = array(
				'email'           => sanitize_email( wp_unslash( $_POST['params']['newsletter_email'] ) ),
				'environment_id'  => 1,
				'contact_list_id' => 1,
			);

		}else{
			$data = array(
				'email'           => sanitize_email( 'dummy@woooplugin.com' ),
				'environment_id'  => 1,
				'contact_list_id' => 1,
			);
		}

		$data = Data_Sender::instance()->sendOnboardData( 'newsletter', $data );

		return wp_send_json_success( array('location' => admin_url() . 'admin.php?page=um-settings' ) );

    }

    public function is_onboard() {
		if ( ! get_option( $this->onboard_key ) ) {
			add_option( $this->onboard_key, $this->onboard_value );
		}
	}
}