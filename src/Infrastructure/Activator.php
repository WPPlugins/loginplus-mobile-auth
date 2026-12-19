<?php
/**
 * Plugin activation tasks.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Infrastructure;

defined( 'ABSPATH' ) || exit;

final class Activator {
	public static function activate(): void {
		if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
			deactivate_plugins( plugin_basename( LOGINPLUS_FILE ) );
			wp_die( esc_html__( 'LoginPlus requires PHP 8.0 or newer.', 'loginplus-mobile-auth' ) );
		}

		add_option( 'loginplus_version', LOGINPLUS_VERSION, '', false );
		Schema_Manager::migrate();
		$general = array( 'account_page_id' => 0, 'account_page_initialized' => true );
		add_option( 'loginplus_settings_general', $general, '', false );
		add_option( 'loginplus_settings_design', array(), '', false );
		add_option( 'loginplus_settings_fields', array(), '', false );
		add_option( 'loginplus_settings_provider', array(), '', false );
		add_option( 'loginplus_settings_bale', array(), '', false );
		add_option( 'loginplus_settings_redirects', array( 'cart_to_checkout' => false, 'require_checkout_login' => false, 'after_auth_url' => '' ), '', false );
		add_option( 'loginplus_settings_protected', array( 'rules' => array() ), '', false );
		add_option( 'loginplus_settings_security', array(), '', false );
	}
}
