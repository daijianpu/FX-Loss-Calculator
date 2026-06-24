<?php
/**
 * Plugin Name: FX Loss Calculator
 * Plugin URI: https://eezz.net/projects/
 * Description: Estimate FX loss, payment fees, withdrawal costs, and target-currency payouts for store orders and product pricing.
 * Version: 1.3.0
 * Author: EEZZ.NET
 * Author URI: https://eezz.net/
 * Text Domain: fx-loss-calculator
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.9
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FLCW_VERSION', '1.3.0' );
define( 'FLCW_PLUGIN_FILE', __FILE__ );
define( 'FLCW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLCW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'FLCW_TEXT_DOMAIN', 'fx-loss-calculator' );
define( 'FLCW_RATE_BUNDLE_PATH', 'bundle/flcw-rates-v1.json' );
define( 'FLCW_DEFAULT_RATE_SERVICE_BASE_URL', 'https://api.840156.xyz/' );
define( 'FLCW_REQUIRED_SCHEMA', 'flcw-rates-bundle-v1' );
define( 'FLCW_CURRENCY_COUNT', 20 );
define( 'FLCW_EXCHANGE_RATE_DB_VERSION', '1.0' );

require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-exchange-rate-client.php';
require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-exchange-rate-repository.php';
require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-exchange-rate-sync.php';
require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-exchange-rate-chart-service.php';

require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-wc-compat.php';
FLCW_WooCommerce_Compat::declare_hpos_compatibility();

require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-activator.php';
require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-deactivator.php';

register_activation_hook( __FILE__, array( 'FLCW_Activator', 'activate' ) );
register_activation_hook( __FILE__, array( 'FLCW_Exchange_Rate_Repository', 'create_table' ) );
register_activation_hook( __FILE__, array( 'FLCW_Exchange_Rate_Sync', 'schedule_events' ) );
register_deactivation_hook( __FILE__, array( 'FLCW_Deactivator', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'FLCW_Exchange_Rate_Sync', 'clear_scheduled_events' ) );

require_once FLCW_PLUGIN_DIR . 'includes/class-flcw-plugin.php';

add_action(
	'plugins_loaded',
	static function () {
		$plugin = new FLCW_Plugin();
		$plugin->run();
	}
);

add_action( 'admin_init', array( 'FLCW_Exchange_Rate_Repository', 'maybe_upgrade' ) );
