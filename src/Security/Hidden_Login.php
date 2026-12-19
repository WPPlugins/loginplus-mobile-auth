<?php
/**
 * Hide the default WordPress login endpoint without changing core files.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Security;

use LoginPlus\MobileAuth\Application\Settings;

defined( 'ABSPATH' ) || exit;

final class Hidden_Login {
	private bool $blocked_login = false;
	private bool $custom_login  = false;

	public function register(): void {
		add_action( 'plugins_loaded', array( $this, 'inspect_request' ), 9999 );
		add_action( 'wp_loaded', array( $this, 'dispatch' ), 1 );
		add_filter( 'template_include', array( $this, 'not_found_template' ), PHP_INT_MAX );
		add_filter( 'site_url', array( $this, 'filter_site_url' ), 10, 4 );
		add_filter( 'network_site_url', array( $this, 'filter_network_site_url' ), 10, 3 );
	}

	public function inspect_request(): void {
		if ( ! $this->enabled() || $this->conflicting_plugin_active() ) {
			return;
		}
		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );

		global $pagenow;
		$request_uri = rawurldecode( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ) );
		$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		$custom_path = (string) wp_parse_url( home_url( '/' . $this->slug() . '/' ), PHP_URL_PATH );
		$is_custom   = untrailingslashit( $path ) === untrailingslashit( $custom_path );
		if ( ! get_option( 'permalink_structure' ) && isset( $_GET[ $this->slug() ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public routing flag only.
			$is_custom = true;
		}

		if ( 'wp-login.php' === basename( $path ) ) {
			$this->blocked_login         = true;
			$_SERVER['REQUEST_URI']      = '/' . str_repeat( '-/', 10 );
			$pagenow                     = 'index.php';
			return;
		}

		if ( $is_custom ) {
			$this->custom_login          = true;
			$_SERVER['SCRIPT_NAME']      = $this->slug();
			$pagenow                     = 'wp-login.php';
		}
	}

	public function dispatch(): void {
		if ( ! $this->enabled() || $this->conflicting_plugin_active() ) {
			return;
		}

		global $pagenow;
		if ( $this->blocked_login ) {
			$this->prepare_not_found();
			return;
		}

		if ( $this->custom_login ) {
			global $error, $interim_login, $action, $user_login;
			$error         = $error ?? '';
			$interim_login = $interim_login ?? false;
			$action        = $action ?? 'login';
			$user_login    = $user_login ?? '';
			require_once ABSPATH . 'wp-login.php';
			exit;
		}

		if ( is_admin() && ! is_user_logged_in() && ! wp_doing_ajax() && ! wp_doing_cron() && ! defined( 'WP_CLI' ) && 'admin-post.php' !== $pagenow ) {
			wp_safe_redirect( home_url( '/loginplus-not-found/' ) );
			exit;
		}
	}

	public function not_found_template( string $template ): string {
		if ( ! $this->blocked_login ) {
			return $template;
		}

		$theme_404 = get_404_template();
		return $theme_404 && is_readable( $theme_404 ) ? $theme_404 : LOGINPLUS_PATH . 'templates/not-found.php';
	}

	public function filter_site_url( string $url, string $path, ?string $scheme, ?int $blog_id ): string {
		unset( $path, $blog_id );
		return $this->filter_login_url( $url, $scheme );
	}

	public function filter_network_site_url( string $url, string $path, ?string $scheme ): string {
		unset( $path );
		return $this->filter_login_url( $url, $scheme );
	}

	private function filter_login_url( string $url, ?string $scheme = null ): string {
		if ( ! $this->enabled() || $this->conflicting_plugin_active() || false === strpos( $url, 'wp-login.php' ) ) {
			return $url;
		}
		$parts = explode( '?', $url, 2 );
		$new   = $this->login_url( $scheme );
		return isset( $parts[1] ) && '' !== $parts[1] ? $new . '?' . $parts[1] : $new;
	}

	private function login_url( ?string $scheme = null ): string {
		$base = home_url( '/', $scheme );
		if ( get_option( 'permalink_structure' ) ) {
			return user_trailingslashit( $base . $this->slug() );
		}
		return add_query_arg( $this->slug(), '', $base );
	}

	private function prepare_not_found(): void {
		global $wp_query;
		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->set_404();
		}
		status_header( 404 );
		nocache_headers();
	}

	private function enabled(): bool {
		return ! ( defined( 'LOGINPLUS_DISABLE_HIDDEN_LOGIN' ) && LOGINPLUS_DISABLE_HIDDEN_LOGIN ) && ! empty( Settings::get( 'security' )['hide_wp_login'] );
	}

	private function slug(): string {
		return (string) ( Settings::get( 'security' )['login_slug'] ?? 'loginplus-login' );
	}

	private function conflicting_plugin_active(): bool {
		return class_exists( '\\WPS\\WPS_Hide_Login\\Plugin', false );
	}
}
