<?php
/**
 * Main plugin bootstrap.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Plugin {
	/**
	 * Load files and attach hooks.
	 */
	public function run() {
		$this->load_dependencies();

		add_action( 'flcw_fetch_rates_hourly', array( 'FLCW_Rate_Client', 'fetch_and_store' ) );
		add_action( 'flcw_refresh_dashboard_report_daily', array( 'FLCW_Report_Service', 'generate_dashboard_cache' ) );
		( new FLCW_Admin_Bar() )->hooks();

		FLCW_Exchange_Rate_Sync::init();

		add_action( 'admin_post_flcw_sync_exchange_latest', array( 'FLCW_Exchange_Rate_Sync', 'handle_manual_sync_latest' ) );
		add_action( 'admin_post_flcw_sync_exchange_history', array( 'FLCW_Exchange_Rate_Sync', 'handle_manual_sync_history' ) );
		add_action( 'admin_post_flcw_sync_exchange_initialize', array( 'FLCW_Exchange_Rate_Sync', 'handle_manual_sync_initialize' ) );

		if ( is_admin() ) {
			( new FLCW_Admin_Notices() )->hooks();
			( new FLCW_Admin_Menu() )->hooks();
			( new FLCW_Admin_Assets() )->hooks();
			( new FLCW_Admin_Actions() )->hooks();

			if ( FLCW_WooCommerce_Compat::is_woocommerce_active() ) {
				( new FLCW_Product_Panel() )->hooks();
				( new FLCW_Order_Panel() )->hooks();
				( new FLCW_Order_List() )->hooks();
			}
		}
	}

	/**
	 * Load PHP classes.
	 */
	private function load_dependencies() {
		$files = array(
			'includes/class-flcw-rate-store.php',
			'includes/class-flcw-rate-validator.php',
			'includes/class-flcw-rate-client.php',
			'includes/class-flcw-currency-calculator.php',
			'includes/class-flcw-payment-profile-repository.php',
			'includes/class-flcw-payout-calculator.php',
			'includes/class-flcw-order-estimator.php',
			'includes/class-flcw-report-service.php',
			'includes/class-flcw-formatting.php',
			'includes/class-flcw-estimate-display.php',
			'includes/admin/class-flcw-admin-menu.php',
			'includes/admin/class-flcw-admin-bar.php',
			'includes/admin/class-flcw-admin-assets.php',
			'includes/admin/class-flcw-admin-notices.php',
			'includes/admin/class-flcw-admin-actions.php',
			'includes/admin/class-flcw-admin-resource-cards.php',
			'includes/admin/class-flcw-product-panel.php',
			'includes/admin/class-flcw-order-panel.php',
			'includes/admin/class-flcw-order-list.php',
			'includes/admin/pages/class-flcw-dashboard-page.php',
			'includes/admin/pages/class-flcw-rate-settings-page.php',
			'includes/admin/pages/class-flcw-payment-profiles-page.php',
		);

		foreach ( $files as $file ) {
			require_once FLCW_PLUGIN_DIR . $file;
		}
	}
}
