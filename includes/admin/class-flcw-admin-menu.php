<?php
/**
 * Admin menu.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Admin_Menu {
	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register' ), 60 );
	}

	/**
	 * Register menus.
	 */
	public function register() {
		$capability = FLCW_WooCommerce_Compat::admin_capability();

		add_menu_page(
			__( 'FX Loss Calculator', 'fx-loss-calculator' ),
			__( 'FX Loss Calculator', 'fx-loss-calculator' ),
			$capability,
			'flcw-dashboard',
			array( 'FLCW_Dashboard_Page', 'render' ),
			'dashicons-chart-line',
			56
		);

		add_submenu_page( 'flcw-dashboard', __( 'Dashboard', 'fx-loss-calculator' ), __( 'Dashboard', 'fx-loss-calculator' ), $capability, 'flcw-dashboard', array( 'FLCW_Dashboard_Page', 'render' ) );
		add_submenu_page( 'flcw-dashboard', __( 'Rate Service', 'fx-loss-calculator' ), __( 'Rate Service', 'fx-loss-calculator' ), $capability, 'flcw-rate-service', array( 'FLCW_Rate_Settings_Page', 'render' ) );
		add_submenu_page( 'flcw-dashboard', __( 'Payment Profiles', 'fx-loss-calculator' ), __( 'Payment Profiles', 'fx-loss-calculator' ), $capability, 'flcw-payment-profiles', array( 'FLCW_Payment_Profiles_Page', 'render' ) );
	}
}
