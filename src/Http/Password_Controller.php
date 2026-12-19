<?php
/**
 * Password authentication REST endpoint.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Application\Auth\Password_Service;
use LoginPlus\MobileAuth\Application\Auth\Redirect_Service;
use LoginPlus\MobileAuth\Application\Auth\Session_Service;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Password_Controller {
	public function register(): void { add_action( 'rest_api_init', array( $this, 'routes' ) ); }
	public function routes(): void {
		register_rest_route(
			'loginplus/v1', '/password-login',
			array(
				'methods' => WP_REST_Server::CREATABLE, 'callback' => array( $this, 'login' ), 'permission_callback' => '__return_true',
				'args' => array(
					'mobile' => Auth_Request::mobile_arg(),
					'password' => array( 'required' => true, 'type' => 'string', 'validate_callback' => static fn( $value ): bool => '' !== (string) $value && strlen( (string) $value ) <= 4096 ),
					'redirect_to' => array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw' ),
				),
			)
		);
	}
	public function login( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		nocache_headers();
		$user = ( new Password_Service() )->authenticate( (string) $request->get_param( 'mobile' ), (string) $request->get_param( 'password' ) );
		if ( is_wp_error( $user ) ) { return $user; }
		$session = ( new Session_Service() )->login( $user );
		if ( is_wp_error( $session ) ) { return $session; }
		$redirect = ( new Redirect_Service() )->resolve( (string) $request->get_param( 'redirect_to' ) );
		return new WP_REST_Response( array( 'success' => true, 'redirect' => $redirect ), 200, array( 'Cache-Control' => 'no-store' ) );
	}
}
