<?php
/**
 * Uninstall cleanup.
 *
 * @package FLCW
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$flcw_options = array(
	'flcw_rate_service_base_url',
	'flcw_calculation_currency',
	'flcw_target_currency',
	'flcw_rates_bundle',
	'flcw_rates_updated_at',
	'flcw_rates_last_success_at',
	'flcw_rates_last_success_ts',
	'flcw_rates_data_service',
	'flcw_rates_last_error',
	'flcw_rates_last_error_at',
	'flcw_payment_profiles',
	'flcw_default_profile_id',
	'flcw_dashboard_report_cache',
	'flcw_dashboard_report_updated_at',
	'flcw_settings',
	'flcw_exchange_rate_db_version',
	'flcw_exchange_rate_last_error',
	'flcw_exchange_rate_last_error_at',
);

foreach ( $flcw_options as $flcw_option ) {
	delete_option( $flcw_option );
}

wp_clear_scheduled_hook( 'flcw_fetch_rates_hourly' );
wp_clear_scheduled_hook( 'flcw_refresh_dashboard_report_daily' );
wp_clear_scheduled_hook( 'flcw_sync_hourly_exchange_rate' );
wp_clear_scheduled_hook( 'flcw_sync_daily_exchange_history' );
wp_clear_scheduled_hook( 'flcw_sync_monthly_exchange_history' );
wp_clear_scheduled_hook( 'flcw_cleanup_exchange_rates' );

delete_transient( 'flcw_rate_fetch_lock' );
delete_transient( 'flcw_exchange_rate_sync_hourly_lock' );
delete_transient( 'flcw_exchange_rate_sync_hourly_history_lock' );
delete_transient( 'flcw_exchange_rate_sync_daily_lock' );
delete_transient( 'flcw_exchange_rate_sync_monthly_lock' );
