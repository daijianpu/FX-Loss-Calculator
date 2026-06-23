<?php
/**
 * Admin notices.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Admin_Notices {
	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'admin_notices', array( $this, 'woocommerce_required' ) );
	}

	/**
	 * WooCommerce required notice.
	 */
	public function woocommerce_required() {
		if ( FLCW_WooCommerce_Compat::is_woocommerce_active() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'FX Loss Calculator is active, but WooCommerce is required for product, order and report features.', 'fx-loss-calculator' ) . '</p></div>';
	}
}

