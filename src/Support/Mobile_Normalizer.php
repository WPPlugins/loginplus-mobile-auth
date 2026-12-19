<?php
/**
 * Iranian mobile number normalization.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Support;

defined( 'ABSPATH' ) || exit;

final class Mobile_Normalizer {
	public static function digits( string $value ): string {
		return strtr(
			$value,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}

	public static function normalize( string $value ): string {
		$number = preg_replace( '/\D+/', '', self::digits( $value ) );
		if ( 12 === strlen( $number ) && str_starts_with( $number, '98' ) ) {
			$number = '0' . substr( $number, 2 );
		}
		return $number;
	}

	public static function is_valid( string $value ): bool {
		return 1 === preg_match( '/^09\d{9}$/', self::normalize( $value ) );
	}
}
