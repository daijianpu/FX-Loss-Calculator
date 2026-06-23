<?php
/**
 * Rate settings page.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Rate_Settings_Page {
	/**
	 * Render.
	 */
	public static function render() {
		$status               = FLCW_Rate_Store::get_status();
		$summary              = FLCW_Currency_Calculator::get_rate_summary();
		$calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		$target_currency      = FLCW_Currency_Calculator::get_target_currency();
		$store_currency       = FLCW_Currency_Calculator::get_woocommerce_store_currency();
		FLCW_Dashboard_Page::wrap_start( __( 'Rate Service', 'fx-loss-calculator' ) );
		FLCW_Dashboard_Page::message();
		echo '<div class="flcw-card">';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'flcw_save_rate_settings' );
		echo '<input type="hidden" name="action" value="flcw_save_rate_settings" />';
		echo '<table class="form-table"><tr><th><label for="flcw_rate_service_base_url">' . esc_html__( 'Official rate service domain', 'fx-loss-calculator' ) . '</label></th><td>';
		echo '<input type="url" class="regular-text" id="flcw_rate_service_base_url" name="flcw_rate_service_base_url" value="' . esc_attr( FLCW_Rate_Store::get_base_url() ) . '" />';
		echo '<p class="description">' . esc_html__( 'Please enter the official rate service base domain. The plugin will connect to the official rate bundle automatically. You do not need to enter the full file path.', 'fx-loss-calculator' ) . '</p>';
		echo '</td></tr></table>';
		echo '<table class="form-table"><tr><th><label for="flcw_calculation_currency">' . esc_html__( 'Calculation Currency', 'fx-loss-calculator' ) . '</label></th><td>';
		echo '<select id="flcw_calculation_currency" name="flcw_calculation_currency">';
		foreach ( FLCW_Currency_Calculator::currencies() as $code => $meta ) {
			echo '<option value="' . esc_attr( $code ) . '" ' . selected( $calculation_currency, $code, false ) . '>' . esc_html( $code . ' - ' . $meta['name'] ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'This is the currency used to interpret product prices, order amounts and fixed fees.', 'fx-loss-calculator' ) . '</p>';
		echo '<p><strong>' . esc_html__( 'WooCommerce Store Currency:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $store_currency ?: __( 'Not available', 'fx-loss-calculator' ) ) . '</p>';
		if ( $store_currency && ! FLCW_Currency_Calculator::is_supported_currency( $store_currency ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The WooCommerce store currency is not supported by the current fixed currency list. Please choose one supported calculation currency.', 'fx-loss-calculator' ) . '</p></div>';
		} elseif ( $store_currency && $store_currency !== $calculation_currency ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The selected calculation currency is different from the WooCommerce store currency. Make sure your product prices and fees should be interpreted as this currency.', 'fx-loss-calculator' ) . '</p></div>';
		}
		echo '</td></tr></table>';
		echo '<table class="form-table"><tr><th><label for="flcw_target_currency">' . esc_html__( 'Target Currency', 'fx-loss-calculator' ) . '</label></th><td>';
		echo '<select id="flcw_target_currency" name="flcw_target_currency">';
		foreach ( FLCW_Currency_Calculator::currencies() as $code => $meta ) {
			echo '<option value="' . esc_attr( $code ) . '" ' . selected( $target_currency, $code, false ) . '>' . esc_html( $code . ' - ' . $meta['name'] ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'This currency is used for payout estimates, reverse pricing, order estimates and dashboard reports.', 'fx-loss-calculator' ) . '</p>';
		echo '</td></tr></table>';
		submit_button( __( 'Save settings', 'fx-loss-calculator' ) );
		echo '</form>';
		echo '</div>';

		echo '<div class="flcw-card"><h2>' . esc_html__( 'Local rate status', 'fx-loss-calculator' ) . '</h2><div class="flcw-rate-status-grid"><div class="flcw-rate-status-meta">';
		echo '<p><strong>' . esc_html__( 'Last successful update:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $status['last_success_at'] ?: __( 'Never', 'fx-loss-calculator' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Rate bundle updated at:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $status['updated_at'] ?: __( 'Not available', 'fx-loss-calculator' ) ) . '</p>';
		if ( $status['last_error'] ) {
			echo '<p class="flcw-error">' . esc_html( $status['last_error'] ) . '</p>';
		}
		echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=flcw_refresh_rates' ), 'flcw_refresh_rates' ) ) . '">' . esc_html__( 'Refresh rate bundle now', 'fx-loss-calculator' ) . '</a></p>';
		echo '</div><div class="flcw-rate-hero">';
		if ( empty( $summary['live_ready'] ) ) {
			echo '<div class="flcw-rate-hero-main">' . esc_html__( 'Rate not ready', 'fx-loss-calculator' ) . '</div>';
		} else {
			echo '<div class="flcw-rate-hero-main">' . esc_html( sprintf( '1 %s ≈ %s %s', $summary['store_currency'], FLCW_Formatting::rate( $summary['live_rate'] ), $summary['target_currency'] ) ) . '</div>';
			if ( empty( $summary['net_ready'] ) ) {
				echo '<div class="flcw-rate-hero-sub">' . esc_html__( 'Net Rate: Not ready', 'fx-loss-calculator' ) . '</div>';
			} else {
				$rate_loss = max( 0, (float) $summary['live_rate'] - (float) $summary['net_rate'] );
				$loss_ratio = $summary['live_rate'] > 0 ? $rate_loss / $summary['live_rate'] * 100 : 0;
				echo '<div class="flcw-rate-hero-sub">' . esc_html( sprintf(
					/* translators: 1: store currency code, 2: net rate, 3: target currency code. */
					__( 'Net Rate: 1 %1$s ≈ %2$s %3$s', 'fx-loss-calculator' ),
					$summary['store_currency'],
					FLCW_Formatting::rate( $summary['net_rate'] ),
					$summary['target_currency']
				) ) . '</div>';
				echo '<div class="flcw-rate-hero-loss">' . esc_html( sprintf(
					/* translators: 1: rate loss amount, 2: target currency code, 3: store currency code. */
					__( 'Estimated rate loss: %1$s %2$s per 1 %3$s', 'fx-loss-calculator' ),
					FLCW_Formatting::rate( $rate_loss ),
					$summary['target_currency'],
					$summary['store_currency']
				) ) . '<br />' . esc_html( sprintf(
					/* translators: %s: estimated loss ratio percentage. */
					__( 'Estimated loss ratio: %s', 'fx-loss-calculator' ),
					FLCW_Formatting::percent( $loss_ratio )
				) ) . '</div>';
			}
		}
		echo '</div></div></div>';
		FLCW_Exchange_Rate_Chart_Service::render_rate_service_charts();
		FLCW_Dashboard_Page::wrap_end();
	}
}