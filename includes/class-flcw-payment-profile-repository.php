<?php
/**
 * Payment profile repository.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Payment_Profile_Repository {
	/**
	 * Ensure default profiles exist.
	 */
	public static function ensure_defaults() {
		$profiles = get_option( 'flcw_payment_profiles', null );
		if ( ! is_array( $profiles ) || empty( $profiles ) ) {
			$profiles = self::default_profiles();
			FLCW_Rate_Store::update_non_autoload_option( 'flcw_payment_profiles', $profiles );
			FLCW_Rate_Store::update_non_autoload_option( 'flcw_default_profile_id', $profiles[0]['id'] );
		}
	}

	/**
	 * Get profiles.
	 *
	 * @return array
	 */
	public static function get_profiles() {
		self::ensure_defaults();
		$profiles = get_option( 'flcw_payment_profiles', array() );
		return is_array( $profiles ) ? array_values( $profiles ) : array();
	}

	/**
	 * Get enabled profiles.
	 *
	 * @return array
	 */
	public static function get_enabled_profiles() {
		return array_values(
			array_filter(
				self::get_profiles(),
				static function ( $profile ) {
					return ! empty( $profile['enabled'] );
				}
			)
		);
	}

	/**
	 * Get default profile.
	 *
	 * @return array|null
	 */
	public static function get_default_profile() {
		$id = get_option( 'flcw_default_profile_id', '' );
		$profile = self::get_profile( $id );

		if ( $profile && ! empty( $profile['enabled'] ) ) {
			return $profile;
		}

		$enabled = self::get_enabled_profiles();
		return $enabled[0] ?? null;
	}

	/**
	 * Get profile by id.
	 *
	 * @param string $id Profile id.
	 * @return array|null
	 */
	public static function get_profile( $id ) {
		$id = sanitize_key( $id );
		foreach ( self::get_profiles() as $profile ) {
			if ( $id === $profile['id'] ) {
				return $profile;
			}
		}
		return null;
	}

	/**
	 * Get enabled profile by id. Disabled profiles must not be used for estimates.
	 *
	 * @param string $id Profile id.
	 * @return array|null
	 */
	public static function get_enabled_profile( $id ) {
		$profile = self::get_profile( $id );
		if ( $profile && ! empty( $profile['enabled'] ) ) {
			return $profile;
		}

		return null;
	}

	/**
	 * Save profiles from submitted data.
	 *
	 * @param array  $rows Rows.
	 * @param string $default_id Default id.
	 */
	public static function save_profiles( array $rows, $default_id ) {
		$profiles = array();
		foreach ( $rows as $row ) {
			if ( ! empty( $row['delete'] ) ) {
				continue;
			}
			$profile = self::sanitize_profile( $row );
			if ( '' === $profile['name'] ) {
				continue;
			}
			$profiles[] = $profile;
		}

		if ( empty( $profiles ) ) {
			$profiles = array( self::blank_profile( 'Custom', true ) );
		}

		$has_enabled = false;
		foreach ( $profiles as $profile ) {
			if ( ! empty( $profile['enabled'] ) ) {
				$has_enabled = true;
				break;
			}
		}
		if ( ! $has_enabled ) {
			$profiles[0]['enabled'] = true;
		}

		$default_id = sanitize_key( $default_id );
		$default_profile = self::find_profile_in_rows( $profiles, $default_id );
		if ( ! $default_profile || empty( $default_profile['enabled'] ) ) {
			$default_id = '';
			foreach ( $profiles as $profile ) {
				if ( ! empty( $profile['enabled'] ) ) {
					$default_id = $profile['id'];
					break;
				}
			}
		}

		FLCW_Rate_Store::update_non_autoload_option( 'flcw_payment_profiles', $profiles );
		FLCW_Rate_Store::update_non_autoload_option( 'flcw_default_profile_id', $default_id );
	}

	/**
	 * Default editable sample profiles.
	 *
	 * @return array
	 */
	private static function default_profiles() {
		return array(
			self::blank_profile( 'PayPal', true ),
			self::blank_profile( 'Stripe', true ),
			self::blank_profile( 'Wise', true ),
			self::blank_profile( 'Bank Transfer', true ),
			self::blank_profile( 'Custom', true ),
		);
	}

	/**
	 * Build blank profile.
	 *
	 * @param string $name Name.
	 * @param bool   $enabled Enabled.
	 * @return array
	 */
	private static function blank_profile( $name, $enabled ) {
		return array(
			'id'                   => sanitize_key( 'flcw_' . wp_generate_uuid4() ),
			'name'                 => $name,
			'enabled'              => (bool) $enabled,
			'gateway_fee_percent'  => 0,
			'gateway_fee_fixed'    => 0,
			'withdraw_fee_percent' => 0,
			'withdraw_fee_fixed'   => 0,
			'fx_spread_percent'    => 0,
			'other_loss_percent'   => 0,
			'notes'                => __( 'Sample editable profile. Enter fees based on your own account.', 'fx-loss-calculator' ),
		);
	}

	/**
	 * Public blank profile for admin forms.
	 *
	 * @return array
	 */
	public static function new_blank_profile() {
		return array(
			'id'                   => '',
			'name'                 => '',
			'enabled'              => true,
			'gateway_fee_percent'  => 0,
			'gateway_fee_fixed'    => 0,
			'withdraw_fee_percent' => 0,
			'withdraw_fee_fixed'   => 0,
			'fx_spread_percent'    => 0,
			'other_loss_percent'   => 0,
			'notes'                => '',
		);
	}

	/**
	 * Sanitize profile.
	 *
	 * @param array $row Row.
	 * @return array
	 */
	private static function sanitize_profile( array $row ) {
		$id = ! empty( $row['id'] ) ? sanitize_key( $row['id'] ) : sanitize_key( 'flcw_' . wp_generate_uuid4() );

		return array(
			'id'                   => $id,
			'name'                 => sanitize_text_field( $row['name'] ?? '' ),
			'enabled'              => ! empty( $row['enabled'] ),
			'gateway_fee_percent'  => self::sanitize_percent( $row['gateway_fee_percent'] ?? 0 ),
			'gateway_fee_fixed'    => self::sanitize_fixed( $row['gateway_fee_fixed'] ?? 0 ),
			'withdraw_fee_percent' => self::sanitize_percent( $row['withdraw_fee_percent'] ?? 0 ),
			'withdraw_fee_fixed'   => self::sanitize_fixed( $row['withdraw_fee_fixed'] ?? 0 ),
			'fx_spread_percent'    => self::sanitize_percent( $row['fx_spread_percent'] ?? 0 ),
			'other_loss_percent'   => self::sanitize_percent( $row['other_loss_percent'] ?? 0 ),
			'notes'                => sanitize_textarea_field( $row['notes'] ?? '' ),
		);
	}

	/**
	 * Sanitize percent.
	 *
	 * @param mixed $value Value.
	 * @return float
	 */
	private static function sanitize_percent( $value ) {
		$value = (float) $value;
		return max( 0, min( 100, $value ) );
	}

	/**
	 * Sanitize fixed fee.
	 *
	 * @param mixed $value Value.
	 * @return float
	 */
	private static function sanitize_fixed( $value ) {
		$value = (float) $value;
		return max( 0, $value );
	}

	/**
	 * Profile id exists.
	 *
	 * @param array  $profiles Profiles.
	 * @param string $id Id.
	 * @return bool
	 */
	private static function profile_id_exists( array $profiles, $id ) {
		foreach ( $profiles as $profile ) {
			if ( $id === $profile['id'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Find profile in submitted rows.
	 *
	 * @param array  $profiles Profiles.
	 * @param string $id Id.
	 * @return array|null
	 */
	private static function find_profile_in_rows( array $profiles, $id ) {
		foreach ( $profiles as $profile ) {
			if ( $id === $profile['id'] ) {
				return $profile;
			}
		}
		return null;
	}
}
