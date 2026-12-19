<?php
/**
 * Atomic OTP challenge persistence.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Infrastructure\Repositories;

defined( 'ABSPATH' ) || exit;

final class Challenge_Repository {
	private function table(): string {
		global $wpdb;
		return esc_sql( $wpdb->prefix . 'loginplus_challenges' );
	}

	public function create( string $token, array $data ): bool {
		global $wpdb;
		$this->expire_target( (string) $data['target'], (string) $data['purpose'] );
		return false !== $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic custom-table persistence has no WordPress API equivalent.
			$this->table(),
			array(
				'token_hash' => hash( 'sha256', $token ), 'active_key' => hash( 'sha256', $data['purpose'] . '|' . $data['target'] ), 'code_hash' => $data['code_hash'], 'purpose' => $data['purpose'],
				'target' => $data['target'], 'user_id' => absint( $data['user_id'] ), 'redirect_to' => $data['redirect_to'],
				'code_length' => absint( $data['code_length'] ), 'max_attempts' => absint( $data['max_attempts'] ),
				'expires_at' => gmdate( 'Y-m-d H:i:s', absint( $data['expires'] ) ), 'created_at' => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s' )
		);
	}

	public function get( string $token ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE token_hash = %s AND purpose = %s AND status = %s LIMIT 1', hash( 'sha256', $token ), 'login', 'pending' ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared query against a plugin-owned table; live challenge state must not be cached.
		return is_array( $row ) ? $row : null;
	}

	public function create_registration( string $token, string $mobile, string $redirect_to, int $ttl ): bool {
		global $wpdb;
		$this->invalidate_target( $mobile, 'register' );
		$now = current_time( 'mysql', true );
		return false !== $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic custom-table persistence has no WordPress API equivalent.
			$this->table(),
			array(
				'token_hash' => hash( 'sha256', $token ), 'active_key' => hash( 'sha256', 'register|' . $mobile ), 'code_hash' => '', 'purpose' => 'register', 'target' => $mobile,
				'user_id' => 0, 'redirect_to' => $redirect_to, 'code_length' => 0, 'max_attempts' => 1,
				'expires_at' => gmdate( 'Y-m-d H:i:s', time() + $ttl ), 'created_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s' )
		);
	}

	public function get_registration( string $token ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE token_hash = %s AND purpose = %s AND status = %s AND expires_at > %s LIMIT 1', hash( 'sha256', $token ), 'register', 'pending', current_time( 'mysql', true ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared query against a plugin-owned table; live token state must not be cached.
		return is_array( $row ) ? $row : null;
	}

	public function fail_attempt( int $id, int $max_attempts ): int {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET attempts = attempts + 1, active_key = IF(attempts + 1 >= %d, NULL, active_key), status = IF(attempts + 1 >= %d, 'locked', status) WHERE id = %d AND status = 'pending'", $max_attempts, $max_attempts, $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Atomic update against a plugin-owned table.
		return absint( $wpdb->get_var( $wpdb->prepare( 'SELECT attempts FROM ' . $this->table() . ' WHERE id = %d', $id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Live security counter must not be cached.
	}

	public function consume( int $id ): bool {
		global $wpdb;
		return 1 === $wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = NULL, status = 'consumed', consumed_at = %s WHERE id = %d AND status = 'pending' AND expires_at > %s", current_time( 'mysql', true ), $id, current_time( 'mysql', true ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Conditional update guarantees one-time consumption.
	}

	public function cancel( string $token ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = NULL, status = 'cancelled' WHERE token_hash = %s AND status = 'pending'", hash( 'sha256', $token ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared state update against a plugin-owned table.
	}

	private function invalidate_target( string $target, string $purpose ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = NULL, status = 'replaced' WHERE target = %s AND purpose = %s AND status = 'pending'", $target, $purpose ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared state update against a plugin-owned table.
	}

	private function expire_target( string $target, string $purpose ): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . $this->table() . " SET active_key = NULL, status = 'expired' WHERE target = %s AND purpose = %s AND status = 'pending' AND expires_at <= %s", $target, $purpose, current_time( 'mysql', true ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Prepared state update against a plugin-owned table.
	}
}
