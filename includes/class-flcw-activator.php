<?php
/**
 * Activation tasks.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Activator {
	/**
	 * Activate plugin.
	 */
	public static function activate() {
		require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-rate-store.php';
		require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-payment-profile-repository.php';

		$current_base_url = get_option( 'flcw_rate_service_base_url', '' );
		if ( '' === trim( (string) $current_base_url ) ) {
			FLCW_Rate_Store::update_non_autoload_option( 'flcw_rate_service_base_url', FLCW_DEFAULT_RATE_SERVICE_BASE_URL );
		}

		require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-currency-calculator.php';
		$current_currency = get_option( 'flcw_calculation_currency', '' );
		if ( ! FLCW_Currency_Calculator::is_supported_currency( $current_currency ) ) {
			FLCW_Rate_Store::update_non_autoload_option( 'flcw_calculation_currency', FLCW_Currency_Calculator::get_calculation_currency() );
		}
		if ( ! FLCW_Currency_Calculator::is_supported_currency( get_option( 'flcw_target_currency', '' ) ) ) {
			FLCW_Rate_Store::update_non_autoload_option( 'flcw_target_currency', 'CNY' );
		}
		FLCW_Payment_Profile_Repository::ensure_defaults();

		if ( ! wp_next_scheduled( 'flcw_fetch_rates_hourly' ) ) {
			wp_schedule_event( time() + 60, 'hourly', 'flcw_fetch_rates_hourly' );
		}
		if ( ! wp_next_scheduled( 'flcw_refresh_dashboard_report_daily' ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'daily', 'flcw_refresh_dashboard_report_daily' );
		}
	}
}
