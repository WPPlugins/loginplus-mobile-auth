<?php
/**
 * Settings defaults and normalization.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Application;

defined( 'ABSPATH' ) || exit;

final class Settings {
	public static function defaults( string $section ): array {
		$theme = array(
			'logo_id'  => 0,
			'logo_url' => '',
			'logo_alt' => '',
			'logo_width' => 100,
			'font'     => 'vazirmatn',
			'colors'   => array(
				'page_background'  => '#F7F5FF',
				'card_background'  => '#FFFFFF',
				'primary'          => '#664BE4',
				'primary_hover'    => '#5238CD',
				'primary_disabled' => '#C8C0F5',
				'button_text'      => '#FFFFFF',
				'text'             => '#18172A',
				'muted_text'       => '#6F6B80',
				'placeholder'      => '#9992AA',
				'border'           => '#E7E5EF',
				'field_background' => '#FAF9FD',
			),
			'texts'    => array(
				'title' => 'خوش آمدید', 'subtitle' => 'برای ادامه، شماره موبایل خود را وارد کنید',
				'phone_label' => 'شماره موبایل', 'phone_placeholder' => '0912 345 6789', 'continue_button' => 'ادامه',
				'terms_prefix' => 'ادامه به معنای پذیرش', 'terms_link' => 'قوانین و مقررات', 'terms_suffix' => 'است',
				'otp_title' => 'کد تأیید', 'otp_description' => 'کد ارسال‌شده به شماره {phone} را وارد کنید',
				'verify_button' => 'تأیید و ادامه', 'resend_button' => 'ارسال مجدد کد',
				'method_title' => 'روش ورود را انتخاب کنید', 'otp_method' => 'ورود با کد پیامکی', 'password_method' => 'ورود با رمز عبور',
				'password_label' => 'رمز عبور', 'password_placeholder' => 'رمز عبور خود را وارد کنید', 'password_submit' => 'ورود به حساب',
				'change_phone' => 'تغییر شماره', 'registration_title' => 'تکمیل ثبت‌نام', 'registration_submit' => 'ساخت حساب کاربری',
				'registration_password_label' => 'رمز عبور', 'registration_password_placeholder' => 'حداقل ۸ کاراکتر',
			),
		);
		$theme_2 = $theme;
		$theme_2['background_id']  = 0;
		$theme_2['background_url'] = '';
		$theme_2['background_alt'] = '';
		$theme_2['colors']['back_text'] = '#6F6B80';
		$theme_2['texts']['back_label'] = 'بازگشت';
		$theme_3 = $theme;
		$theme_3['colors']['page_background'] = '#F0EEFF';
		$theme_3['colors']['primary'] = '#664BE4';
		$theme_3['colors']['primary_hover'] = '#5238CD';
		$theme_3['colors']['back_text'] = '#6F6B80';
		$theme_3['colors']['panel_start'] = '#7965EA';
		$theme_3['colors']['panel_end'] = '#5037C9';
		$theme_3['colors']['panel_text'] = '#FFFFFF';
		$theme_3['colors']['panel_muted'] = '#E4DFFF';
		$theme_3['colors']['panel_accent'] = '#BDB2FF';
		$theme_3['texts']['back_label'] = 'بازگشت';
		$theme_3['texts']['visual_badge'] = 'ورود سریع و امن';
		$theme_3['texts']['visual_title'] = 'همه‌چیز برای شروع آماده است';
		$theme_3['texts']['visual_subtitle'] = 'با ورود به حساب کاربری، به امکانات و اطلاعات خود دسترسی داشته باشید.';
		$theme_3['texts']['visual_footer'] = 'امن، سریع و ساده';

		$defaults = array(
			'general' => array(
				'account_page_id' => 0,
				'account_page_initialized' => false,
				'terms_page_id'   => 0,
				'digits_compat'   => false,
				'username_format' => 'mobile_local',
				'registration_role' => 'subscriber',
			),
			'fields'   => array(
				'login_mode'          => 'otp',
				'persistent_login'    => false,
				'registration_fields' => array(
					'first_name'  => array( 'enabled' => false, 'required' => false, 'placeholder' => 'نام خود را وارد کنید' ),
					'last_name'   => array( 'enabled' => false, 'required' => false, 'placeholder' => 'نام خانوادگی خود را وارد کنید' ),
					'email'       => array( 'enabled' => false, 'required' => false, 'placeholder' => 'ایمیل خود را وارد کنید' ),
					'national_id' => array( 'enabled' => false, 'required' => false, 'placeholder' => 'کد ملی ۱۰ رقمی خود را وارد کنید' ),
					'password'    => array( 'enabled' => false, 'required' => false, 'placeholder' => 'حداقل ۸ کاراکتر' ),
				),
				'custom_fields' => array(),
			),
			'design'  => array(
				'active_theme' => 1,
				'border_radius' => 10,
				'theme_1'      => $theme,
				'theme_2'      => $theme_2,
				'theme_3'      => $theme_3,
			),
			'provider' => array(
				'active_provider' => 'melipayamak',
				'melipayamak'     => array(
					'username'   => '',
					'password'   => '',
					'body_id'    => 0,
					'otp_length' => 4,
					'otp_expiry' => 60,
					'hourly_limit' => 5,
					'limit_by'     => 'both',
				),
				'farazsms'        => array(
					'api_key'       => '',
					'pattern_code'  => '',
					'variable_name' => 'code',
					'line_number'   => '90008361',
					'otp_length'    => 4,
					'otp_expiry'    => 60,
					'hourly_limit'  => 5,
					'limit_by'      => 'both',
				),
				'ippanel'         => array(
					'auth_method'    => 'api_key',
					'api_key'       => '',
					'username'      => '',
					'password'      => '',
					'pattern_code'  => '',
					'variable_name' => 'code',
					'from_number'   => '',
					'otp_length'    => 4,
					'otp_expiry'    => 60,
					'hourly_limit'  => 5,
					'limit_by'      => 'both',
				),
				'smsir'           => array(
					'api_key'        => '',
					'template_id'    => 0,
					'parameter_name' => 'Code',
					'otp_length'     => 4,
					'otp_expiry'     => 60,
					'hourly_limit'   => 5,
					'limit_by'       => 'both',
				),
			),
			'bale' => array(
				'enabled'       => false,
				'api_version'   => 'v3',
				'api_key'       => '',
				'bot_id'        => 0,
				'client_id'     => '',
				'client_secret' => '',
			),
			'welcome' => array(
				'enabled'  => false,
				'patterns' => array(
					'melipayamak' => array( 'pattern_id' => '', 'parameter_name' => '', 'value_source' => 'display_name' ),
					'farazsms'    => array( 'pattern_id' => '', 'parameter_name' => 'name', 'value_source' => 'display_name' ),
					'ippanel'     => array( 'pattern_id' => '', 'parameter_name' => 'name', 'value_source' => 'display_name' ),
					'smsir'       => array( 'pattern_id' => '', 'parameter_name' => 'Name', 'value_source' => 'display_name' ),
				),
			),
			'redirects' => array(
				'cart_to_checkout'      => false,
				'require_checkout_login' => false,
				'after_auth_url'         => '',
			),
			'protected' => array(
				'rules' => array(),
			),
			'security' => array(
				'hide_wp_login'          => false,
				'login_slug'             => 'loginplus-login',
				'location_enabled'       => false,
				'location_message'       => 'آی‌پی شما خارج از ایران تشخیص داده شد. لطفاً برای ورود یا ثبت‌نام، فیلترشکن خود را خاموش کنید.',
				'password_attempts'      => 5,
				'password_window_minutes' => 15,
				'otp_attempts'           => 5,
			),
		);

		return $defaults[ $section ] ?? array();
	}

	public static function get( string $section ): array {
		$value = get_option( 'loginplus_settings_' . $section, array() );
		$has_registration_role = 'general' === $section && is_array( $value ) && array_key_exists( 'registration_role', $value );
		$value = self::merge( self::defaults( $section ), is_array( $value ) ? $value : array() );
		if ( 'fields' === $section ) {
			$reserved = array( 'mobile', 'mobile_verified', 'national_id', 'identity', 'identity_status', 'user_id' );
			$value['custom_fields'] = array_values(
				array_filter(
					is_array( $value['custom_fields'] ?? null ) ? $value['custom_fields'] : array(),
					static fn( $field ): bool => is_array( $field ) && ! in_array( sanitize_key( $field['key'] ?? '' ), $reserved, true )
				)
			);
		}
		if ( 'general' === $section ) {
			$roles = self::registration_roles();
			if ( ! $has_registration_role || ! isset( $roles[ $value['registration_role'] ] ) ) {
				$value['registration_role'] = self::default_registration_role();
			}
		}

		if ( 'design' === $section ) {
			foreach ( array( 'theme_1', 'theme_2', 'theme_3' ) as $theme_key ) {
				if ( ! in_array( $value[ $theme_key ]['font'] ?? '', self::fonts(), true ) ) {
					$value[ $theme_key ]['font'] = 'vazirmatn';
				}
				unset( $value[ $theme_key ]['texts']['phone_prefix'] );
				if ( 'theme_1' === $theme_key ) {
					unset( $value[ $theme_key ]['texts']['back_label'] );
				}
				if ( '912 345 6789' === ( $value[ $theme_key ]['texts']['phone_placeholder'] ?? '' ) ) {
					$value[ $theme_key ]['texts']['phone_placeholder'] = '0912 345 6789';
				}
				if ( 'کد ارسال‌شده را وارد کنید' === ( $value[ $theme_key ]['texts']['otp_description'] ?? '' ) ) {
					$value[ $theme_key ]['texts']['otp_description'] = 'کد ارسال‌شده به شماره {phone} را وارد کنید';
				}
			}
		}

		return $value;
	}

	public static function fonts(): array {
		return array( 'vazirmatn', 'estedad', 'shabnam', 'tanha' );
	}

	public static function woocommerce_account_page_id(): int {
		$page_id = absint( get_option( 'woocommerce_myaccount_page_id', 0 ) );
		return $page_id && 'page' === get_post_type( $page_id ) && 'publish' === get_post_status( $page_id ) ? $page_id : 0;
	}

	public static function registration_roles(): array {
		$roles = array();
		$all   = wp_roles()->roles;
		if ( isset( $all['subscriber'] ) && self::registration_role_is_safe( $all['subscriber'] ) ) {
			$roles['subscriber'] = translate_user_role( (string) $all['subscriber']['name'] );
		}
		if ( class_exists( 'WooCommerce' ) && isset( $all['customer'] ) && self::registration_role_is_safe( $all['customer'] ) ) {
			$roles['customer'] = translate_user_role( (string) $all['customer']['name'] );
		}
		return $roles;
	}

	private static function registration_role_is_safe( array $role ): bool {
		$capabilities = isset( $role['capabilities'] ) && is_array( $role['capabilities'] ) ? $role['capabilities'] : array();
		$forbidden    = array( 'manage_options', 'edit_users', 'promote_users', 'create_users', 'delete_users', 'activate_plugins', 'install_plugins', 'update_plugins', 'edit_plugins', 'switch_themes', 'manage_woocommerce', 'edit_others_posts', 'publish_posts' );
		foreach ( $forbidden as $capability ) {
			if ( ! empty( $capabilities[ $capability ] ) ) {
				return false;
			}
		}
		return true;
	}

	public static function default_registration_role(): string {
		$roles = self::registration_roles();
		if ( isset( $roles['subscriber'] ) ) {
			return 'subscriber';
		}
		return isset( $roles['customer'] ) ? 'customer' : 'subscriber';
	}

	private static function merge( array $defaults, array $value ): array {
		foreach ( $defaults as $key => $default ) {
			if ( is_array( $default ) ) {
				$value[ $key ] = self::merge( $default, isset( $value[ $key ] ) && is_array( $value[ $key ] ) ? $value[ $key ] : array() );
			} elseif ( ! array_key_exists( $key, $value ) ) {
				$value[ $key ] = $default;
			}
		}

		return $value;
	}
}
