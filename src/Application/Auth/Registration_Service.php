<?php
/**
 * Registration workflow.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Challenge_Repository;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Identity_Repository;
use WP_Error;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Registration_Service {
	public function register( string $token, array $input ): array|WP_Error {
		$tokens = new Challenge_Repository();
		$record = $tokens->get_registration( $token );
		if ( ! $record || empty( $record['target'] ) ) {
			return new WP_Error( 'loginplus_invalid_registration', __( 'درخواست ثبت‌نام معتبر یا فعال نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		if ( ( new Identity_Service() )->find( (string) $record['target'] ) ) {
			return new WP_Error( 'loginplus_mobile_exists', __( 'این شماره قبلاً ثبت شده است.', 'loginplus-mobile-auth' ), array( 'status' => 409 ) );
		}

		$settings  = Settings::get( 'fields' );
		$validated = ( new Registration_Validator() )->validate( $settings, $input );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}
		$general = Settings::get( 'general' );
		$roles   = Settings::registration_roles();
		if ( ! $roles ) {
			return new WP_Error( 'loginplus_registration_role_unavailable', __( 'No safe registration role is available.', 'loginplus-mobile-auth' ), array( 'status' => 503 ) );
		}
		$role = sanitize_key( $general['registration_role'] ?? Settings::default_registration_role() );
		$role = isset( $roles[ $role ] ) ? $role : Settings::default_registration_role();
		if ( ! $tokens->consume( absint( $record['id'] ) ) ) {
			return new WP_Error( 'loginplus_invalid_registration', __( 'این درخواست ثبت‌نام قبلاً استفاده شده است.', 'loginplus-mobile-auth' ), array( 'status' => 409 ) );
		}

		$user_id = wp_insert_user(
			array(
				'user_login' => $this->username( (string) $record['target'], (string) $general['username_format'] ),
				'user_pass'  => $validated['password'] ?? wp_generate_password( 24, true, true ),
				'user_email' => $validated['email'] ?? '',
				'first_name' => $validated['first_name'] ?? '',
				'last_name'  => $validated['last_name'] ?? '',
				'role'       => $role,
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return new WP_Error( 'loginplus_registration_failed', __( 'ساخت حساب کاربری انجام نشد.', 'loginplus-mobile-auth' ), array( 'status' => 500 ) );
		}

		$identity = new Identity_Repository();
		if ( ! $identity->attach_mobile( $user_id, (string) $record['target'] ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $user_id );
			return new WP_Error( 'loginplus_mobile_exists', __( 'این شماره موبایل به حساب دیگری متصل است.', 'loginplus-mobile-auth' ), array( 'status' => 409 ) );
		}
		update_user_meta( $user_id, 'loginplus_mobile', $record['target'] );
		update_user_meta( $user_id, 'loginplus_mobile_verified', 1 );
		if ( isset( $validated['national_id'] ) ) {
			update_user_meta( $user_id, 'loginplus_national_id', $validated['national_id'] );
		}
		foreach ( $settings['custom_fields'] as $field ) {
			$key = 'custom_' . $field['key'];
			if ( ! empty( $field['enabled'] ) && isset( $validated[ $key ] ) ) {
				update_user_meta( $user_id, 'loginplus_' . $field['key'], $validated[ $key ] );
			}
		}
		do_action( 'loginplus_user_registered', $user_id );
		$user = get_user_by( 'id', $user_id );
		return $user instanceof WP_User ? array( 'user' => $user, 'redirect_to' => (string) $record['redirect_to'] ) : new WP_Error( 'loginplus_registration_failed', __( 'ساخت حساب کاربری انجام نشد.', 'loginplus-mobile-auth' ), array( 'status' => 500 ) );
	}

	private function username( string $mobile, string $format ): string {
		if ( 'random' === $format ) {
			do {
				$username = strtolower( wp_generate_password( 8, false, false ) );
			} while ( username_exists( $username ) );
			return $username;
		}
		return 'mobile_98' === $format ? '98' . substr( $mobile, 1 ) : $mobile;
	}
}
