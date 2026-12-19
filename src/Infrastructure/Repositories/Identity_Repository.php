<?php
/**
 * Verified identity persistence.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Infrastructure\Repositories;

use WP_User;

defined( 'ABSPATH' ) || exit;

final class Identity_Repository {
	private function table(): string {
		global $wpdb;
		return esc_sql( $wpdb->prefix . 'loginplus_identities' );
	}

	public function find_verified_mobile( string $mobile ): ?WP_User {
		global $wpdb;
		$user_id = $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . $this->table() . ' WHERE identity_type = %s AND identity_value = %s AND status = %s LIMIT 1', 'mobile', $mobile, 'verified' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared lookup against a plugin-owned identity table.
		$user = $user_id ? get_user_by( 'id', absint( $user_id ) ) : false;
		return $user instanceof WP_User ? $user : null;
	}

	public function find_digits_mobile( string $mobile ): ?WP_User {
		global $wpdb;
		$values = array( $mobile, substr( $mobile, 1 ), '98' . substr( $mobile, 1 ), '+98' . substr( $mobile, 1 ) );
		$keys   = array( 'digits_phone', 'digits_phone_no', 'digt_phone' );
		$key_placeholders   = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		$value_placeholders = implode( ', ', array_fill( 0, count( $values ), '%s' ) );
		$sql = "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key IN ({$key_placeholders}) AND meta_value IN ({$value_placeholders}) LIMIT 2";
		$user_ids = $wpdb->get_col( $wpdb->prepare( $sql, array_merge( $keys, $values ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Compatibility lookup in WordPress user meta.
		if ( 1 !== count( $user_ids ) ) {
			return null;
		}
		$user = get_user_by( 'id', absint( $user_ids[0] ) );
		return $user instanceof WP_User ? $user : null;
	}

	public function find_legacy_mobile( string $mobile ): ?WP_User {
		$users = get_users(
			array(
				'number'      => 2,
				'count_total' => false,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Compatibility lookup is limited to two exact matches and is replaced after successful authentication.
					'relation' => 'AND',
					array( 'key' => 'loginplus_mobile', 'value' => $mobile, 'compare' => '=' ),
					array( 'key' => 'loginplus_mobile_verified', 'value' => '1', 'compare' => '=' ),
				),
			)
		);
		if ( 1 !== count( $users ) ) {
			return null;
		}
		$user = get_user_by( 'id', absint( $users[0] ) );
		return $user instanceof WP_User ? $user : null;
	}

	public function attach_mobile( int $user_id, string $mobile ): bool {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$result = $wpdb->query( $wpdb->prepare( 'INSERT INTO ' . $this->table() . ' (user_id, identity_type, identity_value, status, verified_at, created_at, updated_at) VALUES (%d, %s, %s, %s, %s, %s, %s)', $user_id, 'mobile', $mobile, 'verified', $now, $now, $now ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Unique database constraint makes identity attachment atomic.
		return 1 === $result;
	}

	public function mobile_owner_id( string $mobile ): int {
		global $wpdb;
		return absint( $wpdb->get_var( $wpdb->prepare( 'SELECT user_id FROM ' . $this->table() . ' WHERE identity_type = %s AND identity_value = %s LIMIT 1', 'mobile', $mobile ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared uniqueness lookup against a plugin-owned table.
	}

	public function verified_mobile_for_user( int $user_id ): string {
		global $wpdb;
		return (string) $wpdb->get_var( $wpdb->prepare( 'SELECT identity_value FROM ' . $this->table() . ' WHERE user_id = %d AND identity_type = %s AND status = %s LIMIT 1', $user_id, 'mobile', 'verified' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared lookup against a plugin-owned identity table.
	}

	public function remove_verified_mobile( int $user_id ): bool {
		global $wpdb;
		$result = $wpdb->delete( $this->table(), array( 'user_id' => $user_id, 'identity_type' => 'mobile' ), array( '%d', '%s' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Updates plugin-owned identity data.
		return false !== $result;
	}

	public function delete_for_user( int $user_id ): void {
		global $wpdb;
		$wpdb->delete( $this->table(), array( 'user_id' => $user_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Removes plugin-owned records after core deletes a user.
	}
}
