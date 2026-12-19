<?php
/**
 * OTP challenge workflow.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Challenge_Repository;
use LoginPlus\MobileAuth\Security\Authentication_Policy;
use LoginPlus\MobileAuth\Security\Rate_Limiter;
use LoginPlus\MobileAuth\Support\Mobile_Normalizer;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Otp_Service {
	public function create( string $mobile, string $redirect_to ): array|WP_Error {
		$allowed = ( new Authentication_Policy() )->require_otp();
		if ( is_wp_error( $allowed ) ) {
			return $allowed;
		}
		$identity = new Identity_Service();
		$user     = $identity->find( $mobile );
		$sender        = new Otp_Sender();
		$configuration = $sender->configuration();
		if ( is_wp_error( $configuration ) ) {
			return $configuration;
		}
		$limited = $this->limit( $mobile, $configuration['settings'] );
		if ( is_wp_error( $limited ) ) {
			return $limited;
		}
		$settings = $configuration['settings'];
		$length   = max( 4, min( 6, absint( $settings['otp_length'] ) ) );
		$ttl      = max( 60, min( 600, absint( $settings['otp_expiry'] ?? 60 ) ) );
		$code     = (string) random_int( 10 ** ( $length - 1 ), ( 10 ** $length ) - 1 );
		$challenge = bin2hex( random_bytes( 24 ) );
		$repository = new Challenge_Repository();
		$stored    = $repository->create(
			$challenge,
			array(
				'code_hash' => hash_hmac( 'sha256', $challenge . '|' . $code, wp_salt( 'auth' ) ), 'purpose' => 'login',
				'target' => $mobile, 'user_id' => $user?->ID ?? 0,
				'redirect_to' => ( new Redirect_Service() )->internal( $redirect_to ), 'code_length' => $length,
				'max_attempts' => max( 1, min( 10, absint( Settings::get( 'security' )['otp_attempts'] ?? 5 ) ) ), 'expires' => time() + $ttl,
			)
		);
		if ( ! $stored ) {
			return new WP_Error( 'loginplus_challenge_failed', __( 'درخواست تأیید ساخته نشد.', 'loginplus-mobile-auth' ), array( 'status' => 500 ) );
		}
		$sent = $sender->send( $configuration, $mobile, $code );
		if ( is_wp_error( $sent ) ) {
			$repository->cancel( $challenge );
			return $sent;
		}
		return array( 'challenge' => $challenge, 'length' => $length, 'expires_in' => $ttl );
	}

	public function verify( string $challenge, string $code ): array|WP_Error {
		$code       = preg_replace( '/\D+/', '', Mobile_Normalizer::digits( $code ) );
		$repository = new Challenge_Repository();
		$record     = $repository->get( $challenge );
		if ( ! $record || time() >= strtotime( (string) $record['expires_at'] . ' UTC' ) || ! preg_match( '/^\d{' . absint( $record['code_length'] ) . '}$/', $code ) ) {
			return new WP_Error( 'loginplus_invalid_otp', __( 'کد تأیید صحیح یا معتبر نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		$expected = hash_hmac( 'sha256', $challenge . '|' . $code, wp_salt( 'auth' ) );
		if ( ! hash_equals( (string) $record['code_hash'], $expected ) ) {
			$attempts = $repository->fail_attempt( absint( $record['id'] ), absint( $record['max_attempts'] ) );
			return $attempts >= absint( $record['max_attempts'] )
				? new WP_Error( 'loginplus_otp_locked', __( 'تعداد تلاش‌ها بیش از حد مجاز است.', 'loginplus-mobile-auth' ), array( 'status' => 429 ) )
				: new WP_Error( 'loginplus_invalid_otp', __( 'کد تأیید صحیح یا معتبر نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		if ( ! $repository->consume( absint( $record['id'] ) ) ) {
			return new WP_Error( 'loginplus_invalid_otp', __( 'این کد تأیید قبلاً استفاده شده است.', 'loginplus-mobile-auth' ), array( 'status' => 409 ) );
		}

		$identity = new Identity_Service();
		if ( ! empty( $record['user_id'] ) ) {
			$user = $identity->find( (string) $record['target'] );
			if ( $user && $user->ID === absint( $record['user_id'] ) ) {
				if ( ! $identity->promote_after_otp( $user, (string) $record['target'] ) ) {
					return new WP_Error( 'loginplus_identity_conflict', __( 'این شماره موبایل به حساب دیگری متصل است.', 'loginplus-mobile-auth' ), array( 'status' => 409 ) );
				}
				return array( 'user' => $user, 'redirect_to' => (string) $record['redirect_to'] );
			}
		}
		$token = bin2hex( random_bytes( 24 ) );
		if ( ! $repository->create_registration( $token, (string) $record['target'], (string) $record['redirect_to'], MINUTE_IN_SECONDS * 10 ) ) {
			return new WP_Error( 'loginplus_registration_failed', __( 'درخواست ثبت‌نام ساخته نشد.', 'loginplus-mobile-auth' ), array( 'status' => 500 ) );
		}
		return array( 'registration_token' => $token );
	}

	private function limit( string $mobile, array $settings ): bool|WP_Error {
		$limit    = max( 1, min( 20, absint( $settings['hourly_limit'] ?? 5 ) ) );
		$mode     = in_array( $settings['limit_by'] ?? '', array( 'mobile', 'ip', 'both' ), true ) ? $settings['limit_by'] : 'both';
		$ip       = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$subjects = array();
		if ( 'mobile' === $mode || 'both' === $mode ) {
			$subjects[] = 'mobile|' . $mobile;
		}
		if ( ( 'ip' === $mode || 'both' === $mode ) && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$subjects[] = 'ip|' . $ip;
		}
		$limiter  = new Rate_Limiter();
		$cooldown = $limiter->hit( 'otp_cooldown', 'mobile|' . $mobile, 1, MINUTE_IN_SECONDS );
		if ( is_wp_error( $cooldown ) ) {
			return $cooldown;
		}
		foreach ( $subjects as $subject ) {
			$result = $limiter->hit( 'otp_send', $subject, $limit, HOUR_IN_SECONDS );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		return true;
	}
}
