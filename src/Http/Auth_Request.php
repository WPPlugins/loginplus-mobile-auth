<?php
/**
 * Shared public authentication request schema.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Support\Mobile_Normalizer;

defined( 'ABSPATH' ) || exit;

final class Auth_Request {
	public static function mobile_arg(): array {
		return array(
			'required' => true, 'type' => 'string',
			'sanitize_callback' => array( self::class, 'sanitize_mobile' ),
			'validate_callback' => static fn( $value ): bool => Mobile_Normalizer::is_valid( (string) $value ),
		);
	}

	public static function sanitize_mobile( mixed $value ): string {
		return Mobile_Normalizer::normalize( sanitize_text_field( (string) $value ) );
	}
}
