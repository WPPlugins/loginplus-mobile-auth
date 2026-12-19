<?php
/**
 * Plugin Name:       LoginPlus Mobile Auth - لاگین پلاس
 * Plugin URI:        https://fa.mrazari.com/loginplus/
 * Description:       ورود و عضویت هوشمند وردپرس با شماره موبایل.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            mrazari
 * Author URI:        https://profiles.wordpress.org/mrazari/
 * Text Domain:       loginplus-mobile-auth
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package LoginPlus\MobileAuth
 */

defined( 'ABSPATH' ) || exit;

define( 'LOGINPLUS_VERSION', '0.1.0' );
define( 'LOGINPLUS_FILE', __FILE__ );
define( 'LOGINPLUS_PATH', plugin_dir_path( __FILE__ ) );
define( 'LOGINPLUS_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'LoginPlus\\MobileAuth\\';

		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$file     = LOGINPLUS_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook( __FILE__, array( LoginPlus\MobileAuth\Infrastructure\Activator::class, 'activate' ) );

require_once LOGINPLUS_PATH . 'src/Plugin.php';

add_action(
	'plugins_loaded',
	static function (): void {
		LoginPlus\MobileAuth\Plugin::instance()->boot();
	}
);
