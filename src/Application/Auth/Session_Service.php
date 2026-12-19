<?php
/**
 * WordPress authentication session management.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Session_Service {
	public function login( WP_User $user, bool $apply_authentication_policy = false ): bool|WP_Error {
		$current = get_user_by( 'id', $user->ID );
		if ( ! $current instanceof WP_User || $current->user_login !== $user->user_login ) {
			return new WP_Error( 'loginplus_invalid_account', __( 'Authentication could not be completed.', 'loginplus-mobile-auth' ), array( 'status' => 403 ) );
		}
		$user = $current;
		if ( $apply_authentication_policy ) {
			$checked = apply_filters( 'wp_authenticate_user', $user, '' );
			if ( is_wp_error( $checked ) ) {
				return new WP_Error( 'loginplus_authentication_denied', __( 'Authentication could not be completed.', 'loginplus-mobile-auth' ), array( 'status' => 403 ) );
			}
			if ( ! $checked instanceof WP_User || $checked->ID !== $user->ID ) {
				return new WP_Error( 'loginplus_invalid_account', __( 'Authentication could not be completed.', 'loginplus-mobile-auth' ), array( 'status' => 403 ) );
			}
			$user = $checked;
		}
		$remember = ! empty( Settings::get( 'fields' )['persistent_login'] );
		$filter   = static fn( int $seconds ): int => YEAR_IN_SECONDS;
		if ( $remember ) {
			add_filter( 'auth_cookie_expiration', $filter, PHP_INT_MAX );
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember, is_ssl() );
		if ( $remember ) {
			remove_filter( 'auth_cookie_expiration', $filter, PHP_INT_MAX );
		}
		do_action( 'wp_login', $user->user_login, $user ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
		return true;
	}
}
