<?php
/**
 * IPPanel Edge REST provider.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Providers;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Ippanel_Provider {
	private const ENDPOINT        = 'https://edge.ippanel.com/v1/api/send';
	private const LEGACY_ENDPOINT = 'https://ippanel.com/patterns/pattern';

	public function send_pattern_with_credentials( array $settings, string $mobile, string $code ): array|WP_Error {
		$method = 'credentials' === ( $settings['auth_method'] ?? '' ) ? 'credentials' : 'api_key';
		if ( 'credentials' === $method ) {
			return $this->send_legacy_pattern( $settings, $mobile, $code );
		}

		return $this->send_pattern(
			(string) ( $settings['api_key'] ?? '' ),
			(string) ( $settings['pattern_code'] ?? '' ),
			$mobile,
			(string) ( $settings['variable_name'] ?? 'code' ),
			$code,
			(string) ( $settings['from_number'] ?? '' )
		);
	}

	public function send_pattern( string $api_key, string $pattern_code, string $mobile, string $variable_name, string $code, string $from_number ): array|WP_Error {
		return $this->send_pattern_params( $api_key, $pattern_code, $mobile, array( $variable_name => $code ), $from_number );
	}

	public function send_pattern_params( string $api_key, string $pattern_code, string $mobile, array $parameters, string $from_number ): array|WP_Error {
		$recipient = '+98' . substr( $mobile, 1 );
		$sender    = $this->e164( $from_number );
		if ( ! preg_match( '/^\+98[0-9A-Za-z]+$/', $sender ) ) {
			return new WP_Error( 'loginplus_ippanel_sender', __( 'شماره خط فرستنده آی‌پی‌پنل باید با فرمت بین‌المللی مانند +983000505 وارد شود.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		$response  = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array(
					'Authorization' => $api_key,
					'Accept'        => 'application/json',
					'Content-Type'  => 'application/json; charset=utf-8',
				),
				'body'        => wp_json_encode(
					array(
						'sending_type' => 'pattern',
						'from_number'  => $sender,
						'code'         => $pattern_code,
						'recipients'   => array( $recipient ),
						'params'       => $parameters,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'loginplus_ippanel_connection', __( 'اتصال به آی‌پی‌پنل برقرار نشد.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}
		$status_code = wp_remote_retrieve_response_code( $response );
		$data        = json_decode( wp_remote_retrieve_body( $response ), true );
		$accepted    = is_array( $data ) && true === ( $data['meta']['status'] ?? false );
		if ( $status_code < 200 || $status_code >= 300 || ! $accepted ) {
			$message = is_array( $data ) && is_scalar( $data['meta']['message'] ?? null ) ? sanitize_text_field( (string) $data['meta']['message'] ) : '';
			return new WP_Error( 'loginplus_ippanel_rejected', $message ?: __( 'ارسال پیامک توسط آی‌پی‌پنل پذیرفته نشد.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		return array( 'success' => true );
	}

	private function e164( string $number ): string {
		$number = strtr(
			$number,
			array( '۰'=>'0', '۱'=>'1', '۲'=>'2', '۳'=>'3', '۴'=>'4', '۵'=>'5', '۶'=>'6', '۷'=>'7', '۸'=>'8', '۹'=>'9', '٠'=>'0', '١'=>'1', '٢'=>'2', '٣'=>'3', '٤'=>'4', '٥'=>'5', '٦'=>'6', '٧'=>'7', '٨'=>'8', '٩'=>'9' )
		);
		$number = preg_replace( '/\D+/', '', $number );
		return '+' . ltrim( (string) $number, '+' );
	}

	private function send_legacy_pattern( array $settings, string $mobile, string $code ): array|WP_Error {
		$username     = (string) ( $settings['username'] ?? '' );
		$password     = (string) ( $settings['password'] ?? '' );
		$pattern_code = (string) ( $settings['pattern_code'] ?? '' );
		$variable     = (string) ( $settings['variable_name'] ?? 'code' );
		$from_number  = (string) ( $settings['from_number'] ?? '' );
		if ( '' === $username || '' === $password ) {
			return new WP_Error( 'loginplus_ippanel_credentials', __( 'نام کاربری و رمز عبور آی‌پی‌پنل کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		if ( '' === $pattern_code || '' === $variable || '' === $from_number ) {
			return new WP_Error( 'loginplus_ippanel_pattern', __( 'اطلاعات الگوی آی‌پی‌پنل کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		$url = add_query_arg(
			array(
				'username'     => $username,
				'password'     => $password,
				'from'         => $from_number,
				'to'           => wp_json_encode( array( $mobile ) ),
				'input_data'   => wp_json_encode( array( $variable => $code ) ),
				'pattern_code' => $pattern_code,
			),
			self::LEGACY_ENDPOINT
		);
		$response = wp_remote_post(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array( 'Accept' => 'application/json' ),
				'body'        => array( $variable => $code ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'loginplus_ippanel_connection', __( 'اتصال به آی‌پی‌پنل برقرار نشد.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}

		$status = wp_remote_retrieve_response_code( $response );
		$body   = trim( wp_remote_retrieve_body( $response ) );
		$data   = json_decode( $body, true );
		$failed = $status < 200 || $status >= 300 || '' === $body || false === $data || ( is_array( $data ) && ( false === ( $data['status'] ?? true ) || isset( $data['error'] ) ) );
		if ( $failed ) {
			$message = is_array( $data ) && is_scalar( $data['message'] ?? null ) ? sanitize_text_field( (string) $data['message'] ) : '';
			return new WP_Error( 'loginplus_ippanel_rejected', $message ?: __( 'ارسال پیامک توسط آی‌پی‌پنل پذیرفته نشد.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		return array( 'success' => true );
	}
}
