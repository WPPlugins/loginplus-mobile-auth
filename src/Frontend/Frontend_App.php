<?php
/**
 * Standalone React authentication page.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Frontend;

use LoginPlus\MobileAuth\Application\Auth\Otp_Sender;
use LoginPlus\MobileAuth\Application\Settings;

defined( 'ABSPATH' ) || exit;

final class Frontend_App {
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'prevent_guest_cache' ), 0 );
		add_filter( 'template_include', array( $this, 'use_guest_template' ), 99 );
	}

	public function prevent_guest_cache(): void {
		if ( $this->is_guest_auth_target() ) {
			$this->set_no_cache();
		}
	}

	public function use_guest_template( string $template ): string {
		if ( ! $this->is_guest_auth_target() ) {
			return $template;
		}

		$this->set_no_cache();
		$this->prepare_assets();

		return LOGINPLUS_PATH . 'templates/guest-auth.php';
	}

	private function set_no_cache(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin interoperability constant.
		}
		if ( ! defined( 'DONOTCACHEDB' ) ) {
			define( 'DONOTCACHEDB', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin interoperability constant.
		}
		if ( ! defined( 'DONOTCACHEOBJECT' ) ) {
			define( 'DONOTCACHEOBJECT', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin interoperability constant.
		}
		nocache_headers();
	}

	private function is_guest_auth_target(): bool {
		$page_id = absint( Settings::get( 'general' )['account_page_id'] ?? 0 );
		if ( is_user_logged_in() ) {
			return false;
		}
		if ( $page_id > 0 && is_page( $page_id ) ) {
			return $this->authentication_ready();
		}
		if ( $this->is_protected_content() ) {
			return true;
		}
		$redirects = Settings::get( 'redirects' );
		$is_received = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );
		return ! empty( $redirects['require_checkout_login'] ) && $this->authentication_ready() && function_exists( 'is_checkout' ) && is_checkout() && ! $is_received;
	}

	private function authentication_ready(): bool {
		$mode = (string) ( Settings::get( 'fields' )['login_mode'] ?? 'otp' );
		if ( 'password' === $mode ) {
			return true;
		}

		return ! is_wp_error( ( new Otp_Sender() )->configuration() );
	}

	private function is_protected_content(): bool {
		if ( ! is_singular() ) {
			return false;
		}
		$current_id = get_queried_object_id();
		foreach ( Settings::get( 'protected' )['rules'] ?? array() as $rule ) {
			if ( $current_id === absint( $rule['post_id'] ?? 0 ) ) {
				return true;
			}
		}
		return false;
	}

	private function prepare_assets(): void {
		$style_path = LOGINPLUS_PATH . 'build/frontend/index.css';
		$asset_path = LOGINPLUS_PATH . 'build/frontend/index.asset.php';
		$asset      = is_readable( $asset_path ) ? require $asset_path : array( 'dependencies' => array( 'wp-element' ), 'version' => LOGINPLUS_VERSION );
		$design     = Settings::get( 'design' );
		$general    = Settings::get( 'general' );
		$security   = Settings::get( 'security' );
		$active_theme = in_array( (int) ( $design['active_theme'] ?? 1 ), array( 1, 2, 3 ), true ) ? (int) $design['active_theme'] : 1;
		$theme      = $design[ 'theme_' . $active_theme ];
		$terms_url  = ! empty( $general['terms_page_id'] ) ? get_permalink( $general['terms_page_id'] ) : '';
		$current_url = function_exists( 'is_checkout' ) && is_checkout() && function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '';
		if ( '' === $current_url && $this->is_protected_content() ) {
			$current_url = get_permalink( get_queried_object_id() ) ?: '';
		}
		$logo_url   = $theme['logo_url'] ?: LOGINPLUS_URL . 'assets/images/icon.png';
		$logo_alt   = $theme['logo_url'] ? $theme['logo_alt'] : get_bloginfo( 'name' );
		$background_url = 2 === $active_theme && ! empty( $theme['background_url'] ) ? $theme['background_url'] : LOGINPLUS_URL . 'assets/images/login-split-bg.jpg';

		wp_enqueue_style( 'loginplus-frontend', LOGINPLUS_URL . 'build/frontend/index.css', array(), (string) filemtime( $style_path ) );
		wp_enqueue_script( 'loginplus-frontend', LOGINPLUS_URL . 'build/frontend/index.js', $asset['dependencies'], $asset['version'], true );
		wp_add_inline_script(
			'loginplus-frontend',
			'window.loginPlusFrontend = ' . wp_json_encode(
				array(
					'theme'    => $active_theme,
					'logoUrl'  => $logo_url,
					'logoAlt'  => $logo_alt,
					'backgroundUrl' => $background_url,
					'backgroundAlt' => 2 === $active_theme ? ( $theme['background_alt'] ?: '' ) : '',
					'homeUrl'  => esc_url_raw( home_url( '/' ) ),
					'texts'    => $theme['texts'],
					'termsUrl' => $terms_url ?: '',
					'challengeUrl' => esc_url_raw( rest_url( 'loginplus/v1/challenge' ) ),
					'verifyUrl'    => esc_url_raw( rest_url( 'loginplus/v1/verify' ) ),
					'identifyUrl'  => esc_url_raw( rest_url( 'loginplus/v1/identify' ) ),
					'passwordUrl'  => esc_url_raw( rest_url( 'loginplus/v1/password-login' ) ),
					'registerUrl'  => esc_url_raw( rest_url( 'loginplus/v1/register' ) ),
					'locationEnabled' => ! empty( $security['location_enabled'] ),
					'locationStatusUrl' => esc_url_raw( rest_url( 'loginplus/v1/location-status' ) ),
					'redirectTo'   => esc_url_raw( $current_url ),
				)
			) . ';',
			'before'
		);

		$logo_style  = ':root{--lp-logo-width:' . max( 32, min( 320, absint( $theme['logo_width'] ?? 100 ) ) ) . 'px;--lp-radius:' . max( 0, min( 40, absint( $design['border_radius'] ?? 10 ) ) ) . 'px}';
		$split_style = 2 === $active_theme ? ':root{--lp-split-image:url("' . esc_url_raw( $background_url ) . '")}' : '';
		wp_add_inline_style( 'loginplus-frontend', $this->font_style( $theme['font'] ) . $this->color_variables( $theme['colors'], $active_theme ) . $logo_style . $split_style );
	}

	private function font_style( string $font ): string {
		$fonts = array(
			'vazirmatn' => array(
				'family' => 'LoginPlus Vazirmatn',
				'faces'  => array( array( 'assets/fonts/vazirmatn/Vazirmatn.woff2', '100 900' ) ),
			),
			'estedad' => array(
				'family' => 'LoginPlus Estedad',
				'faces'  => array(
					array( 'assets/fonts/estedad/Estedad-Thin.woff2', '100' ),
					array( 'assets/fonts/estedad/Estedad-ExtraLight.woff2', '200' ),
					array( 'assets/fonts/estedad/Estedad-Light.woff2', '300' ),
					array( 'assets/fonts/estedad/Estedad-Regular.woff2', '400' ),
					array( 'assets/fonts/estedad/Estedad-Medium.woff2', '500' ),
					array( 'assets/fonts/estedad/Estedad-SemiBold.woff2', '600' ),
					array( 'assets/fonts/estedad/Estedad-Bold.woff2', '700' ),
					array( 'assets/fonts/estedad/Estedad-ExtraBold.woff2', '800' ),
					array( 'assets/fonts/estedad/Estedad-Black.woff2', '900' ),
				),
			),
			'shabnam' => array(
				'family' => 'LoginPlus Shabnam',
				'faces'  => array(
					array( 'assets/fonts/shabnam/Shabnam-Thin.woff2', '100' ),
					array( 'assets/fonts/shabnam/Shabnam-Light.woff2', '300' ),
					array( 'assets/fonts/shabnam/Shabnam-Regular.woff2', '400' ),
					array( 'assets/fonts/shabnam/Shabnam-Medium.woff2', '500' ),
					array( 'assets/fonts/shabnam/Shabnam-Bold.woff2', '700' ),
				),
			),
			'tanha' => array(
				'family' => 'LoginPlus Tanha',
				'faces'  => array( array( 'assets/fonts/tanha/Tanha.woff2', '400' ) ),
			),
		);
		$selected = $fonts[ $font ] ?? $fonts['vazirmatn'];
		$css      = '';

		foreach ( $selected['faces'] as $face ) {
			$css .= '@font-face{font-family:"' . $selected['family'] . '";src:url("' . esc_url( LOGINPLUS_URL . $face[0] ) . '") format("woff2");font-style:normal;font-weight:' . $face[1] . ';font-display:swap}';
		}

		return $css . ':root{--lp-font:"' . $selected['family'] . '"}';
	}

	private function color_variables( array $colors, int $active_theme = 1 ): string {
		$map = array(
			'page_background'  => '--lp-page-bg',
			'card_background'  => '--lp-card-bg',
			'primary'          => '--lp-primary',
			'primary_hover'    => '--lp-primary-hover',
			'primary_disabled' => '--lp-primary-disabled',
			'button_text'      => '--lp-button-text',
			'text'             => '--lp-text',
			'muted_text'       => '--lp-muted',
			'placeholder'      => '--lp-placeholder',
			'border'           => '--lp-border',
			'field_background' => '--lp-field-bg',
			'back_text'         => '--lp-back-text',
			'panel_start'       => '--lp-panel-start',
			'panel_end'         => '--lp-panel-end',
			'panel_text'        => '--lp-panel-text',
			'panel_muted'       => '--lp-panel-muted',
			'panel_accent'      => '--lp-panel-accent',
		);
		$css = ':root{';

		foreach ( $map as $key => $variable ) {
			if ( isset( $colors[ $key ] ) && sanitize_hex_color( $colors[ $key ] ) ) {
				$css .= $variable . ':' . $colors[ $key ] . ';';
			}
		}
		if ( 2 === $active_theme && isset( $colors['page_background'] ) && sanitize_hex_color( $colors['page_background'] ) ) {
			$css .= '--lp-visual-bg:' . $colors['page_background'] . ';';
		}

		return $css . '}';
	}
}
