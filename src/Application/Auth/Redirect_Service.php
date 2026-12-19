<?php
/**
 * Safe post-authentication redirects.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;

defined( 'ABSPATH' ) || exit;

final class Redirect_Service {
	public function resolve( string $requested = '' ): string {
		$requested = $this->internal( $requested );
		if ( '' !== $requested ) {
			return $requested;
		}
		$configured = $this->internal( (string) ( Settings::get( 'redirects' )['after_auth_url'] ?? '' ) );
		if ( '' !== $configured ) {
			return $configured;
		}
		$page_id = absint( Settings::get( 'general' )['account_page_id'] ?? 0 );
		$url     = $page_id ? get_permalink( $page_id ) : home_url( '/' );
		return $url ?: home_url( '/' );
	}

	public function internal( string $url ): string {
		if ( '' === $url ) {
			return '';
		}
		$url       = wp_validate_redirect( $url, '' );
		$home_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$url_host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return '' !== $url && $home_host === $url_host ? $url : '';
	}
}
