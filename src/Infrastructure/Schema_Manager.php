<?php
/**
 * Database schema management.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Infrastructure;

defined( 'ABSPATH' ) || exit;

final class Schema_Manager {
	public const VERSION = 5;

	public static function migrate(): void {
		if ( absint( get_option( 'loginplus_schema_version', 0 ) ) >= self::VERSION ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$identities = $wpdb->prefix . 'loginplus_identities';
		$challenges = $wpdb->prefix . 'loginplus_challenges';
		$limits = $wpdb->prefix . 'loginplus_rate_limits';

		dbDelta( "CREATE TABLE {$identities} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			identity_type varchar(32) NOT NULL,
			identity_value varchar(191) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'verified',
			verified_at datetime NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY identity_unique (identity_type,identity_value),
			UNIQUE KEY user_identity_unique (user_id,identity_type),
			KEY user_id (user_id)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$challenges} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			token_hash char(64) NOT NULL,
			active_key char(64) NULL,
			code_hash char(64) NOT NULL,
			purpose varchar(32) NOT NULL,
			target varchar(191) NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			redirect_to text NULL,
			code_length tinyint(3) unsigned NOT NULL,
			attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
			max_attempts tinyint(3) unsigned NOT NULL DEFAULT 5,
			status varchar(20) NOT NULL DEFAULT 'pending',
			expires_at datetime NOT NULL,
			consumed_at datetime NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token_hash (token_hash),
			UNIQUE KEY active_key (active_key),
			KEY target_status (target,status),
			KEY expires_at (expires_at)
		) {$charset};" );

		dbDelta( "CREATE TABLE {$limits} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			action_name varchar(64) NOT NULL,
			subject_hash char(64) NOT NULL,
			window_started_at datetime NOT NULL,
			window_ends_at datetime NOT NULL,
			request_count int(10) unsigned NOT NULL DEFAULT 1,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY limit_unique (action_name,subject_hash,window_started_at),
			KEY expires_at (window_ends_at)
		) {$charset};" );

		$created = true;
		foreach ( array( $identities, $challenges, $limits ) as $table ) {
			$created = $created && $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema migration must verify physical table creation.
		}
		if ( $created ) {
			update_option( 'loginplus_schema_version', self::VERSION, false );
		}
	}
}
