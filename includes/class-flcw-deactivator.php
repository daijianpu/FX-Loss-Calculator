<?php
/**
 * Deactivation tasks.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Deactivator {
	/**
	 * Deactivate plugin.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'flcw_fetch_rates_hourly' );
		wp_clear_scheduled_hook( 'flcw_refresh_dashboard_report_daily' );
		delete_transient( 'flcw_rate_fetch_lock' );
	}
}
