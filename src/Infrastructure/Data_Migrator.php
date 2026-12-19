<?php
/**
 * Database schema upgrades.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Infrastructure;

defined( 'ABSPATH' ) || exit;

final class Data_Migrator {
	public static function migrate(): void {
		Schema_Manager::migrate();
	}
}
