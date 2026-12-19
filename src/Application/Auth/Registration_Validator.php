<?php
/**
 * Registration field validation.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Support\Mobile_Normalizer;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Registration_Validator {
	public function validate( array $settings, array $input ): array|WP_Error {
		$clean = array();
		foreach ( $settings['registration_fields'] as $key => $field ) {
			if ( empty( $field['enabled'] ) ) {
				continue;
			}
			$value = 'password' === $key ? (string) ( $input[ $key ] ?? '' ) : sanitize_text_field( $input[ $key ] ?? '' );
			if ( 'national_id' === $key ) {
				$value = Mobile_Normalizer::digits( $value );
			}
			if ( ! empty( $field['required'] ) && '' === $value ) {
				return new WP_Error( 'loginplus_required_field', __( 'لطفاً تمام فیلدهای اجباری را تکمیل کنید.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
			}
			$password_length = 'password' === $key && function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
			if ( 'password' === $key && '' !== $value && $password_length < 8 ) {
				return new WP_Error( 'loginplus_weak_password', __( 'رمز عبور باید حداقل ۸ کاراکتر باشد.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
			}
			if ( 'password' === $key && $password_length > 4096 ) {
				return new WP_Error( 'loginplus_invalid_password', __( 'رمز عبور بیش از حد طولانی است.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
			}
			if ( 'password' === $key && '' === $value ) {
				continue;
			}
			if ( in_array( $key, array( 'first_name', 'last_name' ), true ) && strlen( $value ) > 200 ) {
				return new WP_Error( 'loginplus_invalid_field', __( 'مقدار واردشده بیش از حد طولانی است.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
			}
			if ( 'email' === $key && '' !== $value ) {
				$value = sanitize_email( Mobile_Normalizer::digits( $value ) );
				if ( ! is_email( $value ) || email_exists( $value ) ) {
					return new WP_Error( 'loginplus_invalid_email', __( 'ایمیل واردشده معتبر یا قابل استفاده نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
				}
			}
			if ( 'national_id' === $key && '' !== $value && ! preg_match( '/^\d{10}$/', $value ) ) {
				return new WP_Error( 'loginplus_invalid_national_id', __( 'کد ملی باید ۱۰ رقم باشد.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
			}
			$clean[ $key ] = $value;
		}

		foreach ( $settings['custom_fields'] as $field ) {
			if ( empty( $field['enabled'] ) ) {
				continue;
			}
			$key   = 'custom_' . $field['key'];
			$value = sanitize_text_field( $input[ $key ] ?? '' );
			if ( ! empty( $field['required'] ) && '' === $value ) {
				return new WP_Error( 'loginplus_required_field', __( 'لطفاً تمام فیلدهای اجباری را تکمیل کنید.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
			}
			if ( strlen( $value ) > 500 ) {
				return new WP_Error( 'loginplus_invalid_field', __( 'مقدار واردشده بیش از حد طولانی است.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
			}
			$clean[ $key ] = $value;
		}
		return $clean;
	}
}
