<?php
/**
 * Currency calculations.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Currency_Calculator {
	/**
	 * Currency metadata.
	 *
	 * @return array
	 */
	public static function currencies() {
		return array(
			'USD' => array( 'name' => 'US Dollar', 'symbol' => 'USD' ),
			'EUR' => array( 'name' => 'Euro', 'symbol' => 'EUR' ),
			'CNY' => array( 'name' => 'Chinese Yuan', 'symbol' => 'CNY' ),
			'JPY' => array( 'name' => 'Japanese Yen', 'symbol' => 'JPY' ),
			'GBP' => array( 'name' => 'British Pound', 'symbol' => 'GBP' ),
			'AUD' => array( 'name' => 'Australian Dollar', 'symbol' => 'AUD' ),
			'CAD' => array( 'name' => 'Canadian Dollar', 'symbol' => 'CAD' ),
			'CHF' => array( 'name' => 'Swiss Franc', 'symbol' => 'CHF' ),
			'HKD' => array( 'name' => 'Hong Kong Dollar', 'symbol' => 'HKD' ),
			'SGD' => array( 'name' => 'Singapore Dollar', 'symbol' => 'SGD' ),
			'NZD' => array( 'name' => 'New Zealand Dollar', 'symbol' => 'NZD' ),
			'SEK' => array( 'name' => 'Swedish Krona', 'symbol' => 'SEK' ),
			'NOK' => array( 'name' => 'Norwegian Krone', 'symbol' => 'NOK' ),
			'DKK' => array( 'name' => 'Danish Krone', 'symbol' => 'DKK' ),
			'KRW' => array( 'name' => 'South Korean Won', 'symbol' => 'KRW' ),
			'INR' => array( 'name' => 'Indian Rupee', 'symbol' => 'INR' ),
			'MXN' => array( 'name' => 'Mexican Peso', 'symbol' => 'MXN' ),
			'BRL' => array( 'name' => 'Brazilian Real', 'symbol' => 'BRL' ),
			'ZAR' => array( 'name' => 'South African Rand', 'symbol' => 'ZAR' ),
			'THB' => array( 'name' => 'Thai Baht', 'symbol' => 'THB' ),
		);
	}

	/**
	 * Deprecated compatibility wrapper.
	 *
	 * @deprecated 1.0.0
	 * @return string
	 */
	public static function get_store_currency() {
		return self::get_calculation_currency();
	}

	/**
	 * Get the currency used for product prices and fixed fees.
	 *
	 * @return string
	 */
	public static function get_calculation_currency() {
		$saved = strtoupper( sanitize_text_field( get_option( 'flcw_calculation_currency', '' ) ) );
		if ( self::is_supported_currency( $saved ) ) {
			return $saved;
		}
		$store_currency = self::get_woocommerce_store_currency();
		return self::is_supported_currency( $store_currency ) ? $store_currency : 'USD';
	}

	/**
	 * Get configured payout target currency.
	 *
	 * @return string
	 */
	public static function get_target_currency() {
		$saved = strtoupper( sanitize_text_field( get_option( 'flcw_target_currency', '' ) ) );
		return self::is_supported_currency( $saved ) ? $saved : 'CNY';
	}

	/**
	 * Get WooCommerce store currency.
	 *
	 * @return string
	 */
	public static function get_woocommerce_store_currency() {
		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
		return strtoupper( sanitize_text_field( $currency ) );
	}

	/**
	 * Whether currency is supported.
	 *
	 * @param string $currency Currency.
	 * @return bool
	 */
	public static function is_supported_currency( $currency ) {
		return array_key_exists( strtoupper( sanitize_text_field( $currency ) ), self::currencies() );
	}

	/**
	 * Validate a calculation currency without saving.
	 *
	 * @param string $currency Currency code.
	 * @return string|WP_Error Uppercased currency on success, WP_Error on failure.
	 */
	public static function validate_calculation_currency( $currency ) {
		$currency = strtoupper( sanitize_text_field( $currency ) );
		if ( ! self::is_supported_currency( $currency ) ) {
			return new WP_Error( 'flcw_invalid_calculation_currency', __( 'Please select a supported calculation currency.', 'fx-loss-calculator' ) );
		}
		return $currency;
	}

	/**
	 * Validate a target currency without saving.
	 *
	 * @param string $currency Currency code.
	 * @return string|WP_Error Uppercased currency on success, WP_Error on failure.
	 */
	public static function validate_target_currency( $currency ) {
		$currency = strtoupper( sanitize_text_field( $currency ) );
		if ( ! self::is_supported_currency( $currency ) ) {
			return new WP_Error( 'flcw_invalid_target_currency', __( 'Please select a supported target currency.', 'fx-loss-calculator' ) );
		}
		return $currency;
	}

	/**
	 * Save calculation currency.
	 *
	 * @param string $currency Currency.
	 * @return true|WP_Error
	 */
	public static function save_calculation_currency( $currency ) {
		$currency = strtoupper( sanitize_text_field( $currency ) );
		if ( ! self::is_supported_currency( $currency ) ) {
			return new WP_Error( 'flcw_invalid_calculation_currency', __( 'Please select a supported calculation currency.', 'fx-loss-calculator' ) );
		}
		FLCW_Rate_Store::update_non_autoload_option( 'flcw_calculation_currency', $currency );
		return true;
	}

	/**
	 * Save target currency.
	 *
	 * @param string $currency Currency.
	 * @return true|WP_Error
	 */
	public static function save_target_currency( $currency ) {
		$currency = strtoupper( sanitize_text_field( $currency ) );
		if ( ! self::is_supported_currency( $currency ) ) {
			return new WP_Error( 'flcw_invalid_target_currency', __( 'Please select a supported target currency.', 'fx-loss-calculator' ) );
		}
		FLCW_Rate_Store::update_non_autoload_option( 'flcw_target_currency', $currency );
		return true;
	}

	/**
	 * Currency exists in bundle.
	 *
	 * @param string $currency Currency.
	 * @param array  $bundle Bundle.
	 * @return bool
	 */
	public static function has_currency( $currency, $bundle ) {
		$rates    = self::rates_from_bundle( $bundle );
		$currency = strtoupper( sanitize_text_field( $currency ) );
		return isset( $rates[ $currency ] ) && (float) $rates[ $currency ] > 0;
	}

	/**
	 * Get exchange rate.
	 *
	 * @param string $from From.
	 * @param string $to To.
	 * @param array  $bundle Bundle.
	 * @return float|WP_Error
	 */
	public static function get_rate( $from, $to, $bundle ) {
		$from  = strtoupper( sanitize_text_field( $from ) );
		$to    = strtoupper( sanitize_text_field( $to ) );
		$rates = self::rates_from_bundle( $bundle );
		if ( empty( $rates[ $from ] ) || empty( $rates[ $to ] ) ) {
			return new WP_Error( 'flcw_unsupported_currency', __( 'This currency is not supported by the current rate bundle.', 'fx-loss-calculator' ) );
		}
		return (float) $rates[ $to ] / (float) $rates[ $from ];
	}

	/**
	 * Get the live and estimated net rate summary.
	 *
	 * @return array
	 */
	public static function get_rate_summary() {
		$bundle          = FLCW_Rate_Store::get_bundle();
		$store_currency  = self::get_calculation_currency();
		$target_currency = self::get_target_currency();
		$summary         = array(
			'ready'            => false,
			'live_ready'       => false,
			'net_ready'        => false,
			'store_currency'   => $store_currency,
			'target_currency'  => $target_currency,
			'live_rate'        => 0,
			'net_rate'         => 0,
			'reference_amount' => 100,
			'profile_name'     => '',
		);

		if ( ! $bundle ) {
			return $summary;
		}

		$live_rate = self::get_rate( $store_currency, $target_currency, $bundle );
		if ( is_wp_error( $live_rate ) || $live_rate <= 0 ) {
			return $summary;
		}

		$summary['ready']      = true;
		$summary['live_ready'] = true;
		$summary['live_rate']  = (float) $live_rate;

		$reference_amount = (float) apply_filters( 'flcw_admin_bar_reference_amount', 100 );
		if ( $reference_amount <= 0 ) {
			$reference_amount = 100;
		}
		$summary['reference_amount'] = $reference_amount;

		$profile = FLCW_Payment_Profile_Repository::get_default_profile();
		if ( ! $profile ) {
			return $summary;
		}
		$summary['profile_name'] = $profile['name'] ?? '';

		$estimate = FLCW_Payout_Calculator::estimate( $reference_amount, $store_currency, $profile, $bundle, $target_currency );
		if ( is_wp_error( $estimate ) || ! is_array( $estimate ) || ! array_key_exists( 'final_target', $estimate ) ) {
			return $summary;
		}

		$summary['net_ready'] = true;
		$summary['net_rate']  = max( 0, (float) $estimate['final_target'] ) / $reference_amount;
		return $summary;
	}

	/**
	 * Convert amount.
	 *
	 * @param float  $amount Amount.
	 * @param string $from From.
	 * @param string $to To.
	 * @param array  $bundle Bundle.
	 * @return float|WP_Error
	 */
	public static function convert( $amount, $from, $to, $bundle ) {
		$rate = self::get_rate( $from, $to, $bundle );
		return is_wp_error( $rate ) ? $rate : (float) $amount * $rate;
	}

	/**
	 * Extract normalized rates.
	 *
	 * @param array|null $bundle Bundle.
	 * @return array
	 */
	public static function rates_from_bundle( $bundle ) {
		if ( ! is_array( $bundle ) || empty( $bundle['rates'] ) || ! is_array( $bundle['rates'] ) ) {
			return array();
		}
		return FLCW_Rate_Validator::normalize_rates( $bundle['rates'] );
	}
}
