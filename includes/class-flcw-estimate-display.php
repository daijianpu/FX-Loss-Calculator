<?php
/**
 * Shared payout estimate display helpers.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Estimate_Display {
	/**
	 * Build a payout summary for an order.
	 *
	 * @param WC_Order  $order Order.
	 * @param array|null $profile Optional profile.
	 * @return array|WP_Error
	 */
	public static function build_payout_summary_from_order( $order, $profile = null ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_total' ) || ! method_exists( $order, 'get_currency' ) ) {
			return new WP_Error( 'flcw_invalid_order', __( 'Order could not be loaded.', 'fx-loss-calculator' ) );
		}

		$calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		if ( strtoupper( (string) $order->get_currency() ) !== $calculation_currency ) {
			return new WP_Error( 'flcw_order_currency_mismatch', self::skipped_tooltip( $order->get_currency(), $calculation_currency ) );
		}

		$bundle  = FLCW_Rate_Store::get_bundle();
		$profile = $profile ?: FLCW_Payment_Profile_Repository::get_default_profile();
		if ( ! $bundle || ! $profile ) {
			return new WP_Error( 'flcw_estimate_not_ready', __( 'FX estimate is not ready.', 'fx-loss-calculator' ) );
		}

		return self::build_payout_summary(
			(float) $order->get_total(),
			$calculation_currency,
			FLCW_Currency_Calculator::get_target_currency(),
			$profile,
			$bundle,
			__( 'Order total', 'fx-loss-calculator' )
		);
	}

	/**
	 * Build a normalized payout summary.
	 *
	 * @param float  $amount Amount.
	 * @param string $calculation_currency Calculation currency.
	 * @param string $target_currency Target currency.
	 * @param array  $profile Profile.
	 * @param array  $bundle Rate bundle.
	 * @param string $amount_label Amount label.
	 * @return array|WP_Error
	 */
	public static function build_payout_summary( $amount, $calculation_currency, $target_currency, array $profile, array $bundle, $amount_label = '' ) {
		$rate = FLCW_Currency_Calculator::get_rate( $calculation_currency, $target_currency, $bundle );
		if ( is_wp_error( $rate ) ) {
			return $rate;
		}

		$estimate = FLCW_Payout_Calculator::estimate( $amount, $calculation_currency, $profile, $bundle, $target_currency );
		if ( is_wp_error( $estimate ) || ! is_array( $estimate ) || ! array_key_exists( 'final_target', $estimate ) ) {
			return is_wp_error( $estimate ) ? $estimate : new WP_Error( 'flcw_estimate_not_ready', __( 'FX estimate is not ready.', 'fx-loss-calculator' ) );
		}

		$gross_target  = (float) ( $estimate['gross_reference_target'] ?? ( (float) $amount * (float) $rate ) );
		$payout_target = max( 0, (float) $estimate['final_target'] );
		$loss_target   = max( 0, (float) ( $estimate['estimated_loss_target'] ?? ( $gross_target - $payout_target ) ) );
		$amount_label  = $amount_label ?: __( 'Amount', 'fx-loss-calculator' );

		$tooltip = implode(
			"\n",
			array(
				sprintf( '%1$s: %2$s %3$s', $amount_label, FLCW_Formatting::amount( $amount ), $calculation_currency ),
				/* translators: 1: calculation currency code, 2: exchange rate, 3: target currency code. */
				sprintf( __( 'Rate: 1 %1$s ≈ %2$s %3$s', 'fx-loss-calculator' ), $calculation_currency, FLCW_Formatting::rate( $rate ), $target_currency ),
				/* translators: 1: amount, 2: rate, 3: gross amount, 4: target currency code. */
				sprintf( __( 'Gross: %1$s × %2$s = %3$s %4$s', 'fx-loss-calculator' ), FLCW_Formatting::amount( $amount ), FLCW_Formatting::rate( $rate ), FLCW_Formatting::amount( $gross_target ), $target_currency ),
				/* translators: 1: loss amount, 2: target currency code. */
				sprintf( __( 'LOSS: %1$s %2$s', 'fx-loss-calculator' ), FLCW_Formatting::amount( $loss_target ), $target_currency ),
				/* translators: 1: gross amount, 2: loss amount, 3: payout amount, 4: target currency code. */
				sprintf( __( 'Payout: %1$s - %2$s = %3$s %4$s', 'fx-loss-calculator' ), FLCW_Formatting::amount( $gross_target ), FLCW_Formatting::amount( $loss_target ), FLCW_Formatting::amount( $payout_target ), $target_currency ),
			)
		);

		return array(
			'amount'               => (float) $amount,
			'calculation_currency' => $calculation_currency,
			'target_currency'      => $target_currency,
			'rate'                 => (float) $rate,
			'gross_target'         => $gross_target,
			'loss_target'          => $loss_target,
			'payout_target'        => $payout_target,
			'tooltip'              => $tooltip,
		);
	}

	/**
	 * Build a payout summary for one order line item.
	 *
	 * @param float      $item_total Line item total.
	 * @param string     $order_currency Order currency.
	 * @param array|null $profile Optional payment profile.
	 * @return array|WP_Error
	 */
	public static function build_item_payout_summary( $item_total, $order_currency = '', $profile = null ) {
		$amount = (float) $item_total;
		if ( $amount <= 0 ) {
			return new WP_Error( 'flcw_invalid_item_total', __( 'Item total must be greater than zero.', 'fx-loss-calculator' ) );
		}

		$calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		$target_currency      = FLCW_Currency_Calculator::get_target_currency();
		if ( strtoupper( sanitize_text_field( $order_currency ) ) !== $calculation_currency ) {
			return new WP_Error( 'flcw_order_currency_mismatch', __( 'Order currency is different from the selected calculation currency.', 'fx-loss-calculator' ) );
		}

		$bundle = FLCW_Rate_Store::get_bundle();
		if ( ! $bundle ) {
			return new WP_Error( 'flcw_rates_missing', __( 'FX estimate is not ready.', 'fx-loss-calculator' ) );
		}

		$profile = $profile ?: FLCW_Payment_Profile_Repository::get_default_profile();
		if ( ! $profile ) {
			return new WP_Error( 'flcw_profile_missing', __( 'FX estimate is not ready.', 'fx-loss-calculator' ) );
		}

		$summary = self::build_payout_summary( $amount, $calculation_currency, $target_currency, $profile, $bundle, __( 'Item total', 'fx-loss-calculator' ) );
		if ( is_wp_error( $summary ) ) {
			return $summary;
		}

		$summary['tooltip'] = implode(
			"\n",
			array(
				/* translators: 1: item total amount, 2: calculation currency code. */
				sprintf( __( 'Item total: %1$s %2$s', 'fx-loss-calculator' ), FLCW_Formatting::amount( $amount ), $calculation_currency ),
				/* translators: 1: calculation currency code, 2: exchange rate, 3: target currency code. */
				sprintf( __( 'Live rate: 1 %1$s ≈ %2$s %3$s', 'fx-loss-calculator' ), $calculation_currency, FLCW_Formatting::rate( $summary['rate'] ), $target_currency ),
				/* translators: 1: amount, 2: rate, 3: gross amount, 4: target currency code. */
				sprintf( __( 'Gross: %1$s × %2$s = %3$s %4$s', 'fx-loss-calculator' ), FLCW_Formatting::amount( $amount ), FLCW_Formatting::rate( $summary['rate'] ), FLCW_Formatting::amount( $summary['gross_target'] ), $target_currency ),
				/* translators: 1: loss amount, 2: target currency code. */
				sprintf( __( 'LOSS: %1$s %2$s', 'fx-loss-calculator' ), FLCW_Formatting::amount( $summary['loss_target'] ), $target_currency ),
				/* translators: 1: gross amount, 2: loss amount, 3: payout amount, 4: target currency code. */
				sprintf( __( 'Payout: %1$s - %2$s = %3$s %4$s', 'fx-loss-calculator' ), FLCW_Formatting::amount( $summary['gross_target'] ), FLCW_Formatting::amount( $summary['loss_target'] ), FLCW_Formatting::amount( $summary['payout_target'] ), $target_currency ),
			)
		);

		return $summary;
	}

	/**
	 * Render one order line item payout summary.
	 *
	 * @param array $summary Summary.
	 * @return string
	 */
	public static function render_item_payout_summary( array $summary ) {
		return '<div class="flcw-order-item-fx-estimate"><span class="flcw-estimate-payout">' .
			esc_html__( 'Payout', 'fx-loss-calculator' ) . ' ' .
			esc_html( FLCW_Formatting::amount( $summary['payout_target'] ) . ' ' . $summary['target_currency'] ) .
			'</span><span class="flcw-inline-loss"> · ' . esc_html__( 'LOSS', 'fx-loss-calculator' ) . ' ' .
			esc_html( FLCW_Formatting::amount( $summary['loss_target'] ) . ' ' . $summary['target_currency'] ) .
			'</span>' . self::info_tip( $summary['tooltip'] ) . '</div>';
	}

	/**
	 * Render summary for an order list total cell.
	 *
	 * @param array $summary Summary.
	 * @return string
	 */
	public static function render_order_list_summary( array $summary ) {
		return '<div class="flcw-order-list-estimate"><span class="flcw-estimate-payout">' .
			esc_html__( 'Payout:', 'fx-loss-calculator' ) . ' ' .
			esc_html( FLCW_Formatting::amount( $summary['payout_target'] ) . ' ' . $summary['target_currency'] ) .
			'</span><span class="flcw-inline-loss"> · ' . esc_html__( 'LOSS:', 'fx-loss-calculator' ) . ' ' .
			esc_html( FLCW_Formatting::amount( $summary['loss_target'] ) . ' ' . $summary['target_currency'] ) .
			'</span>' . self::info_tip( $summary['tooltip'] ) . '</div>';
	}

	/**
	 * Render summary for the order totals table.
	 *
	 * @param array $summary Summary.
	 * @return string
	 */
	public static function render_order_total_summary( array $summary ) {
		return '<span class="flcw-order-total-estimate"><span class="flcw-estimate-payout">' .
			esc_html__( 'Payout', 'fx-loss-calculator' ) . ' ' .
			esc_html( FLCW_Formatting::amount( $summary['payout_target'] ) . ' ' . $summary['target_currency'] ) .
			'</span><span class="flcw-inline-loss"> · ' . esc_html__( 'LOSS', 'fx-loss-calculator' ) . ' ' .
			esc_html( FLCW_Formatting::amount( $summary['loss_target'] ) . ' ' . $summary['target_currency'] ) .
			'</span>' . self::info_tip( $summary['tooltip'] ) . '</span>';
	}

	/**
	 * Render a skipped estimate notice.
	 *
	 * @param string $tooltip Tooltip.
	 * @return string
	 */
	public static function render_skipped( $tooltip ) {
		return '<span class="flcw-order-list-estimate">' . esc_html__( 'FX estimate skipped', 'fx-loss-calculator' ) . self::info_tip( $tooltip ) . '</span>';
	}

	/**
	 * Explain an order currency mismatch.
	 *
	 * @param string $order_currency Order currency.
	 * @param string $calculation_currency Calculation currency.
	 * @return string
	 */
	public static function skipped_tooltip( $order_currency, $calculation_currency ) {
		return sprintf(
			/* translators: 1: order currency code, 2: selected calculation currency code. */
			__( 'Order currency %1$s is different from the selected calculation currency %2$s.', 'fx-loss-calculator' ),
			strtoupper( sanitize_text_field( $order_currency ) ),
			strtoupper( sanitize_text_field( $calculation_currency ) )
		);
	}

	/**
	 * Render the information symbol.
	 *
	 * @param string $tooltip Tooltip.
	 * @return string
	 */
	private static function info_tip( $tooltip ) {
		return '<span class="dashicons dashicons-info flcw-info-tip" title="' . esc_attr( $tooltip ) . '" aria-label="' . esc_attr( $tooltip ) . '"></span>';
	}
}
