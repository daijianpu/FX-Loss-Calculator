<?php
/**
 * Formatting helpers.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Formatting {
	/**
	 * Format money.
	 *
	 * @param float  $amount Amount.
	 * @param string $currency Currency.
	 * @return string
	 */
	public static function money( $amount, $currency = '' ) {
		$currency = $currency ?: FLCW_Currency_Calculator::get_target_currency();
		$currency = strtoupper( sanitize_text_field( $currency ) );
		return esc_html( self::amount( $amount ) . ' ' . $currency );
	}

	/**
	 * Format an amount without a currency symbol.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	public static function amount( $amount ) {
		$formatted = number_format_i18n( (float) $amount, 2 );
		$formatted = preg_replace( '/([.,])00$/', '', $formatted );
		return preg_replace( '/([.,]\d)0$/', '$1', $formatted );
	}

	/**
	 * Format an exchange rate.
	 *
	 * @param float $rate Rate.
	 * @return string
	 */
	public static function rate( $rate ) {
		$rate = (float) $rate;
		$abs  = abs( $rate );

		if ( 0.0 === $abs ) {
			return esc_html( number_format_i18n( 0, 2 ) );
		} elseif ( $abs >= 1 ) {
			$decimals = 2;
		} elseif ( $abs >= 0.01 ) {
			$decimals = 4;
		} elseif ( $abs >= 0.0001 ) {
			$decimals = 6;
		} else {
			$decimals = 8;
		}

		$formatted = number_format_i18n( $rate, $decimals );
		if ( $abs < 1 ) {
			$formatted = preg_replace( '/([.,]\d*?[1-9])0+$/', '$1', $formatted );
			$formatted = preg_replace( '/([.,])0+$/', '', $formatted );
		}

		return esc_html( $formatted );
	}

	/**
	 * Format percent.
	 *
	 * @param float $value Value.
	 * @return string
	 */
	public static function percent( $value ) {
		return esc_html( number_format_i18n( (float) $value, 2 ) . '%' );
	}

	/**
	 * Estimate disclaimer.
	 *
	 * @return string
	 */
	public static function disclaimer() {
		return esc_html__( 'This plugin provides estimates only. It does not provide financial, accounting, tax or currency exchange advice. Actual payout may differ.', 'fx-loss-calculator' );
	}

	/**
	 * Render admin notice paragraph.
	 */
	public static function render_disclaimer() {
		echo '<p class="flcw-disclaimer">' . wp_kses_post( self::disclaimer() ) . '</p>';
	}
}
