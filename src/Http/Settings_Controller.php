<?php
/**
 * Section-based settings REST controller.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Http;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Providers\Bale_Provider;
use LoginPlus\MobileAuth\Providers\Farazsms_Provider;
use LoginPlus\MobileAuth\Providers\Ippanel_Provider;
use LoginPlus\MobileAuth\Providers\Melipayamak_Provider;
use LoginPlus\MobileAuth\Providers\Smsir_Provider;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Settings_Controller {
	private const NAMESPACE = 'loginplus/v1';
	private const SECTIONS  = array( 'general', 'design', 'fields', 'provider', 'bale', 'welcome', 'redirects', 'protected', 'security' );

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/pages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'read_pages' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/roles',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'read_roles' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/content-items',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'read_content_items' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'post_type' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'search'    => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'include'   => array( 'type' => 'integer', 'sanitize_callback' => 'absint' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers/melipayamak/test',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_melipayamak' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'username' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'password' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'body_id'  => array( 'required' => true, 'type' => 'integer', 'sanitize_callback' => 'absint' ),
					'mobile'   => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => array( $this, 'sanitize_mobile' ),
						'validate_callback' => static fn( $value ): bool => 1 === preg_match( '/^09\d{9}$/', preg_replace( '/\D+/', '', self::normalize_digits( (string) $value ) ) ),
					),
					'otp_length' => array(
						'type'              => 'integer',
						'default'           => 4,
						'sanitize_callback' => 'absint',
						'validate_callback' => static fn( $value ): bool => in_array( (int) $value, array( 4, 5, 6 ), true ),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers/farazsms/test',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_farazsms' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'api_key'       => array( 'type' => 'string' ),
					'pattern_code'  => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'variable_name' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'line_number'   => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'mobile'        => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_mobile' ), 'validate_callback' => static fn( $value ): bool => 1 === preg_match( '/^09\d{9}$/', preg_replace( '/\D+/', '', self::normalize_digits( (string) $value ) ) ) ),
					'otp_length'    => array( 'type' => 'integer', 'default' => 4, 'sanitize_callback' => 'absint', 'validate_callback' => static fn( $value ): bool => in_array( (int) $value, array( 4, 5, 6 ), true ) ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers/ippanel/test',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_ippanel' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'auth_method'  => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'api_key'       => array( 'type' => 'string' ),
					'username'      => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'password'      => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'pattern_code'  => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'variable_name' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'from_number'   => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'mobile'        => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_mobile' ), 'validate_callback' => static fn( $value ): bool => 1 === preg_match( '/^09\d{9}$/', preg_replace( '/\D+/', '', self::normalize_digits( (string) $value ) ) ) ),
					'otp_length'    => array( 'type' => 'integer', 'default' => 4, 'sanitize_callback' => 'absint', 'validate_callback' => static fn( $value ): bool => in_array( (int) $value, array( 4, 5, 6 ), true ) ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers/smsir/test',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_smsir' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'api_key'        => array( 'type' => 'string' ),
					'template_id'    => array( 'required' => true, 'type' => 'integer', 'sanitize_callback' => 'absint' ),
					'parameter_name' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'mobile'         => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_mobile' ), 'validate_callback' => static fn( $value ): bool => 1 === preg_match( '/^09\d{9}$/', preg_replace( '/\D+/', '', self::normalize_digits( (string) $value ) ) ) ),
					'otp_length'     => array( 'type' => 'integer', 'default' => 4, 'sanitize_callback' => 'absint', 'validate_callback' => static fn( $value ): bool => in_array( (int) $value, array( 4, 5, 6 ), true ) ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers/bale/test',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_bale' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'mobile' => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_mobile' ), 'validate_callback' => static fn( $value ): bool => 1 === preg_match( '/^09\d{9}$/', preg_replace( '/\D+/', '', self::normalize_digits( (string) $value ) ) ) ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings/(?P<section>[a-z-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'read_section' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => $this->route_args(),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_section' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array_merge(
						$this->route_args(),
						array(
							'values' => array(
								'required'          => true,
								'type'              => 'object',
								'validate_callback' => static fn( $value ): bool => is_array( $value ),
							),
						)
					),
				),
			)
		);
	}

	public function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	public function sanitize_mobile( mixed $value ): string {
		$value = self::normalize_digits( (string) $value );
		return (string) preg_replace( '/\D+/', '', $value );
	}

	private static function normalize_digits( string $value ): string {
		return strtr(
			$value,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}

	public function read_section( WP_REST_Request $request ): WP_REST_Response {
		$section = (string) $request['section'];
		$values  = Settings::get( $section );
		if ( 'welcome' === $section ) {
			$values['active_provider'] = $this->active_provider();
		}

		return new WP_REST_Response( $values );
	}

	public function test_melipayamak( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$stored   = Settings::get( 'provider' );
		$current  = $stored['melipayamak'];
		$username = (string) ( $request->get_param( 'username' ) ?: $current['username'] );
		$password = (string) ( $request->get_param( 'password' ) ?: $current['password'] );
		$body_id  = absint( $request->get_param( 'body_id' ) );
		$mobile   = (string) $request->get_param( 'mobile' );
		$length   = max( 4, min( 6, absint( $request->get_param( 'otp_length' ) ) ) );

		if ( '' === $username || '' === $password || 0 === $body_id ) {
			return new WP_Error( 'loginplus_incomplete_provider', __( 'اطلاعات اتصال ملی پیامک کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		$minimum = 10 ** ( $length - 1 );
		$code    = (string) random_int( $minimum, ( 10 ** $length ) - 1 );
		$result  = ( new Melipayamak_Provider() )->send_pattern( $username, $password, $mobile, $body_id, array( $code ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true, 'message' => __( 'پیامک آزمایشی با موفقیت ارسال شد.', 'loginplus-mobile-auth' ) ) );
	}

	public function test_farazsms( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$current       = Settings::get( 'provider' )['farazsms'];
		$api_key       = (string) ( $request->get_param( 'api_key' ) ?: $current['api_key'] );
		$pattern_code  = (string) $request->get_param( 'pattern_code' );
		$variable_name = sanitize_key( (string) ( $request->get_param( 'variable_name' ) ?: 'code' ) );
		$line_number   = sanitize_text_field( (string) ( $request->get_param( 'line_number' ) ?: '90008361' ) );
		$mobile        = (string) $request->get_param( 'mobile' );
		$length        = max( 4, min( 6, absint( $request->get_param( 'otp_length' ) ) ) );
		if ( '' === $api_key || '' === $pattern_code || '' === $variable_name ) {
			return new WP_Error( 'loginplus_incomplete_faraz', __( 'اطلاعات اتصال فراز اس‌ام‌اس کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		$code   = (string) random_int( 10 ** ( $length - 1 ), ( 10 ** $length ) - 1 );
		$result = ( new Farazsms_Provider() )->send_pattern( $api_key, $pattern_code, $mobile, $variable_name, $code, $line_number );
		if ( is_wp_error( $result ) ) { return $result; }
		return new WP_REST_Response( array( 'success' => true, 'message' => __( 'پیامک آزمایشی فراز با موفقیت ارسال شد.', 'loginplus-mobile-auth' ) ) );
	}

	public function test_ippanel( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$current       = Settings::get( 'provider' )['ippanel'];
		$auth_method   = 'credentials' === $request->get_param( 'auth_method' ) ? 'credentials' : 'api_key';
		$api_key       = sanitize_text_field( (string) ( $request->get_param( 'api_key' ) ?: $current['api_key'] ) );
		$username      = sanitize_text_field( (string) ( $request->get_param( 'username' ) ?: $current['username'] ) );
		$password      = sanitize_text_field( (string) ( $request->get_param( 'password' ) ?: $current['password'] ) );
		$pattern_code  = sanitize_text_field( (string) $request->get_param( 'pattern_code' ) );
		$variable_name = sanitize_key( (string) ( $request->get_param( 'variable_name' ) ?: 'code' ) );
		$from_number   = sanitize_text_field( (string) $request->get_param( 'from_number' ) );
		$mobile        = (string) $request->get_param( 'mobile' );
		$length        = max( 4, min( 6, absint( $request->get_param( 'otp_length' ) ) ) );
		$authenticated = 'credentials' === $auth_method ? '' !== $username && '' !== $password : '' !== $api_key;
		if ( ! $authenticated || '' === $pattern_code || '' === $variable_name || '' === $from_number ) {
			return new WP_Error( 'loginplus_incomplete_ippanel', __( 'اطلاعات اتصال آی‌پی‌پنل کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		$code   = (string) random_int( 10 ** ( $length - 1 ), ( 10 ** $length ) - 1 );
		$result = ( new Ippanel_Provider() )->send_pattern_with_credentials( array( 'auth_method' => $auth_method, 'api_key' => $api_key, 'username' => $username, 'password' => $password, 'pattern_code' => $pattern_code, 'variable_name' => $variable_name, 'from_number' => $from_number ), $mobile, $code );
		if ( is_wp_error( $result ) ) { return $result; }
		return new WP_REST_Response( array( 'success' => true, 'message' => __( 'پیامک آزمایشی آی‌پی‌پنل با موفقیت ارسال شد.', 'loginplus-mobile-auth' ) ) );
	}

	public function test_smsir( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$current        = Settings::get( 'provider' )['smsir'];
		$api_key        = sanitize_text_field( (string) ( $request->get_param( 'api_key' ) ?: $current['api_key'] ) );
		$template_id    = absint( $request->get_param( 'template_id' ) );
		$parameter_name = sanitize_text_field( (string) ( $request->get_param( 'parameter_name' ) ?: 'Code' ) );
		$mobile         = (string) $request->get_param( 'mobile' );
		$length         = max( 4, min( 6, absint( $request->get_param( 'otp_length' ) ) ) );
		if ( '' === $api_key || 0 === $template_id || '' === $parameter_name ) {
			return new WP_Error( 'loginplus_incomplete_smsir', __( 'اطلاعات اتصال SMS.ir کامل نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}
		$code   = (string) random_int( 10 ** ( $length - 1 ), ( 10 ** $length ) - 1 );
		$result = ( new Smsir_Provider() )->send_verify( $api_key, $template_id, $mobile, $parameter_name, $code );
		if ( is_wp_error( $result ) ) { return $result; }
		return new WP_REST_Response( array( 'success' => true, 'message' => __( 'پیامک آزمایشی SMS.ir با موفقیت ارسال شد.', 'loginplus-mobile-auth' ) ) );
	}

	public function test_bale( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$settings = Settings::get( 'bale' );
		$mobile   = (string) $request->get_param( 'mobile' );
		$code     = (string) random_int( 1000, 9999 );
		$result   = ( new Bale_Provider() )->send( $settings, $mobile, $code );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( array( 'success' => true, 'message' => __( 'کد آزمایشی با موفقیت در بله ارسال شد.', 'loginplus-mobile-auth' ) ) );
	}

	public function read_pages(): WP_REST_Response {
		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'post_title',
				'sort_order'  => 'ASC',
			)
		);

		$data = array_map(
			static fn( \WP_Post $page ): array => array(
				'id'    => $page->ID,
				'title' => $page->post_title ?: __( '(بدون عنوان)', 'loginplus-mobile-auth' ),
			),
			$pages
		);

		return new WP_REST_Response( $data );
	}

	public function read_roles(): WP_REST_Response {
		$roles = array();
		foreach ( Settings::registration_roles() as $value => $label ) {
			$roles[] = array( 'value' => $value, 'label' => $label );
		}
		return new WP_REST_Response( $roles );
	}

	public function read_content_items( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$post_type = (string) $request->get_param( 'post_type' );
		$type       = get_post_type_object( $post_type );
		if ( ! $type || ! $type->public || 'attachment' === $post_type ) {
			return new WP_Error( 'loginplus_invalid_post_type', __( 'نوع محتوای انتخاب‌شده معتبر نیست.', 'loginplus-mobile-auth' ), array( 'status' => 400 ) );
		}

		$args = array(
			'post_type'              => $post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => 30,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			's'                      => (string) $request->get_param( 'search' ),
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);
		$include = absint( $request->get_param( 'include' ) );
		if ( $include && $post_type === get_post_type( $include ) ) {
			$args['post__in'] = array( $include );
			$args['s']        = '';
		}
		$posts = get_posts( $args );

		return new WP_REST_Response(
			array_map(
				static fn( \WP_Post $post ): array => array( 'value' => $post->ID, 'label' => get_the_title( $post ) ?: __( '(بدون عنوان)', 'loginplus-mobile-auth' ) ),
				$posts
			)
		);
	}

	public function save_section( WP_REST_Request $request ): WP_REST_Response {
		$section = (string) $request['section'];
		$values  = $request->get_param( 'values' );
		$values  = is_array( $values ) ? $this->sanitize_section( $section, $values ) : array();

		if ( 'provider' === $section ) {
			$stored = Settings::get( 'provider' );
			$existing_password = (string) ( $stored['melipayamak']['password'] ?? '' );
			if ( '' === $values['melipayamak']['password'] ) {
				$values['melipayamak']['password'] = $existing_password;
			}
			if ( '' === $values['farazsms']['api_key'] ) {
				$values['farazsms']['api_key'] = (string) ( $stored['farazsms']['api_key'] ?? '' );
			}
			if ( '' === $values['ippanel']['api_key'] ) {
				$values['ippanel']['api_key'] = (string) ( $stored['ippanel']['api_key'] ?? '' );
			}
			if ( '' === $values['ippanel']['password'] ) {
				$values['ippanel']['password'] = (string) ( $stored['ippanel']['password'] ?? '' );
			}
			if ( '' === $values['smsir']['api_key'] ) {
				$values['smsir']['api_key'] = (string) ( $stored['smsir']['api_key'] ?? '' );
			}
		}
		if ( 'bale' === $section ) {
			$stored = Settings::get( 'bale' );
			foreach ( array( 'api_key', 'client_secret' ) as $secret ) {
				if ( '' === $values[ $secret ] ) {
					$values[ $secret ] = (string) ( $stored[ $secret ] ?? '' );
				}
			}
		}

		update_option( 'loginplus_settings_' . $section, $values, false );

		$response_values = $values;
		if ( 'welcome' === $section ) {
			$response_values['active_provider'] = $this->active_provider();
		}

		return new WP_REST_Response( array( 'saved' => true, 'section' => $section, 'values' => $response_values ) );
	}

	private function active_provider(): string {
		$provider = Settings::get( 'provider' )['active_provider'] ?? 'melipayamak';
		return in_array( $provider, array( 'melipayamak', 'farazsms', 'ippanel', 'smsir' ), true ) ? $provider : 'melipayamak';
	}

	private function route_args(): array {
		return array(
			'section' => array(
				'required'          => true,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_key',
				'validate_callback' => static fn( $value ): bool => in_array( $value, self::SECTIONS, true ),
			),
		);
	}

	private function sanitize_array( array $values ): array {
		$clean = array();
		foreach ( $values as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( is_array( $value ) ) {
				$clean[ $key ] = $this->sanitize_array( $value );
			} elseif ( is_bool( $value ) ) {
				$clean[ $key ] = $value;
			} elseif ( is_numeric( $value ) ) {
				$clean[ $key ] = $value + 0;
			} else {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}
		return $clean;
	}

	private function sanitize_section( string $section, array $values ): array {
		if ( 'bale' === $section ) {
			$version = 'v2' === ( $values['api_version'] ?? '' ) ? 'v2' : 'v3';
			return array(
				'enabled'       => ! empty( $values['enabled'] ),
				'api_version'   => $version,
				'api_key'       => sanitize_text_field( $values['api_key'] ?? '' ),
				'bot_id'        => absint( $values['bot_id'] ?? 0 ),
				'client_id'     => sanitize_text_field( $values['client_id'] ?? '' ),
				'client_secret' => sanitize_text_field( $values['client_secret'] ?? '' ),
			);
		}

		if ( 'welcome' === $section ) {
			$defaults = Settings::defaults( 'welcome' );
			$clean    = array( 'enabled' => ! empty( $values['enabled'] ), 'patterns' => $defaults['patterns'] );
			$patterns = isset( $values['patterns'] ) && is_array( $values['patterns'] ) ? $values['patterns'] : array();
			$sources  = array( 'display_name', 'first_name', 'full_name', 'username', 'mobile' );
			foreach ( array_keys( $defaults['patterns'] ) as $provider ) {
				$pattern = isset( $patterns[ $provider ] ) && is_array( $patterns[ $provider ] ) ? $patterns[ $provider ] : array();
				$pattern_id = sanitize_text_field( $pattern['pattern_id'] ?? '' );
				if ( in_array( $provider, array( 'melipayamak', 'smsir' ), true ) ) {
					$pattern_id = (string) absint( $pattern_id );
				}
				$parameter_name = 'melipayamak' === $provider ? '' : sanitize_text_field( $pattern['parameter_name'] ?? $defaults['patterns'][ $provider ]['parameter_name'] );
				$value_source = sanitize_key( $pattern['value_source'] ?? 'display_name' );
				$clean['patterns'][ $provider ] = array(
					'pattern_id'    => $pattern_id,
					'parameter_name'=> $parameter_name,
					'value_source'  => in_array( $value_source, $sources, true ) ? $value_source : 'display_name',
				);
			}
			return $clean;
		}

		if ( 'general' === $section ) {
			$roles = Settings::registration_roles();
			$role  = sanitize_key( $values['registration_role'] ?? Settings::default_registration_role() );
			return array(
				'account_page_id' => absint( $values['account_page_id'] ?? 0 ),
				'account_page_initialized' => true,
				'terms_page_id'   => absint( $values['terms_page_id'] ?? 0 ),
				'digits_compat'   => ! empty( $values['digits_compat'] ),
				'username_format' => in_array( $values['username_format'] ?? '', array( 'mobile_local', 'mobile_98', 'random' ), true ) ? $values['username_format'] : 'mobile_local',
				'registration_role' => isset( $roles[ $role ] ) ? $role : Settings::default_registration_role(),
			);
		}

		if ( 'fields' === $section ) {
			$defaults = Settings::defaults( 'fields' );
			$mode     = sanitize_key( $values['login_mode'] ?? 'otp' );
			$clean    = array(
				'login_mode'          => in_array( $mode, array( 'otp', 'password', 'mixed' ), true ) ? $mode : 'otp',
				'persistent_login'    => ! empty( $values['persistent_login'] ),
				'registration_fields' => $defaults['registration_fields'],
				'custom_fields'       => array(),
			);
			$fields = isset( $values['registration_fields'] ) && is_array( $values['registration_fields'] ) ? $values['registration_fields'] : array();
			foreach ( array_keys( $defaults['registration_fields'] ) as $key ) {
				$enabled = ! empty( $fields[ $key ]['enabled'] );
				$clean['registration_fields'][ $key ] = array(
					'enabled'     => $enabled,
					'required'    => $enabled && ! empty( $fields[ $key ]['required'] ),
					'placeholder' => sanitize_text_field( $fields[ $key ]['placeholder'] ?? $defaults['registration_fields'][ $key ]['placeholder'] ),
				);
			}

			$custom_fields = isset( $values['custom_fields'] ) && is_array( $values['custom_fields'] ) ? array_slice( $values['custom_fields'], 0, 20 ) : array();
			$reserved_keys = array( 'mobile', 'mobile_verified', 'national_id', 'identity', 'identity_status', 'user_id' );
			foreach ( $custom_fields as $field ) {
				if ( ! is_array( $field ) ) {
					continue;
				}
				$key = sanitize_key( $field['key'] ?? '' );
				if ( '' === $key || in_array( $key, $reserved_keys, true ) ) {
					continue;
				}
				$clean['custom_fields'][] = array(
					'id'          => sanitize_key( $field['id'] ?? wp_generate_uuid4() ),
					'label'       => sanitize_text_field( $field['label'] ?? '' ),
					'key'         => $key,
					'placeholder' => sanitize_text_field( $field['placeholder'] ?? '' ),
					'enabled'     => ! empty( $field['enabled'] ),
					'required'    => ! empty( $field['enabled'] ) && ! empty( $field['required'] ),
				);
			}

			return $clean;
		}

		if ( 'redirects' === $section ) {
			return array(
				'cart_to_checkout'       => ! empty( $values['cart_to_checkout'] ),
				'require_checkout_login' => ! empty( $values['require_checkout_login'] ),
				'after_auth_url'          => esc_url_raw( $values['after_auth_url'] ?? '' ),
			);
		}

		if ( 'protected' === $section ) {
			$clean = array( 'rules' => array() );
			$rules = isset( $values['rules'] ) && is_array( $values['rules'] ) ? array_slice( $values['rules'], 0, 100 ) : array();
			foreach ( $rules as $rule ) {
				if ( ! is_array( $rule ) ) { continue; }
				$post_type = sanitize_key( $rule['post_type'] ?? '' );
				$post_id   = absint( $rule['post_id'] ?? 0 );
				$type      = get_post_type_object( $post_type );
				if ( ! $type || ! $type->public || 'attachment' === $post_type || ! $post_id || $post_type !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) { continue; }
				$clean['rules'][] = array( 'id' => sanitize_key( $rule['id'] ?? wp_generate_uuid4() ), 'post_type' => $post_type, 'post_id' => $post_id );
			}
			return $clean;
		}

		if ( 'security' === $section ) {
			$login_slug = sanitize_title_with_dashes( $values['login_slug'] ?? 'loginplus-login' );
			$reserved   = array( 'wp-admin', 'wp-login', 'wp-login.php', 'admin', 'dashboard', 'feed', 'embed', 'wp-json' );
			if ( '' === $login_slug || in_array( $login_slug, $reserved, true ) || false !== strpos( $login_slug, 'wp-login' ) || get_page_by_path( $login_slug, OBJECT, get_post_types( array( 'public' => true ) ) ) ) {
				$login_slug = 'loginplus-login';
			}
			$message = sanitize_textarea_field( $values['location_message'] ?? '' );
			return array(
				'hide_wp_login'           => ! empty( $values['hide_wp_login'] ),
				'login_slug'              => $login_slug,
				'location_enabled'        => ! empty( $values['location_enabled'] ),
				'location_message'        => '' !== $message ? $message : Settings::defaults( 'security' )['location_message'],
				'password_attempts'       => max( 1, min( 20, absint( $values['password_attempts'] ?? 5 ) ) ),
				'password_window_minutes' => max( 1, min( 1440, absint( $values['password_window_minutes'] ?? 15 ) ) ),
				'otp_attempts'            => max( 1, min( 10, absint( $values['otp_attempts'] ?? 5 ) ) ),
			);
		}

		if ( 'design' !== $section ) {
			if ( 'provider' === $section ) {
				$melipayamak = isset( $values['melipayamak'] ) && is_array( $values['melipayamak'] ) ? $values['melipayamak'] : array();
				$farazsms    = isset( $values['farazsms'] ) && is_array( $values['farazsms'] ) ? $values['farazsms'] : array();
				$ippanel     = isset( $values['ippanel'] ) && is_array( $values['ippanel'] ) ? $values['ippanel'] : array();
				$smsir       = isset( $values['smsir'] ) && is_array( $values['smsir'] ) ? $values['smsir'] : array();
				$active      = in_array( $values['active_provider'] ?? '', array( 'melipayamak', 'farazsms', 'ippanel', 'smsir' ), true ) ? $values['active_provider'] : 'melipayamak';
				return array(
					'active_provider' => $active,
					'melipayamak'     => array(
						'username'   => sanitize_text_field( $melipayamak['username'] ?? '' ),
						'password'   => sanitize_text_field( $melipayamak['password'] ?? '' ),
						'body_id'    => absint( $melipayamak['body_id'] ?? 0 ),
						'otp_length' => max( 4, min( 6, absint( $melipayamak['otp_length'] ?? 4 ) ) ),
						'otp_expiry' => max( 60, min( 600, absint( $melipayamak['otp_expiry'] ?? 60 ) ) ),
						'hourly_limit' => max( 1, min( 20, absint( $melipayamak['hourly_limit'] ?? 5 ) ) ),
						'limit_by'     => in_array( $melipayamak['limit_by'] ?? '', array( 'mobile', 'ip', 'both' ), true ) ? $melipayamak['limit_by'] : 'both',
					),
					'farazsms' => array(
						'api_key'       => sanitize_text_field( $farazsms['api_key'] ?? '' ),
						'pattern_code'  => sanitize_text_field( $farazsms['pattern_code'] ?? '' ),
						'variable_name' => sanitize_key( $farazsms['variable_name'] ?? 'code' ) ?: 'code',
						'line_number'   => sanitize_text_field( $farazsms['line_number'] ?? '90008361' ),
						'otp_length'    => max( 4, min( 6, absint( $farazsms['otp_length'] ?? 4 ) ) ),
						'otp_expiry'    => max( 60, min( 600, absint( $farazsms['otp_expiry'] ?? 60 ) ) ),
						'hourly_limit'  => max( 1, min( 20, absint( $farazsms['hourly_limit'] ?? 5 ) ) ),
						'limit_by'      => in_array( $farazsms['limit_by'] ?? '', array( 'mobile', 'ip', 'both' ), true ) ? $farazsms['limit_by'] : 'both',
					),
					'ippanel' => array(
						'auth_method'    => 'credentials' === ( $ippanel['auth_method'] ?? '' ) ? 'credentials' : 'api_key',
						'api_key'       => sanitize_text_field( $ippanel['api_key'] ?? '' ),
						'username'      => sanitize_text_field( $ippanel['username'] ?? '' ),
						'password'      => sanitize_text_field( $ippanel['password'] ?? '' ),
						'pattern_code'  => sanitize_text_field( $ippanel['pattern_code'] ?? '' ),
						'variable_name' => sanitize_key( $ippanel['variable_name'] ?? 'code' ) ?: 'code',
						'from_number'   => sanitize_text_field( $ippanel['from_number'] ?? '' ),
						'otp_length'    => max( 4, min( 6, absint( $ippanel['otp_length'] ?? 4 ) ) ),
						'otp_expiry'    => max( 60, min( 600, absint( $ippanel['otp_expiry'] ?? 60 ) ) ),
						'hourly_limit'  => max( 1, min( 20, absint( $ippanel['hourly_limit'] ?? 5 ) ) ),
						'limit_by'      => in_array( $ippanel['limit_by'] ?? '', array( 'mobile', 'ip', 'both' ), true ) ? $ippanel['limit_by'] : 'both',
					),
					'smsir' => array(
						'api_key'        => sanitize_text_field( $smsir['api_key'] ?? '' ),
						'template_id'    => absint( $smsir['template_id'] ?? 0 ),
						'parameter_name' => sanitize_text_field( $smsir['parameter_name'] ?? 'Code' ) ?: 'Code',
						'otp_length'     => max( 4, min( 6, absint( $smsir['otp_length'] ?? 4 ) ) ),
						'otp_expiry'     => max( 60, min( 600, absint( $smsir['otp_expiry'] ?? 60 ) ) ),
						'hourly_limit'   => max( 1, min( 20, absint( $smsir['hourly_limit'] ?? 5 ) ) ),
						'limit_by'       => in_array( $smsir['limit_by'] ?? '', array( 'mobile', 'ip', 'both' ), true ) ? $smsir['limit_by'] : 'both',
					),
				);
			}

			return $this->sanitize_array( $values );
		}

		$defaults = Settings::defaults( 'design' );
		$clean    = $defaults;
		$active   = absint( $values['active_theme'] ?? 1 );
		$clean['active_theme'] = in_array( $active, array( 1, 2, 3 ), true ) ? $active : 1;
		$clean['border_radius'] = max( 0, min( 40, absint( $values['border_radius'] ?? 10 ) ) );

		foreach ( array( 'theme_1', 'theme_2', 'theme_3' ) as $theme_key ) {
			$theme  = isset( $values[ $theme_key ] ) && is_array( $values[ $theme_key ] ) ? $values[ $theme_key ] : array();
			$colors = isset( $theme['colors'] ) && is_array( $theme['colors'] ) ? $theme['colors'] : array();
			$texts  = isset( $theme['texts'] ) && is_array( $theme['texts'] ) ? $theme['texts'] : array();
			$clean[ $theme_key ]['logo_id']  = absint( $theme['logo_id'] ?? 0 );
			$clean[ $theme_key ]['logo_url'] = esc_url_raw( $theme['logo_url'] ?? '' );
			$clean[ $theme_key ]['logo_alt'] = sanitize_text_field( $theme['logo_alt'] ?? '' );
			$clean[ $theme_key ]['logo_width'] = max( 32, min( 320, absint( $theme['logo_width'] ?? 100 ) ) );
			$font = sanitize_key( $theme['font'] ?? 'vazirmatn' );
			$clean[ $theme_key ]['font'] = in_array( $font, Settings::fonts(), true ) ? $font : 'vazirmatn';
			if ( 'theme_2' === $theme_key ) {
				$clean[ $theme_key ]['background_id']  = absint( $theme['background_id'] ?? 0 );
				$clean[ $theme_key ]['background_url'] = esc_url_raw( $theme['background_url'] ?? '' );
				$clean[ $theme_key ]['background_alt'] = sanitize_text_field( $theme['background_alt'] ?? '' );
			}
			foreach ( $defaults[ $theme_key ]['colors'] as $key => $default ) {
				$color = sanitize_hex_color( $colors[ $key ] ?? $default );
				$clean[ $theme_key ]['colors'][ $key ] = $color ?: $default;
			}
			foreach ( $defaults[ $theme_key ]['texts'] as $key => $default ) {
				$clean[ $theme_key ]['texts'][ $key ] = sanitize_text_field( $texts[ $key ] ?? $default );
			}
		}

		return $clean;
	}
}
