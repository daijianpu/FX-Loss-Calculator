<?php
/**
 * Rate bundle validator.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Rate_Validator {
	/**
	 * Required currencies.
	 *
	 * @return array
	 */
	public static function required_currencies() {
		return array( 'USD', 'EUR', 'CNY', 'JPY', 'GBP', 'AUD', 'CAD', 'CHF', 'HKD', 'SGD', 'NZD', 'SEK', 'NOK', 'DKK', 'KRW', 'INR', 'MXN', 'BRL', 'ZAR', 'THB' );
	}

	/**
	 * Validate bundle.
	 *
	 * @param mixed $bundle Decoded JSON.
	 * @return true|WP_Error
	 */
	public static function validate( $bundle ) {
		if ( ! is_array( $bundle ) ) {
			return new WP_Error( 'flcw_invalid_bundle', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		if ( true !== ( $bundle['ok'] ?? null ) ) {
			return new WP_Error( 'flcw_invalid_bundle', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		if ( FLCW_REQUIRED_SCHEMA !== ( $bundle['schema'] ?? '' ) ) {
			return new WP_Error( 'flcw_invalid_schema', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		if ( 'USD' !== ( $bundle['anchor'] ?? '' ) || 'CNY' !== ( $bundle['target_default'] ?? '' ) ) {
			return new WP_Error( 'flcw_invalid_anchor', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		if ( empty( $bundle['currencies'] ) || ! is_array( $bundle['currencies'] ) || empty( $bundle['rates'] ) || ! is_array( $bundle['rates'] ) ) {
			return new WP_Error( 'flcw_invalid_rates', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}

		$currencies = array_map( 'strtoupper', array_map( 'sanitize_text_field', $bundle['currencies'] ) );
		$required   = self::required_currencies();

		if ( (int) ( $bundle['currency_count'] ?? 0 ) !== FLCW_CURRENCY_COUNT || count( $currencies ) !== FLCW_CURRENCY_COUNT ) {
			return new WP_Error( 'flcw_invalid_count', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		foreach ( $required as $code ) {
			if ( ! in_array( $code, $currencies, true ) ) {
				return new WP_Error( 'flcw_missing_currency', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
			}
		}

		$rates = self::normalize_rates( $bundle['rates'] );
		foreach ( $required as $code ) {
			if ( ! array_key_exists( $code, $rates ) || ! is_numeric( $rates[ $code ] ) || (float) $rates[ $code ] <= 0 ) {
				return new WP_Error( 'flcw_missing_rate', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
			}
		}
		if ( abs( (float) $rates['USD'] - 1 ) >= 0.000001 ) {
			return new WP_Error( 'flcw_invalid_usd', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		if ( (float) $rates['CNY'] <= 1 || (float) $rates['CNY'] >= 20 ) {
			return new WP_Error( 'flcw_invalid_cny', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		if ( empty( $bundle['updated_at'] ) && empty( $bundle['updated_unix'] ) ) {
			return new WP_Error( 'flcw_missing_updated', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}
		if ( isset( $bundle['updated_unix'] ) && ( ! is_numeric( $bundle['updated_unix'] ) || (int) $bundle['updated_unix'] <= 0 ) ) {
			return new WP_Error( 'flcw_invalid_updated', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}

		return true;
	}

	/**
	 * Normalize rates map.
	 *
	 * @param array $rates Rates.
	 * @return array
	 */
	public static function normalize_rates( array $rates ) {
		$out = array();
		foreach ( $rates as $code => $value ) {
			$out[ strtoupper( sanitize_text_field( (string) $code ) ) ] = $value;
		}
		return $out;
	}
}

