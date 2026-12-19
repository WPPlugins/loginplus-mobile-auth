<?php
/**
 * Registration REST endpoint.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Application\Auth\Redirect_Service;
use LoginPlus\MobileAuth\Application\Auth\Registration_Service;
use LoginPlus\MobileAuth\Application\Auth\Session_Service;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Registration_Controller {
	public function register(): void { add_action( 'rest_api_init', array( $this, 'routes' ) ); }
	public function routes(): void {
		register_rest_route(
			'loginplus/v1', '/register',
			array(
				'methods' => WP_REST_Server::CREATABLE, 'callback' => array( $this, 'create' ), 'permission_callback' => '__return_true',
				'args' => array(
					'token' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'fields' => array( 'required' => true, 'type' => 'object' ),
				),
			)
		);
	}
	public function create( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		nocache_headers();
		$fields = $request->get_param( 'fields' );
		if ( ! is_array( $fields ) ) { return new WP_Error( 'loginplus_invalid_registration', __( 'درخواست ثبت‌نام معتبر نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) ); }
		$result = ( new Registration_Service() )->register( (string) $request->get_param( 'token' ), $fields );
		if ( is_wp_error( $result ) ) { return $result; }
		$session = ( new Session_Service() )->login( $result['user'] );
		if ( is_wp_error( $session ) ) { return $session; }
		$redirect = ( new Redirect_Service() )->resolve( (string) $result['redirect_to'] );
		return new WP_REST_Response( array( 'success' => true, 'redirect' => $redirect ), 201, array( 'Cache-Control' => 'no-store' ) );
	}
}
