<?php
/**
 * OTP REST endpoints.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Application\Auth\Otp_Service;
use LoginPlus\MobileAuth\Application\Auth\Redirect_Service;
use LoginPlus\MobileAuth\Application\Auth\Session_Service;
use LoginPlus\MobileAuth\Application\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Otp_Controller {
	public function register(): void { add_action( 'rest_api_init', array( $this, 'routes' ) ); }
	public function routes(): void {
		register_rest_route( 'loginplus/v1', '/challenge', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => array( $this, 'challenge' ), 'permission_callback' => '__return_true', 'args' => array( 'mobile' => Auth_Request::mobile_arg(), 'redirect_to' => array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw' ) ) ) );
		register_rest_route( 'loginplus/v1', '/verify', array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => array( $this, 'verify' ), 'permission_callback' => '__return_true', 'args' => array( 'challenge' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ), 'code' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) ) ) );
	}
	public function challenge( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		nocache_headers();
		$result = ( new Otp_Service() )->create( (string) $request->get_param( 'mobile' ), (string) $request->get_param( 'redirect_to' ) );
		return is_wp_error( $result ) ? $result : new WP_REST_Response( $result, 200, array( 'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0' ) );
	}
	public function verify( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		nocache_headers();
		$result = ( new Otp_Service() )->verify( (string) $request->get_param( 'challenge' ), (string) $request->get_param( 'code' ) );
		if ( is_wp_error( $result ) ) { return $result; }
		if ( isset( $result['user'] ) ) {
			$session = ( new Session_Service() )->login( $result['user'], true );
			if ( is_wp_error( $session ) ) { return $session; }
			$redirect = ( new Redirect_Service() )->resolve( (string) $result['redirect_to'] );
			return new WP_REST_Response( array( 'success' => true, 'authenticated' => true, 'redirect' => $redirect ), 200, array( 'Cache-Control' => 'no-store' ) );
		}
		$fields = Settings::get( 'fields' );
		return new WP_REST_Response( array( 'success' => true, 'registration_required' => true, 'token' => $result['registration_token'], 'fields' => array( 'registration_fields' => $fields['registration_fields'], 'custom_fields' => $fields['custom_fields'] ) ), 200, array( 'Cache-Control' => 'no-store' ) );
	}
}
