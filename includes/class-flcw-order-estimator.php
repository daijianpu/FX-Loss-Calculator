<?php
/**
 * Order estimate facade.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Order_Estimator {
	/**
	 * Estimate an order payout.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $profile Payment profile.
	 * @return array|WP_Error
	 */
	public static function estimate_order( $order, array $profile ) {
		$bundle = FLCW_Rate_Store::get_bundle();
		if ( ! $bundle ) {
			return new WP_Error( 'flcw_no_rates', __( 'Please refresh the rate bundle before calculating.', 'fx-loss-calculator' ) );
		}
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_total' ) ) {
			return new WP_Error( 'flcw_invalid_order', __( 'Order could not be loaded.', 'fx-loss-calculator' ) );
		}

		$calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		if ( method_exists( $order, 'get_currency' ) && $order->get_currency() !== $calculation_currency ) {
			return new WP_Error( 'flcw_order_currency_mismatch', __( 'This order currency is different from the selected calculation currency. Version 1 only estimates orders that match the selected calculation currency.', 'fx-loss-calculator' ) );
		}

		return FLCW_Payout_Calculator::estimate( (float) $order->get_total(), $calculation_currency, $profile, $bundle, FLCW_Currency_Calculator::get_target_currency() );
	}
}
