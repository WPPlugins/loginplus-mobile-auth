<?php
/**
 * LoginPlus fields on WordPress user profiles.
 *
 * @package LoginPlus\MobileAuth
 */

namespace LoginPlus\MobileAuth\Admin;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Application\Auth\Identity_Service;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Identity_Repository;
use LoginPlus\MobileAuth\Support\Mobile_Normalizer;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class User_Profile {
	public function register(): void {
		add_action( 'show_user_profile', array( $this, 'render' ) );
		add_action( 'edit_user_profile', array( $this, 'render' ) );
		add_action( 'personal_options_update', array( $this, 'save' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save' ) );
		add_action( 'user_new_form', array( $this, 'render_new_user' ) );
		add_action( 'user_register', array( $this, 'save_new_user' ) );
		add_action( 'user_profile_update_errors', array( $this, 'validate_mobile' ), 10, 3 );
	}

	public function render( \WP_User $user ): void {
		if ( ! $this->can_manage_mobile( $user->ID ) ) {
			return;
		}
		$fields = $this->fields();
		wp_nonce_field( 'loginplus_user_fields_' . $user->ID, 'loginplus_user_fields_nonce' );
		?>
		<h2><?php esc_html_e( 'اطلاعات لاگین پلاس', 'loginplus-mobile-auth' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="loginplus_mobile"><?php esc_html_e( 'شماره موبایل', 'loginplus-mobile-auth' ); ?></label></th>
				<td>
					<input class="regular-text" type="tel" dir="ltr" inputmode="numeric" id="loginplus_mobile" name="loginplus_mobile" value="<?php echo esc_attr( get_user_meta( $user->ID, 'loginplus_mobile', true ) ); ?>" placeholder="09123456789">
					<p class="description"><?php esc_html_e( 'شماره موبایل باید با 09 شروع شود و در حساب دیگری استفاده نشده باشد. خالی گذاشتن فیلد مجاز است.', 'loginplus-mobile-auth' ); ?></p>
				</td>
			</tr>
			<?php foreach ( $fields as $field ) : ?>
				<tr>
					<th><label for="<?php echo esc_attr( $field['key'] ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
					<td><input class="regular-text" type="text" id="<?php echo esc_attr( $field['key'] ); ?>" name="loginplus_user_fields[<?php echo esc_attr( $field['key'] ); ?>]" value="<?php echo esc_attr( get_user_meta( $user->ID, $field['key'], true ) ); ?>"></td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	public function save( int $user_id ): void {
		if ( ! $this->can_manage_mobile( $user_id ) || empty( $_POST['loginplus_user_fields_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['loginplus_user_fields_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'loginplus_user_fields_' . $user_id ) ) {
			return;
		}
		$this->save_mobile( $user_id );
		$posted = isset( $_POST['loginplus_user_fields'] ) && is_array( $_POST['loginplus_user_fields'] ) ? map_deep( wp_unslash( $_POST['loginplus_user_fields'] ), 'sanitize_text_field' ) : array();
		foreach ( $this->fields() as $field ) {
			if ( array_key_exists( $field['key'], $posted ) && is_scalar( $posted[ $field['key'] ] ) ) {
				update_user_meta( $user_id, $field['key'], (string) $posted[ $field['key'] ] );
			}
		}
	}

	public function render_new_user( string $operation ): void {
		if ( 'add-new-user' !== $operation || ! current_user_can( 'manage_options' ) || ! current_user_can( 'create_users' ) ) {
			return;
		}
		wp_nonce_field( 'loginplus_new_user_mobile', 'loginplus_new_user_mobile_nonce' );
		?>
		<h2><?php esc_html_e( 'اطلاعات لاگین پلاس', 'loginplus-mobile-auth' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr class="form-field">
				<th scope="row"><label for="loginplus_mobile"><?php esc_html_e( 'شماره موبایل', 'loginplus-mobile-auth' ); ?></label></th>
				<td>
					<input type="tel" dir="ltr" inputmode="numeric" id="loginplus_mobile" name="loginplus_mobile" value="<?php echo esc_attr( $this->posted_mobile() ); ?>" placeholder="09123456789">
					<p class="description"><?php esc_html_e( 'اختیاری؛ شماره باید با 09 شروع شود و در حساب دیگری استفاده نشده باشد.', 'loginplus-mobile-auth' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	public function validate_mobile( WP_Error $errors, bool $update, object $user ): void {
		if ( ! isset( $_POST['loginplus_mobile'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified by WordPress before save and again in this class.
			return;
		}
		$profile_nonce = isset( $_POST['loginplus_user_fields_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['loginplus_user_fields_nonce'] ) ) : '';
		$new_nonce     = isset( $_POST['loginplus_new_user_mobile_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['loginplus_new_user_mobile_nonce'] ) ) : '';
		$user_id       = $update ? absint( $user->ID ?? 0 ) : 0;
		if ( ( $user_id && ! $this->can_manage_mobile( $user_id ) ) || ( ! $user_id && ! current_user_can( 'manage_options' ) ) ) {
			return;
		}
		$nonce        = '';
		$nonce_action = '';
		if ( $user_id && '' !== $profile_nonce ) {
			$nonce        = $profile_nonce;
			$nonce_action = 'loginplus_user_fields_' . $user_id;
		} elseif ( '' !== $new_nonce ) {
			$nonce        = $new_nonce;
			$nonce_action = 'loginplus_new_user_mobile';
		}
		if ( '' === $nonce_action || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			return;
		}
		$mobile = $this->posted_mobile();
		if ( '' !== $mobile && ! Mobile_Normalizer::is_valid( $mobile ) ) {
			$errors->add( 'loginplus_invalid_mobile', __( 'شماره موبایل باید ۱۱ رقم و با 09 شروع شود.', 'loginplus-mobile-auth' ) );
			return;
		}
		if ( '' === $mobile ) {
			return;
		}
		$owner_id = ( new Identity_Repository() )->mobile_owner_id( $mobile );
		if ( $owner_id && $owner_id !== $user_id ) {
			$errors->add( 'loginplus_mobile_exists', __( 'این شماره موبایل قبلاً برای کاربر دیگری ثبت شده است.', 'loginplus-mobile-auth' ) );
			return;
		}
		$legacy_owner = ( new Identity_Service() )->find( $mobile );
		if ( $legacy_owner && $legacy_owner->ID !== $user_id ) {
			$errors->add( 'loginplus_mobile_exists', __( 'این شماره موبایل قبلاً برای کاربر دیگری ثبت شده است.', 'loginplus-mobile-auth' ) );
		}
	}

	public function save_new_user( int $user_id ): void {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'create_users' ) || empty( $_POST['loginplus_new_user_mobile_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['loginplus_new_user_mobile_nonce'] ) );
		if ( wp_verify_nonce( $nonce, 'loginplus_new_user_mobile' ) ) {
			$this->save_mobile( $user_id );
		}
	}

	private function save_mobile( int $user_id ): void {
		if ( ! isset( $_POST['loginplus_mobile'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Called only after a form-specific nonce check.
			return;
		}
		$mobile = $this->posted_mobile();
		if ( '' !== $mobile && ! Mobile_Normalizer::is_valid( $mobile ) ) {
			return;
		}
		$repository = new Identity_Repository();
		$verified_mobile = Mobile_Normalizer::normalize( $repository->verified_mobile_for_user( $user_id ) );
		if ( $mobile === $verified_mobile ) {
			return;
		}
		if ( '' !== $mobile && $repository->mobile_owner_id( $mobile ) ) {
			return;
		}
		$previous_mobile   = (string) get_user_meta( $user_id, 'loginplus_mobile', true );
		$previous_verified = (string) get_user_meta( $user_id, 'loginplus_mobile_verified', true );
		if ( '' === $mobile ) {
			delete_user_meta( $user_id, 'loginplus_mobile' );
			delete_user_meta( $user_id, 'loginplus_mobile_verified' );
		} else {
			update_user_meta( $user_id, 'loginplus_mobile', $mobile );
			delete_user_meta( $user_id, 'loginplus_mobile_verified' );
		}
		if ( ! $repository->remove_verified_mobile( $user_id ) ) {
			'' === $previous_mobile ? delete_user_meta( $user_id, 'loginplus_mobile' ) : update_user_meta( $user_id, 'loginplus_mobile', $previous_mobile );
			'' === $previous_verified ? delete_user_meta( $user_id, 'loginplus_mobile_verified' ) : update_user_meta( $user_id, 'loginplus_mobile_verified', $previous_verified );
		}
	}

	private function posted_mobile(): string {
		$value = isset( $_POST['loginplus_mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['loginplus_mobile'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Sanitization helper; nonce is checked by callers.
		return Mobile_Normalizer::normalize( $value );
	}

	private function fields(): array {
		$settings = Settings::get( 'fields' );
		$fields   = array();
		if ( ! empty( $settings['registration_fields']['national_id']['enabled'] ) ) {
			$fields[] = array( 'label' => __( 'کد ملی', 'loginplus-mobile-auth' ), 'key' => 'loginplus_national_id' );
		}
		foreach ( $settings['custom_fields'] as $field ) {
			$key = sanitize_key( $field['key'] ?? '' );
			if ( ! empty( $field['enabled'] ) && ! in_array( $key, array( 'mobile', 'mobile_verified', 'identity', 'identity_status', 'user_id' ), true ) ) {
				$fields[] = array( 'label' => $field['label'], 'key' => 'loginplus_' . $field['key'] );
			}
		}
		return $fields;
	}

	private function can_manage_mobile( int $user_id ): bool {
		return current_user_can( 'manage_options' ) && current_user_can( 'edit_user', $user_id );
	}
}
