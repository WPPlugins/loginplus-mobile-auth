<?php
/**
 * Database-backed fixed-window rate limiter.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Security;

use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Rate_Limiter {
	public function check( string $action, string $subject, int $limit, int $window_seconds ): bool|WP_Error {
		$count = $this->count( $action, $subject, $window_seconds );
		if ( $count >= $limit ) {
			$now   = time();
			$start = $now - ( $now % $window_seconds );
			return new WP_Error( 'loginplus_rate_limited', __( 'Too many requests. Please try again later.', 'loginplus-mobile-auth' ), array( 'status' => 429, 'retry_after' => max( 1, ( $start + $window_seconds ) - $now ) ) );
		}
		return true;
	}

	public function hit( string $action, string $subject, int $limit, int $window_seconds ): bool|WP_Error {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'loginplus_rate_limits' );
		$now = time();
		$start = $now - ( $now % $window_seconds );
		$start_sql = gmdate( 'Y-m-d H:i:s', $start );
		$end_sql = gmdate( 'Y-m-d H:i:s', $start + $window_seconds );
		$hash = hash_hmac( 'sha256', $subject, wp_salt( 'nonce' ) );
		$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . $table . ' (action_name, subject_hash, window_started_at, window_ends_at, request_count, updated_at) VALUES (%s, %s, %s, %s, 1, %s) ON DUPLICATE KEY UPDATE request_count = request_count + 1, updated_at = VALUES(updated_at)', $action, $hash, $start_sql, $end_sql, current_time( 'mysql', true ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Atomic counter increment in a plugin-owned table.
		$count = absint( $wpdb->get_var( $wpdb->prepare( 'SELECT request_count FROM ' . $table . ' WHERE action_name = %s AND subject_hash = %s AND window_started_at = %s', $action, $hash, $start_sql ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Live rate-limit state must not be cached.
		if ( $count > $limit ) {
			return new WP_Error( 'loginplus_rate_limited', __( 'Too many requests. Please try again later.', 'loginplus-mobile-auth' ), array( 'status' => 429, 'retry_after' => max( 1, ( $start + $window_seconds ) - $now ) ) );
		}
		return true;
	}

	public function clear( string $action, string $subject ): void {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'loginplus_rate_limits' );
		$hash  = hash_hmac( 'sha256', $subject, wp_salt( 'nonce' ) );
		$wpdb->delete( $table, array( 'action_name' => $action, 'subject_hash' => $hash ), array( '%s', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Clears plugin-owned security counters.
	}

	private function count( string $action, string $subject, int $window_seconds ): int {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'loginplus_rate_limits' );
		$now   = time();
		$start = gmdate( 'Y-m-d H:i:s', $now - ( $now % $window_seconds ) );
		$hash  = hash_hmac( 'sha256', $subject, wp_salt( 'nonce' ) );
		return absint( $wpdb->get_var( $wpdb->prepare( 'SELECT request_count FROM ' . $table . ' WHERE action_name = %s AND subject_hash = %s AND window_started_at = %s', $action, $hash, $start ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Live rate-limit state must not be cached.
	}
}
