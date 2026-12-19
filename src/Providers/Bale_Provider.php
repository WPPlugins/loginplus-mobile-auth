<?php
/**
 * Bale Safir OTP provider.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Providers;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Bale_Provider {
	private const V2_TOKEN_URL = 'https://safir.bale.ai/api/v2/auth/token';
	private const V2_SEND_URL  = 'https://safir.bale.ai/api/v2/send_otp';
	private const V3_SEND_URL  = 'https://safir.bale.ai/api/v3/send_message';

	public function send( array $settings, string $mobile, string $code ): bool|WP_Error {
		$version = 'v2' === ( $settings['api_version'] ?? '' ) ? 'v2' : 'v3';
		$phone   = $this->format_phone( $mobile );
		if ( '' === $phone || 1 !== preg_match( '/^\d{3,8}$/', $code ) ) {
			return new WP_Error( 'loginplus_bale_invalid_payload', __( 'شماره موبایل یا کد تأیید برای بله معتبر نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		return 'v2' === $version ? $this->send_v2( $settings, $phone, $code ) : $this->send_v3( $settings, $phone, $code );
	}

	private function send_v2( array $settings, string $phone, string $code ): bool|WP_Error {
		$client_id     = (string) ( $settings['client_id'] ?? '' );
		$client_secret = (string) ( $settings['client_secret'] ?? '' );
		if ( '' === $client_id || '' === $client_secret ) {
			return new WP_Error( 'loginplus_bale_incomplete', __( 'اطلاعات اتصال سفیر بله کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		$token = $this->v2_token( $client_id, $client_secret );
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = wp_remote_post(
			self::V2_SEND_URL,
			array(
				'timeout' => 12,
				'headers' => array( 'Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'phone' => $phone, 'otp' => (int) $code ) ),
			)
		);

		return $this->validate_response( $response );
	}

	private function send_v3( array $settings, string $phone, string $code ): bool|WP_Error {
		$api_key = (string) ( $settings['api_key'] ?? '' );
		$bot_id  = absint( $settings['bot_id'] ?? 0 );
		if ( '' === $api_key || 0 === $bot_id ) {
			return new WP_Error( 'loginplus_bale_incomplete', __( 'اطلاعات اتصال سفیر بله کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		$response = wp_remote_post(
			self::V3_SEND_URL,
			array(
				'timeout' => 12,
				'headers' => array( 'api-access-key' => $api_key, 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'request_id'   => wp_generate_uuid4(),
						'bot_id'       => $bot_id,
						'phone_number' => $phone,
						'message_data' => array( 'otp_message' => array( 'otp' => $code ) ),
					)
				),
			)
		);

		return $this->validate_response( $response );
	}

	private function v2_token( string $client_id, string $client_secret ): string|WP_Error {
		$cache_key = 'loginplus_bale_' . substr( hash( 'sha256', $client_id . '|' . $client_secret ), 0, 24 );
		$cached    = get_transient( $cache_key );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$response = wp_remote_post(
			self::V2_TOKEN_URL,
			array(
				'timeout' => 12,
				'body'    => array(
					'grant_type'    => 'client_credentials',
					'client_secret' => $client_secret,
					'scope'         => 'read',
					'client_id'     => $client_id,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'loginplus_bale_connection', __( 'اتصال به سفیر بله برقرار نشد.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( wp_remote_retrieve_response_code( $response ) < 200 || wp_remote_retrieve_response_code( $response ) >= 300 || ! is_array( $data ) || empty( $data['access_token'] ) ) {
			return new WP_Error( 'loginplus_bale_auth', __( 'احراز هویت سفیر بله ناموفق بود.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		$ttl = max( 60, absint( $data['expires_in'] ?? 3600 ) - 60 );
		set_transient( $cache_key, (string) $data['access_token'], $ttl );
		return (string) $data['access_token'];
	}

	private function validate_response( array|WP_Error $response ): bool|WP_Error {
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'loginplus_bale_connection', __( 'اتصال به سفیر بله برقرار نشد.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}

		$status = wp_remote_retrieve_response_code( $response );
		$data   = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status >= 200 && $status < 300 && ( ! is_array( $data ) || empty( $data['error_data'] ) ) ) {
			return true;
		}

		$message = is_array( $data ) ? sanitize_text_field( (string) ( $data['message'] ?? $data['error_description'] ?? '' ) ) : '';
		return new WP_Error( 'loginplus_bale_rejected', $message ?: __( 'سفیر بله درخواست ارسال کد را نپذیرفت.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
	}

	private function format_phone( string $mobile ): string {
		$digits = preg_replace( '/\D+/', '', $mobile );
		if ( 1 === preg_match( '/^09\d{9}$/', (string) $digits ) ) {
			return '98' . substr( (string) $digits, 1 );
		}
		return 1 === preg_match( '/^989\d{9}$/', (string) $digits ) ? (string) $digits : '';
	}
}
