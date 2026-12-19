<?php
/**
 * SMS.ir new panel verification provider.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Providers;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Smsir_Provider {
	private const ENDPOINT = 'https://api.sms.ir/v1/send/verify';

	public function send_verify( string $api_key, int $template_id, string $mobile, string $parameter_name, string $code ): array|WP_Error {
		return $this->send_template( $api_key, $template_id, $mobile, array( $parameter_name => $code ) );
	}

	public function send_template( string $api_key, int $template_id, string $mobile, array $parameters ): array|WP_Error {
		$payload_parameters = array();
		foreach ( $parameters as $name => $value ) {
			$payload_parameters[] = array( 'name' => (string) $name, 'value' => (string) $value );
		}
		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array(
					'X-API-KEY'    => $api_key,
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json; charset=utf-8',
				),
				'body' => wp_json_encode(
					array(
						'mobile'     => $mobile,
						'templateId' => $template_id,
						'parameters' => $payload_parameters,
					)
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'loginplus_smsir_connection', __( 'اتصال به SMS.ir برقرار نشد.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}
		$status_code = wp_remote_retrieve_response_code( $response );
		$data        = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $data ) || 1 !== (int) ( $data['status'] ?? 0 ) ) {
			$message = is_array( $data ) && is_scalar( $data['message'] ?? null ) ? sanitize_text_field( (string) $data['message'] ) : '';
			return new WP_Error( 'loginplus_smsir_rejected', $message ?: __( 'ارسال پیامک توسط SMS.ir پذیرفته نشد.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		return array( 'success' => true );
	}
}
