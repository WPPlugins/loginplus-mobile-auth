<?php
/**
 * Sends OTP through the selected provider.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Providers\Bale_Provider;
use LoginPlus\MobileAuth\Providers\Farazsms_Provider;
use LoginPlus\MobileAuth\Providers\Ippanel_Provider;
use LoginPlus\MobileAuth\Providers\Melipayamak_Provider;
use LoginPlus\MobileAuth\Providers\Smsir_Provider;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Otp_Sender {
	public function configuration(): array|WP_Error {
		$providers = Settings::get( 'provider' );
		$active    = in_array( $providers['active_provider'] ?? '', array( 'melipayamak', 'farazsms', 'ippanel', 'smsir' ), true ) ? $providers['active_provider'] : 'melipayamak';
		$settings  = $providers[ $active ];
		if ( 'farazsms' === $active ) {
			$configured = ! empty( $settings['api_key'] ) && ! empty( $settings['pattern_code'] ) && ! empty( $settings['variable_name'] );
		} elseif ( 'ippanel' === $active ) {
			$auth       = 'credentials' === ( $settings['auth_method'] ?? '' ) ? ! empty( $settings['username'] ) && ! empty( $settings['password'] ) : ! empty( $settings['api_key'] );
			$configured = $auth && ! empty( $settings['pattern_code'] ) && ! empty( $settings['variable_name'] ) && ! empty( $settings['from_number'] );
		} elseif ( 'smsir' === $active ) {
			$configured = ! empty( $settings['api_key'] ) && ! empty( $settings['template_id'] ) && ! empty( $settings['parameter_name'] );
		} else {
			$configured = ! empty( $settings['username'] ) && ! empty( $settings['password'] ) && ! empty( $settings['body_id'] );
		}
		return $configured ? array( 'active' => $active, 'settings' => $settings ) : new WP_Error( 'loginplus_provider_unavailable', __( 'سرویس ارسال کد در دسترس نیست.', 'loginplus-mobile-auth' ), array( 'status' => 503 ) );
	}

	public function send( array $configuration, string $mobile, string $code ): bool|WP_Error {
		$active   = $configuration['active'];
		$settings = $configuration['settings'];
		if ( 'farazsms' === $active ) {
			$result = ( new Farazsms_Provider() )->send_pattern( (string) $settings['api_key'], (string) $settings['pattern_code'], $mobile, (string) $settings['variable_name'], $code, (string) ( $settings['line_number'] ?? '90008361' ) );
		} elseif ( 'ippanel' === $active ) {
			$result = ( new Ippanel_Provider() )->send_pattern_with_credentials( $settings, $mobile, $code );
		} elseif ( 'smsir' === $active ) {
			$result = ( new Smsir_Provider() )->send_verify( (string) $settings['api_key'], absint( $settings['template_id'] ), $mobile, (string) $settings['parameter_name'], $code );
		} else {
			$result = ( new Melipayamak_Provider() )->send_pattern( (string) $settings['username'], (string) $settings['password'], $mobile, absint( $settings['body_id'] ), array( $code ) );
		}
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'loginplus_send_failed', __( 'ارسال کد تأیید انجام نشد. کمی بعد دوباره تلاش کنید.', 'loginplus-mobile-auth' ), array( 'status' => 502 ) );
		}
		$bale = Settings::get( 'bale' );
		if ( ! empty( $bale['enabled'] ) ) {
			( new Bale_Provider() )->send( $bale, $mobile, $code );
		}
		return true;
	}
}
