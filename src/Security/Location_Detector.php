<?php
/**
 * Visitor country detector for IPv4 and IPv6 addresses.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Security;

defined( 'ABSPATH' ) || exit;

final class Location_Detector {
	private const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	public function is_outside_iran(): bool {
		$country = $this->country();
		return '' !== $country && 'IR' !== $country;
	}

	private function country(): string {
		$ip = $this->ip_address();
		if ( '' === $ip || ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return '';
		}

		$key    = 'loginplus_geo_local_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 32 );
		$cached = get_transient( $key );
		if ( is_string( $cached ) ) {
			return '__unknown__' === $cached ? '' : $cached;
		}

		$country = $this->detect_country( $ip );
		set_transient( $key, '' === $country ? '__unknown__' : $country, '' === $country ? 10 * MINUTE_IN_SECONDS : self::CACHE_TTL );
		return $country;
	}

	private function detect_country( string $ip ): string {
		$cloudflare = strtoupper( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ?? '' ) ) );
		if ( preg_match( '/^[A-Z]{2}$/', $cloudflare ) && 'XX' !== $cloudflare ) {
			return $cloudflare;
		}

		try {
			if ( class_exists( '\\WC_Geolocation' ) ) {
				$maxmind = $this->maxmind_country( $ip );
				if ( '' !== $maxmind ) {
					return $maxmind;
				}
				$location = \WC_Geolocation::geolocate_ip( $ip, false, false );
				$country  = strtoupper( sanitize_text_field( $location['country'] ?? '' ) );
				if ( preg_match( '/^[A-Z]{2}$/', $country ) ) {
					return $country;
				}
			}
			return '';
		} catch ( \Throwable $error ) {
			return '';
		}
	}

	private function maxmind_country( string $ip ): string {
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}
		$woocommerce = WC();
		if ( ! $woocommerce || ! isset( $woocommerce->integrations ) || ! is_callable( array( $woocommerce->integrations, 'get_integration' ) ) ) {
			return '';
		}
		$integration = $woocommerce->integrations->get_integration( 'maxmind_geolocation' );
		if ( ! is_object( $integration ) || ! is_callable( array( $integration, 'get_database_service' ) ) ) {
			return '';
		}
		$service = $integration->get_database_service();
		if ( ! is_object( $service ) || ! is_callable( array( $service, 'get_iso_country_code_for_ip' ) ) ) {
			return '';
		}
		$country = strtoupper( sanitize_text_field( (string) $service->get_iso_country_code_for_ip( $ip ) ) );
		return preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '';
	}

	private function ip_address(): string {
		if ( class_exists( '\\WC_Geolocation' ) && is_callable( array( '\\WC_Geolocation', 'get_ip_address' ) ) ) {
			$ip = (string) \WC_Geolocation::get_ip_address();
			return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
		}
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}
}
