<?php
/**
 * WooCommerce redirect integration.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Integrations\WooCommerce;

use LoginPlus\MobileAuth\Application\Settings;

defined( 'ABSPATH' ) || exit;

final class WooCommerce_Integration {
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'cart_redirect' ) );
	}

	public function cart_redirect( string $url ): string {
		if ( ! empty( Settings::get( 'redirects' )['cart_to_checkout'] ) && function_exists( 'wc_get_checkout_url' ) ) {
			return wc_get_checkout_url();
		}
		return $url;
	}
}
