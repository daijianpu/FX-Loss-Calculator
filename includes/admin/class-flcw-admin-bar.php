<?php
/**
 * Admin bar rate summary.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Admin_Bar {
	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'admin_bar_menu', array( $this, 'add_rate_node' ), 100 );
	}

	/**
	 * Add the global rate summary node.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar.
	 */
	public function add_rate_node( $wp_admin_bar ) {
		if ( ! is_admin_bar_showing() || ! current_user_can( FLCW_WooCommerce_Compat::admin_capability() ) ) {
			return;
		}

		$summary = FLCW_Currency_Calculator::get_rate_summary();
		$meta_title = empty( $summary['live_ready'] )
			? __( 'Open FX Loss Calculator rate settings.', 'fx-loss-calculator' )
			: sprintf(
				/* translators: 1: reference amount, 2: store currency code. */
				__( 'Net Rate is estimated using the default payout profile and a %1$s %2$s reference amount.', 'fx-loss-calculator' ),
				FLCW_Formatting::amount( $summary['reference_amount'] ?? 100 ),
				$summary['store_currency'] ?? FLCW_Currency_Calculator::get_calculation_currency()
			);
		if ( empty( $summary['live_ready'] ) ) {
			$title = __( "\xF0\x9F\xAA\x99 FX Rate: Not ready", 'fx-loss-calculator' );
		} elseif ( empty( $summary['net_ready'] ) ) {
			$title = sprintf(
				/* translators: 1: store currency code, 2: live rate, 3: target currency code. */
				__( "\xF0\x9F\xAA\x99 Live Rate: 1 %1\$s \xE2\x89\x88%2\$s %3\$s   \xF0\x9F\xAA\x99 Net Rate: Not ready", 'fx-loss-calculator' ),
				$summary['store_currency'],
				FLCW_Formatting::rate( $summary['live_rate'] ),
				$summary['target_currency']
			);
		} else {
			$title = sprintf(
				/* translators: 1: store currency code, 2: live rate, 3: target currency code, 4: net rate. */
				__( "\xF0\x9F\xAA\x99 Live Rate: 1 %1\$s \xE2\x89\x88%2\$s %3\$s   \xF0\x9F\xAA\x99 Net Rate: 1 %1\$s \xE2\x89\x88%4\$s %3\$s", 'fx-loss-calculator' ),
				$summary['store_currency'],
				FLCW_Formatting::rate( $summary['live_rate'] ),
				$summary['target_currency'],
				FLCW_Formatting::rate( $summary['net_rate'] )
			);
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'flcw-rate-summary',
				'title' => esc_html( $title ),
				'href'  => admin_url( 'admin.php?page=flcw-rate-service' ),
				'meta'  => array(
					'class' => 'flcw-admin-bar-rate-summary',
					'title' => $meta_title,
				),
			)
		);
	}
}