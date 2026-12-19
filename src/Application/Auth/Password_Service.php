<?php
/**
 * Password authentication.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Security\Authentication_Policy;
use LoginPlus\MobileAuth\Security\Rate_Limiter;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Password_Service {
	public function authenticate( string $mobile, string $password ): WP_User|WP_Error {
		$allowed = ( new Authentication_Policy() )->require_password();
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$limited = $this->limit( $mobile, false );
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}
		$user          = ( new Identity_Service() )->find( $mobile );
		$login         = $user ? $user->user_login : 'loginplus_invalid_' . substr( hash( 'sha256', $mobile ), 0, 20 );
		$authenticated = wp_authenticate( $login, $password );
		if ( ! $user || is_wp_error( $authenticated ) || $authenticated->ID !== $user->ID ) {
			$limited = $this->limit( $mobile, true );
			if ( is_wp_error( $limited ) ) {
				return $limited;
			}
			return new WP_Error( 'loginplus_invalid_credentials', __( 'شماره موبایل یا رمز عبور صحیح نیست.', 'loginplus-mobile-auth' ), array( 'status' => 403 ) );
		}
		( new Rate_Limiter() )->clear( 'password_login', 'mobile|' . $mobile );
		return $authenticated;
	}

	private function limit( string $mobile, bool $increment ): bool|WP_Error {
		$security = Settings::get( 'security' );
		$limit    = max( 1, min( 20, absint( $security['password_attempts'] ?? 5 ) ) );
		$window   = max( 1, min( 1440, absint( $security['password_window_minutes'] ?? 15 ) ) ) * MINUTE_IN_SECONDS;
		$subjects = array( 'mobile|' . $mobile );
		$ip       = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$subjects[] = 'ip|' . $ip;
		}
		$limiter = new Rate_Limiter();
		foreach ( $subjects as $subject ) {
			$result = $increment ? $limiter->hit( 'password_login', $subject, $limit, $window ) : $limiter->check( 'password_login', $subject, $limit, $window );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		return true;
	}
}
