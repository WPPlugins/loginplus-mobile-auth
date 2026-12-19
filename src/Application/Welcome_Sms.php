<?php
/**
 * Sends the optional post-registration welcome message.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Application;

use LoginPlus\MobileAuth\Providers\Farazsms_Provider;
use LoginPlus\MobileAuth\Providers\Ippanel_Provider;
use LoginPlus\MobileAuth\Providers\Melipayamak_Provider;
use LoginPlus\MobileAuth\Providers\Smsir_Provider;

defined( 'ABSPATH' ) || exit;

final class Welcome_Sms {
	private const CRON_HOOK = 'loginplus_send_welcome_sms';

	public function register(): void {
		add_action( 'loginplus_user_registered', array( $this, 'queue' ) );
		add_action( self::CRON_HOOK, array( $this, 'send' ) );
	}

	public function queue( int $user_id ): void {
		if ( empty( Settings::get( 'welcome' )['enabled'] ) || wp_next_scheduled( self::CRON_HOOK, array( $user_id ) ) ) {
			return;
		}
		$scheduled = wp_schedule_single_event( time(), self::CRON_HOOK, array( $user_id ) );
		if ( $scheduled && ( ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON ) && function_exists( 'spawn_cron' ) ) {
			spawn_cron();
		}
	}

	public function send( int $user_id ): void {
		$settings = Settings::get( 'welcome' );
		$user     = get_user_by( 'id', $user_id );
		$mobile   = (string) get_user_meta( $user_id, 'loginplus_mobile', true );
		if ( empty( $settings['enabled'] ) || ! $user || ! preg_match( '/^09\d{9}$/', $mobile ) ) {
			return;
		}

		$providers = Settings::get( 'provider' );
		$active    = $providers['active_provider'] ?? 'melipayamak';
		if ( ! in_array( $active, array( 'melipayamak', 'farazsms', 'ippanel', 'smsir' ), true ) ) {
			return;
		}
		$pattern = $settings['patterns'][ $active ] ?? array();
		if ( empty( $pattern['pattern_id'] ) ) {
			return;
		}
		$value = $this->parameter_value( $user, $mobile, (string) ( $pattern['value_source'] ?? 'display_name' ) );
		$panel = $providers[ $active ];

		if ( 'melipayamak' === $active && ! empty( $panel['username'] ) && ! empty( $panel['password'] ) ) {
			( new Melipayamak_Provider() )->send_pattern( (string) $panel['username'], (string) $panel['password'], $mobile, absint( $pattern['pattern_id'] ), array( $value ) );
		} elseif ( 'farazsms' === $active && ! empty( $panel['api_key'] ) && ! empty( $pattern['parameter_name'] ) ) {
			( new Farazsms_Provider() )->send_pattern_params( (string) $panel['api_key'], (string) $pattern['pattern_id'], $mobile, array( (string) $pattern['parameter_name'] => $value ), (string) ( $panel['line_number'] ?? '90008361' ) );
		} elseif ( 'ippanel' === $active && ( ( 'credentials' === ( $panel['auth_method'] ?? '' ) && ! empty( $panel['username'] ) && ! empty( $panel['password'] ) ) || ( 'credentials' !== ( $panel['auth_method'] ?? '' ) && ! empty( $panel['api_key'] ) ) ) && ! empty( $panel['from_number'] ) && ! empty( $pattern['parameter_name'] ) ) {
			$panel['pattern_code']  = (string) $pattern['pattern_id'];
			$panel['variable_name'] = (string) $pattern['parameter_name'];
			( new Ippanel_Provider() )->send_pattern_with_credentials( $panel, $mobile, $value );
		} elseif ( 'smsir' === $active && ! empty( $panel['api_key'] ) && ! empty( $pattern['parameter_name'] ) ) {
			( new Smsir_Provider() )->send_template( (string) $panel['api_key'], absint( $pattern['pattern_id'] ), $mobile, array( (string) $pattern['parameter_name'] => $value ) );
		}
	}

	private function parameter_value( \WP_User $user, string $mobile, string $source ): string {
		$first_name = (string) get_user_meta( $user->ID, 'first_name', true );
		$last_name  = (string) get_user_meta( $user->ID, 'last_name', true );
		$values     = array(
			'display_name' => $user->display_name ?: $user->user_login,
			'first_name'   => $first_name ?: $user->display_name,
			'full_name'    => trim( $first_name . ' ' . $last_name ) ?: $user->display_name,
			'username'     => $user->user_login,
			'mobile'       => $mobile,
		);
		return sanitize_text_field( (string) ( $values[ $source ] ?? $values['display_name'] ) );
	}
}
