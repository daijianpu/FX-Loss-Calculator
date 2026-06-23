<?php
/**
 * Order list payout estimates.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Order_List {
	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_legacy_order_column' ), 30, 2 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_hpos_order_column' ), 30, 2 );
	}

	/**
	 * Render legacy order list estimate.
	 *
	 * @param string $column Column.
	 * @param int    $post_id Order ID.
	 */
	public function render_legacy_order_column( $column, $post_id ) {
		if ( ! in_array( $column, array( 'order_total', 'total' ), true ) ) {
			return;
		}
		$this->render_for_order( function_exists( 'wc_get_order' ) ? wc_get_order( $post_id ) : null );
	}

	/**
	 * Render HPOS order list estimate.
	 *
	 * @param string $column Column.
	 * @param mixed  $order_or_id Order or ID.
	 */
	public function render_hpos_order_column( $column, $order_or_id ) {
		if ( ! in_array( $column, array( 'order_total', 'total' ), true ) ) {
			return;
		}
		$order = is_object( $order_or_id ) && method_exists( $order_or_id, 'get_total' )
			? $order_or_id
			: ( function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_or_id ) : null );
		$this->render_for_order( $order );
	}

	/**
	 * Render estimate for an order.
	 *
	 * @param mixed $order Order.
	 */
	private function render_for_order( $order ) {
		$summary = FLCW_Estimate_Display::build_payout_summary_from_order( $order );
		if ( is_wp_error( $summary ) ) {
			if ( 'flcw_order_currency_mismatch' === $summary->get_error_code() ) {
				echo wp_kses_post( FLCW_Estimate_Display::render_skipped( $summary->get_error_message() ) );
			}
			return;
		}
		echo wp_kses_post( FLCW_Estimate_Display::render_order_list_summary( $summary ) );
	}
}
