<?php
/**
 * Melipayamak REST provider.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Providers;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Melipayamak_Provider {
	private const ENDPOINT = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';

	public function send_pattern( string $username, string $password, string $mobile, int $body_id, array $variables ): array|WP_Error {
		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json; charset=utf-8',
				),
				'body'        => wp_json_encode(
					array(
						'username' => $username,
						'password' => $password,
						'text'     => implode( ';', array_map( 'strval', $variables ) ),
						'to'       => $mobile,
						'bodyId'   => $body_id,
					),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'loginplus_provider_connection', __( 'اتصال به ملی پیامک برقرار نشد.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$data        = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $data ) ) {
			return new WP_Error( 'loginplus_provider_response', __( 'پاسخ دریافتی از ملی پیامک معتبر نبود.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}

		if ( 1 !== (int) ( $data['RetStatus'] ?? 0 ) || 'Ok' !== (string) ( $data['StrRetStatus'] ?? '' ) ) {
			return new WP_Error( 'loginplus_provider_rejected', $this->error_message( $data['Value'] ?? '' ), array( 'status' => 400 ) );
		}

		return array( 'success' => true );
	}

	private function error_message( mixed $code ): string {
		$messages = array(
			'-110' => __( 'برای این حساب باید از API Key به‌جای رمز عبور استفاده شود.', 'loginplus-mobile-auth' ),
			'-109' => __( 'IP سرور در پنل ملی پیامک مجاز نشده است.', 'loginplus-mobile-auth' ),
			'-108' => __( 'IP سرور به دلیل تلاش ناموفق مسدود شده است.', 'loginplus-mobile-auth' ),
			'-5'   => __( 'متغیرهای الگو یا شناسه متن با الگوی تأییدشده مطابقت ندارند.', 'loginplus-mobile-auth' ),
			'-4'   => __( 'شناسه متن صحیح یا تأییدشده نیست.', 'loginplus-mobile-auth' ),
			'0'    => __( 'نام کاربری یا رمز عبور ملی پیامک صحیح نیست.', 'loginplus-mobile-auth' ),
			'2'    => __( 'اعتبار پنل ملی پیامک کافی نیست.', 'loginplus-mobile-auth' ),
			'18'   => __( 'شماره موبایل آزمایشی معتبر نیست.', 'loginplus-mobile-auth' ),
		);

		return $messages[ (string) $code ] ?? __( 'ارسال پیامک توسط ملی پیامک پذیرفته نشد.', 'loginplus-mobile-auth' );
	}
}
