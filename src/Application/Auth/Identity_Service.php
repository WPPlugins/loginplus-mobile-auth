<?php
/**
 * Resolves and promotes mobile identities.
 *
 * @package LoginPlus\MobileAuth
 */
namespace LoginPlus\MobileAuth\Application\Auth;

use LoginPlus\MobileAuth\Application\Settings;
use LoginPlus\MobileAuth\Infrastructure\Repositories\Identity_Repository;
use LoginPlus\MobileAuth\Support\Mobile_Normalizer;
use WP_User;

defined( 'ABSPATH' ) || exit;

final class Identity_Service {
	private Identity_Repository $repository;

	public function __construct( ?Identity_Repository $repository = null ) {
		$this->repository = $repository ?? new Identity_Repository();
	}

	public function find( string $mobile ): ?WP_User {
		$mobile = Mobile_Normalizer::normalize( $mobile );
		$user   = $this->repository->find_verified_mobile( $mobile );
		if ( ! $user ) {
			$user = $this->repository->find_legacy_mobile( $mobile );
		}
		if ( ! $user && ! empty( Settings::get( 'general' )['digits_compat'] ) ) {
			$user = $this->repository->find_digits_mobile( $mobile );
		}
		return $user;
	}

	public function promote_after_otp( WP_User $user, string $mobile ): bool {
		$mobile = Mobile_Normalizer::normalize( $mobile );
		$known  = $this->repository->find_verified_mobile( $mobile );
		if ( $known ) {
			return $known->ID === $user->ID;
		}
		if ( ! $this->repository->attach_mobile( $user->ID, $mobile ) ) {
			return false;
		}
		update_user_meta( $user->ID, 'loginplus_mobile', $mobile );
		update_user_meta( $user->ID, 'loginplus_mobile_verified', 1 );
		return true;
	}
}
