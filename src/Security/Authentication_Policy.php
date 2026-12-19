<?php
/**
 * Server-side authentication policy.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Security;

use LoginPlus\MobileAuth\Application\Settings;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Authentication_Policy {
	public function require_password(): bool|WP_Error {
		$mode = (string) ( Settings::get( 'fields' )['login_mode'] ?? 'otp' );
		return in_array( $mode, array( 'password', 'mixed' ), true ) ? true : $this->denied();
	}

	public function require_otp(): bool|WP_Error {
		$mode = (string) ( Settings::get( 'fields' )['login_mode'] ?? 'otp' );
		return in_array( $mode, array( 'otp', 'mixed' ), true ) ? true : $this->denied();
	}

	private function denied(): WP_Error {
		return new WP_Error( 'loginplus_auth_method_disabled', __( 'This authentication method is disabled.', 'loginplus-mobile-auth' ), array( 'status' => 403 ) );
	}
}
