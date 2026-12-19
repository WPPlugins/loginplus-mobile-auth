<?php
/**
 * React administration application.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Admin;

defined( 'ABSPATH' ) || exit;

final class Admin_App {
	private const PAGE_SLUG = 'loginplus-mobile-auth';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'current_screen', array( $this, 'suppress_external_notices' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function suppress_external_notices( \WP_Screen $screen ): void {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $screen->id ) {
			return;
		}

		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}

	public function add_menu(): void {
		$icon_path = LOGINPLUS_PATH . 'assets/images/menu-icon.svg';
		$icon_url  = add_query_arg( 'ver', (string) filemtime( $icon_path ), LOGINPLUS_URL . 'assets/images/menu-icon.svg' );
		add_menu_page(
			__( 'لاگین پلاس', 'loginplus-mobile-auth' ),
			__( 'لاگین پلاس', 'loginplus-mobile-auth' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_root' ),
			$icon_url,
			58
		);
	}

	public function render_root(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="wrap"><div id="loginplus-admin-root"></div></div>';
	}

	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		$style_path = LOGINPLUS_PATH . 'build/admin/index.css';
		$asset_path = LOGINPLUS_PATH . 'build/admin/index.asset.php';
		$asset      = is_readable( $asset_path ) ? require $asset_path : array( 'dependencies' => array( 'wp-api-fetch', 'wp-element' ), 'version' => LOGINPLUS_VERSION );

		wp_enqueue_media();
		wp_enqueue_style( 'loginplus-admin', LOGINPLUS_URL . 'build/admin/index.css', array(), (string) filemtime( $style_path ) );
		wp_enqueue_script( 'loginplus-admin', LOGINPLUS_URL . 'build/admin/index.js', $asset['dependencies'], $asset['version'], true );
		$post_types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
			if ( 'attachment' !== $post_type->name ) {
				$post_types[] = array( 'value' => $post_type->name, 'label' => $post_type->labels->singular_name ?: $post_type->label );
			}
		}

		wp_add_inline_script(
			'loginplus-admin',
			'window.loginPlusAdmin = ' . wp_json_encode(
				array(
					'restPath'         => '/loginplus/v1/settings',
					'pagesPath'        => '/loginplus/v1/pages',
					'rolesPath'        => '/loginplus/v1/roles',
					'providerTestPath' => '/loginplus/v1/providers/melipayamak/test',
					'farazTestPath'    => '/loginplus/v1/providers/farazsms/test',
					'ippanelTestPath'  => '/loginplus/v1/providers/ippanel/test',
					'smsirTestPath'    => '/loginplus/v1/providers/smsir/test',
					'baleTestPath'     => '/loginplus/v1/providers/bale/test',
					'contentItemsPath' => '/loginplus/v1/content-items',
					'postTypes'        => $post_types,
					'adminLogo'        => LOGINPLUS_URL . 'assets/images/logo.svg',
					'defaultIcon'      => LOGINPLUS_URL . 'assets/images/icon.png',
					'splitBackground'  => LOGINPLUS_URL . 'assets/images/login-split-bg.jpg',
					'themePreviews'    => array(
						LOGINPLUS_URL . 'assets/images/theme-previews/theme1.jpg',
						LOGINPLUS_URL . 'assets/images/theme-previews/theme2.jpg',
						LOGINPLUS_URL . 'assets/images/theme-previews/theme3.jpg',
					),
					'homeUrl'          => trailingslashit( home_url( '/' ) ),
					'nonce'            => wp_create_nonce( 'wp_rest' ),
				)
			) . ';',
			'before'
		);
	}
}
