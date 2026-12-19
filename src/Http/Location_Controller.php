<?php
/**
 * Public visitor location status endpoint.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Security\Location_Detector;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Location_Controller {
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_route' ) );
	}

	public function register_route(): void {
		register_rest_route(
			'loginplus/v1',
			'/location-status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'status' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public function status(): WP_REST_Response {
		nocache_headers();
		$settings = Settings::get( 'security' );
		$show     = ! empty( $settings['location_enabled'] ) && ( new Location_Detector() )->is_outside_iran();
		return new WP_REST_Response(
			array( 'show' => $show, 'message' => $show ? (string) $settings['location_message'] : '' ),
			200,
			array( 'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0' )
		);
	}
}
