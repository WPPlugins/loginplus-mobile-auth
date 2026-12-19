<?php
/**
 * Lightweight periodic database maintenance.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Infrastructure;

defined( 'ABSPATH' ) || exit;

final class Maintenance {
	public static function maybe_cleanup(): void {
		if ( absint( get_option( 'loginplus_schema_version', 0 ) ) < Schema_Manager::VERSION ) {
			return;
		}
		$last_run = absint( get_option( 'loginplus_last_cleanup', 0 ) );
		if ( $last_run > time() - DAY_IN_SECONDS ) {
			return;
		}
		if ( ! add_option( 'loginplus_cleanup_lock', time(), '', false ) ) {
			$lock = absint( get_option( 'loginplus_cleanup_lock', 0 ) );
			if ( $lock > time() - MINUTE_IN_SECONDS * 10 ) {
				return;
			}
			update_option( 'loginplus_cleanup_lock', time(), false );
		}

		global $wpdb;
		$now = current_time( 'mysql', true );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . esc_sql( $wpdb->prefix . 'loginplus_challenges' ) . ' WHERE expires_at < %s', $now ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Scheduled cleanup of expired plugin-owned data.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . esc_sql( $wpdb->prefix . 'loginplus_rate_limits' ) . ' WHERE window_ends_at < %s', $now ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Scheduled cleanup of expired plugin-owned data.
		update_option( 'loginplus_last_cleanup', time(), false );
		delete_option( 'loginplus_cleanup_lock' );
	}
}
