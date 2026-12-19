<?php
/**
 * Shared REST response headers.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Http;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Auth_Response_Headers {
	public function register(): void {
		add_filter( 'rest_post_dispatch', array( $this, 'add_retry_after' ), 10, 3 );
	}

	public function add_retry_after( $response, $server, WP_REST_Request $request ) {
		if ( ! $response instanceof WP_REST_Response || ! str_starts_with( $request->get_route(), '/loginplus/v1/' ) || 429 !== $response->get_status() ) {
			return $response;
		}
		$data  = $response->get_data();
		$retry = absint( $data['data']['retry_after'] ?? 0 );
		if ( $retry ) {
			$response->header( 'Retry-After', (string) $retry );
		}
		return $response;
	}
}
