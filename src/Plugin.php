<?php
/**
 * Main plugin orchestrator.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth;

use LoginPlus\MobileAuth\Admin\Admin_App;
use LoginPlus\MobileAuth\Admin\User_Profile;
use LoginPlus\MobileAuth\Frontend\Frontend_App;
use LoginPlus\MobileAuth\Http\Settings_Controller;
use LoginPlus\MobileAuth\Http\Auth_Response_Headers;
use LoginPlus\MobileAuth\Http\Identity_Controller;
use LoginPlus\MobileAuth\Http\Otp_Controller;
use LoginPlus\MobileAuth\Http\Password_Controller;
use LoginPlus\MobileAuth\Http\Registration_Controller;
use LoginPlus\MobileAuth\Http\Location_Controller;
use LoginPlus\MobileAuth\Integrations\WooCommerce\WooCommerce_Integration;
use LoginPlus\MobileAuth\Security\Hidden_Login;
use LoginPlus\MobileAuth\Infrastructure\Data_Migrator;
use LoginPlus\MobileAuth\Infrastructure\Maintenance;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Identity_Repository;
use LoginPlus\MobileAuth\Application\Welcome_Sms;

defined( 'ABSPATH' ) || exit;

final class Plugin {
	private static ?self $instance = null;
	private bool $booted = false;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;
		Data_Migrator::migrate();
		Maintenance::maybe_cleanup();
		add_action(
			'deleted_user',
			static function ( int $user_id ): void {
				( new Identity_Repository() )->delete_for_user( $user_id );
			}
		);

		( new Admin_App() )->register();
		( new User_Profile() )->register();
		( new Frontend_App() )->register();
		( new Settings_Controller() )->register();
		( new Auth_Response_Headers() )->register();
		( new Identity_Controller() )->register();
		( new Otp_Controller() )->register();
		( new Password_Controller() )->register();
		( new Registration_Controller() )->register();
		( new Location_Controller() )->register();
		( new WooCommerce_Integration() )->register();
		( new Hidden_Login() )->register();
		( new Welcome_Sms() )->register();
	}

	private function __construct() {}
}
