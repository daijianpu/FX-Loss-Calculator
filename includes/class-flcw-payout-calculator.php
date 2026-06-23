<?php
/**
 * Payout estimate and reverse pricing.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Payout_Calculator {
	/**
	 * Estimate payout.
	 *
	 * @param float  $gross_store_amount Gross amount.
	 * @param string $store_currency Store/order currency.
	 * @param array  $payment_profile Profile.
	 * @param array  $rates_bundle Rates.
	 * @param string $target_currency Target currency.
	 * @return array|WP_Error
	 */
	public static function estimate( $gross_store_amount, $store_currency, array $payment_profile, array $rates_bundle, $target_currency = 'CNY' ) {
		$gross_store = (float) $gross_store_amount;
		if ( $gross_store <= 0 ) {
			return array();
		}

		$warnings = array();
		$gateway_fee_store = $gross_store * self::pct( $payment_profile, 'gateway_fee_percent' ) / 100 + self::num( $payment_profile, 'gateway_fee_fixed' );
		$after_gateway_store = $gross_store - $gateway_fee_store;
		if ( $after_gateway_store < 0 ) {
			$after_gateway_store = 0;
			$warnings[] = __( 'Fee exceeds gross amount.', 'fx-loss-calculator' );
		}

		$withdraw_fee_store = $after_gateway_store * self::pct( $payment_profile, 'withdraw_fee_percent' ) / 100 + self::num( $payment_profile, 'withdraw_fee_fixed' );
		$after_withdraw_store = $after_gateway_store - $withdraw_fee_store;
		if ( $after_withdraw_store < 0 ) {
			$after_withdraw_store = 0;
			$warnings[] = __( 'Fee exceeds gross amount.', 'fx-loss-calculator' );
		}

		$reference_target = FLCW_Currency_Calculator::convert( $after_withdraw_store, $store_currency, $target_currency, $rates_bundle );
		if ( is_wp_error( $reference_target ) ) {
			return $reference_target;
		}
		$gross_reference_target = FLCW_Currency_Calculator::convert( $gross_store, $store_currency, $target_currency, $rates_bundle );
		if ( is_wp_error( $gross_reference_target ) ) {
			return $gross_reference_target;
		}

		$after_fx_spread_target = $reference_target * ( 1 - self::pct( $payment_profile, 'fx_spread_percent' ) / 100 );
		$fx_spread_loss_target  = $reference_target - $after_fx_spread_target;
		$final_target           = $after_fx_spread_target * ( 1 - self::pct( $payment_profile, 'other_loss_percent' ) / 100 );
		$other_loss_target      = $after_fx_spread_target - $final_target;
		$estimated_loss_target  = $gross_reference_target - $final_target;

		return array(
			'gross_store'             => $gross_store,
			'gross_reference_target'  => $gross_reference_target,
			'gateway_fee_store'       => $gateway_fee_store,
			'withdraw_fee_store'      => $withdraw_fee_store,
			'reference_target'        => $reference_target,
			'fx_spread_loss_target'   => $fx_spread_loss_target,
			'other_loss_target'       => $other_loss_target,
			'final_target'            => max( 0, $final_target ),
			'estimated_loss_target'   => $estimated_loss_target,
			'target_currency'         => strtoupper( sanitize_text_field( $target_currency ) ),
			'gross_reference_cny'     => $gross_reference_target,
			'reference_cny'           => $reference_target,
			'fx_spread_loss_cny'      => $fx_spread_loss_target,
			'other_loss_cny'          => $other_loss_target,
			'final_cny'               => max( 0, $final_target ),
			'estimated_loss_cny'      => $estimated_loss_target,
			'effective_loss_percent'  => $gross_reference_target > 0 ? ( $estimated_loss_target / $gross_reference_target * 100 ) : 0,
			'warnings'                => $warnings,
		);
	}

	/**
	 * Reverse target payout into recommended gross store price.
	 *
	 * @param float  $target_final_amount Target final amount.
	 * @param string $store_currency Store currency.
	 * @param array  $payment_profile Profile.
	 * @param array  $rates_bundle Rates.
	 * @param string $rounding_mode Mode.
	 * @param string $target_currency Target currency.
	 * @return array|WP_Error
	 */
	public static function reverse_price( $target_final_amount, $store_currency, array $payment_profile, array $rates_bundle, $rounding_mode = 'round_exact', $target_currency = 'CNY' ) {
		$target_final_amount = (float) $target_final_amount;
		if ( $target_final_amount <= 0 ) {
			return new WP_Error( 'flcw_invalid_target', __( 'Target payout must be greater than zero.', 'fx-loss-calculator' ) );
		}

		$loss_denominator = ( 1 - self::pct( $payment_profile, 'fx_spread_percent' ) / 100 ) * ( 1 - self::pct( $payment_profile, 'other_loss_percent' ) / 100 );
		if ( $loss_denominator <= 0 ) {
			return new WP_Error( 'flcw_invalid_denominator', __( 'The percentage fees are too high to reverse calculate.', 'fx-loss-calculator' ) );
		}

		$required_reference_target = $target_final_amount / $loss_denominator;
		$required_after_withdraw_store = FLCW_Currency_Calculator::convert( $required_reference_target, $target_currency, $store_currency, $rates_bundle );
		if ( is_wp_error( $required_after_withdraw_store ) ) {
			return $required_after_withdraw_store;
		}

		$withdraw_denominator = 1 - self::pct( $payment_profile, 'withdraw_fee_percent' ) / 100;
		$gateway_denominator  = 1 - self::pct( $payment_profile, 'gateway_fee_percent' ) / 100;
		if ( $withdraw_denominator <= 0 || $gateway_denominator <= 0 ) {
			return new WP_Error( 'flcw_invalid_denominator', __( 'The percentage fees are too high to reverse calculate.', 'fx-loss-calculator' ) );
		}

		$required_after_gateway_store = ( $required_after_withdraw_store + self::num( $payment_profile, 'withdraw_fee_fixed' ) ) / $withdraw_denominator;
		$required_gross_store        = ( $required_after_gateway_store + self::num( $payment_profile, 'gateway_fee_fixed' ) ) / $gateway_denominator;
		$required_gross_store        = max( 0, $required_gross_store );

		return array(
			'required_gross_store_exact' => $required_gross_store,
			'recommended_price'          => self::round_price( $required_gross_store, $rounding_mode ),
			'rounding_mode'              => sanitize_key( $rounding_mode ),
			'target_final_amount'        => $target_final_amount,
			'target_final_cny'           => $target_final_amount,
			'target_currency'            => strtoupper( sanitize_text_field( $target_currency ) ),
			'profile_id'                 => $payment_profile['id'] ?? '',
			'store_currency'             => strtoupper( sanitize_text_field( $store_currency ) ),
			'warnings'                   => array(),
		);
	}

	/**
	 * Round price.
	 *
	 * @param float  $price Price.
	 * @param string $mode Mode.
	 * @return float
	 */
	public static function round_price( $price, $mode ) {
		$price = (float) $price;
		switch ( sanitize_key( $mode ) ) {
			case 'round_cent':
				return ceil( $price * 100 ) / 100;
			case 'round_10_cent':
				return ceil( $price * 10 ) / 10;
			case 'round_1':
				return ceil( $price );
			case 'round_5':
				return ceil( $price / 5 ) * 5;
			case 'round_99':
				$floor = floor( $price );
				$candidate = $floor + 0.99;
				if ( $candidate + 0.000001 < $price ) {
					$candidate = $floor + 1 + 0.99;
				}
				return round( $candidate, 2 );
			case 'round_exact':
			default:
				return round( $price, 2 );
		}
	}

	/**
	 * Numeric field.
	 *
	 * @param array  $profile Profile.
	 * @param string $key Key.
	 * @return float
	 */
	private static function num( array $profile, $key ) {
		return max( 0, (float) ( $profile[ $key ] ?? 0 ) );
	}

	/**
	 * Percent field.
	 *
	 * @param array  $profile Profile.
	 * @param string $key Key.
	 * @return float
	 */
	private static function pct( array $profile, $key ) {
		return max( 0, min( 100, (float) ( $profile[ $key ] ?? 0 ) ) );
	}
}
