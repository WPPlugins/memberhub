<?php

namespace Membership\Libs\Onboard\Classes;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;


class Data_Sender{

    use Singleton;

    private $api_url = 'https://wpbens.com/wp-json/woooplugin';
    private $onboard_key = 'create_members_onboard';

	private function getUrl( $route ) {
		return $this->api_url . '/v1/' . $route;
	}

	public function sendOnboardData( $route, $data ) {
		$response = wp_remote_post(
			$this->getUrl( $route ),
			array(
				'method'      => 'POST',
				'data_format' => 'body',
				'headers'     => array(
					'Content-Type' => 'application/json',
				),
				'body'        => wp_json_encode( $data ),
			)
		);

		return $response;
	}
    
}