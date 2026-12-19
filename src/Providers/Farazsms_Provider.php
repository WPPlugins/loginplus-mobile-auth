<?php
/**
 * Faraz SMS / IranPayamak REST provider.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Providers;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Farazsms_Provider {
	private const ENDPOINT = 'https://api.iranpayamak.com/ws/v1/sms/pattern';

	public function send_pattern( string $api_key, string $pattern_code, string $mobile, string $variable_name, string $code, string $line_number = '90008361' ): array|WP_Error {
		return $this->send_pattern_params( $api_key, $pattern_code, $mobile, array( $variable_name => $code ), $line_number );
	}

	public function send_pattern_params( string $api_key, string $pattern_code, string $mobile, array $parameters, string $line_number = '90008361' ): array|WP_Error {
		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array(
					'Api-Key'      => $api_key,
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json; charset=utf-8',
				),
				'body'        => wp_json_encode(
					array(
						'code'          => $pattern_code,
						'recipient'     => $mobile,
						'attributes'    => $parameters,
						'line_number'   => $line_number ?: '90008361',
						'number_format' => 'english',
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'loginplus_faraz_connection', __( 'اتصال به فراز اس‌ام‌اس برقرار نشد.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$data        = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $data ) ) {
			return new WP_Error( 'loginplus_faraz_response', __( 'پاسخ دریافتی از فراز اس‌ام‌اس معتبر نبود.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}
		if ( 'error' === ( $data['status'] ?? '' ) ) {
			$message = sanitize_text_field( is_scalar( $data['message'] ?? null ) ? (string) $data['message'] : '' );
			return new WP_Error( 'loginplus_faraz_rejected', $message ?: __( 'ارسال پیامک توسط فراز اس‌ام‌اس پذیرفته نشد.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		return array( 'success' => true );
	}
}
