<?php
/**
 * Mobile identity REST endpoint.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Security\Rate_Limiter;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Identity_Controller {
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}
	public function routes(): void {
		register_rest_route( 'loginplus/v1', '/identify', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => array( $this, 'identify' ), 'permission_callback' => '__return_true', 'args' => array( 'mobile' => Auth_Request::mobile_arg() ) ) );
	}
	public function identify( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		nocache_headers();
		$mobile   = (string) $request->get_param( 'mobile' );
		$subjects = array( 'mobile|' . $mobile );
		$ip       = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$subjects[] = 'ip|' . $ip;
		}
		$limiter = new Rate_Limiter();
		foreach ( $subjects as $subject ) {
			$result = $limiter->hit( 'identify', $subject, 30, MINUTE_IN_SECONDS * 15 );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		$settings = Settings::get( 'fields' );
		return new WP_REST_Response( array( 'next' => $settings['login_mode'] ), 200, array( 'Cache-Control' => 'no-store, private' ) );
	}
}
