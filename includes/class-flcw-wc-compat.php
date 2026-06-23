<?php
/**
 * WooCommerce compatibility helpers.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_WooCommerce_Compat {
	/**
	 * Declare HPOS compatibility.
	 */
	public static function declare_hpos_compatibility() {
		add_action(
			'before_woocommerce_init',
			static function () {
				if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', FLCW_PLUGIN_FILE, true );
				}
			}
		);
	}

	/**
	 * Whether WooCommerce is active enough for runtime features.
	 */
	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_order' );
	}

	/**
	 * Capability for plugin admin pages.
	 *
	 * When WooCommerce is active, shop managers should be able to use the plugin.
	 * When WooCommerce is inactive, fall back to manage_options so administrators
	 * can still open Rate Service and see the WooCommerce-required notice.
	 *
	 * @return string
	 */
	public static function admin_capability() {
		return self::is_woocommerce_active() ? 'manage_woocommerce' : 'manage_options';
	}
}

