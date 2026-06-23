<?php
/**
 * Cached dashboard report service.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Report_Service {
	const CACHE_OPTION = 'flcw_dashboard_report_cache';

	/**
	 * Dashboard periods in days.
	 *
	 * @return array
	 */
	public static function dashboard_periods() {
		return array( 7, 30, 60, 180, 360 );
	}

	/**
	 * Get cached dashboard report.
	 *
	 * @return array|null
	 */
	public static function get_dashboard_cache() {
		$cache = get_option( self::CACHE_OPTION, null );
		return is_array( $cache ) ? $cache : null;
	}

	/**
	 * Clear cached dashboard report.
	 */
	public static function clear_dashboard_cache() {
		delete_option( self::CACHE_OPTION );
		delete_option( 'flcw_dashboard_report_updated_at' );
	}

	/**
	 * Generate and store dashboard report.
	 *
	 * @return array|WP_Error
	 */
	public static function generate_dashboard_cache() {
		$summary = self::build_dashboard_summary();
		if ( is_wp_error( $summary ) ) {
			return $summary;
		}
		FLCW_Rate_Store::update_non_autoload_option( self::CACHE_OPTION, $summary );
		FLCW_Rate_Store::update_non_autoload_option( 'flcw_dashboard_report_updated_at', $summary['generated_at'] );
		return $summary;
	}

	/**
	 * Build summaries for recent periods with one order query.
	 *
	 * @return array|WP_Error
	 */
	public static function build_dashboard_summary() {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return new WP_Error( 'flcw_wc_required', __( 'WooCommerce is required for dashboard reports.', 'fx-loss-calculator' ) );
		}

		$bundle  = FLCW_Rate_Store::get_bundle();
		$profile = FLCW_Payment_Profile_Repository::get_default_profile();
		if ( ! $bundle ) {
			return new WP_Error( 'flcw_no_rates', __( 'Please refresh the rate bundle first.', 'fx-loss-calculator' ) );
		}
		if ( ! $profile ) {
			return new WP_Error( 'flcw_no_profile', __( 'Please configure a payment profile first.', 'fx-loss-calculator' ) );
		}

		$store_currency  = FLCW_Currency_Calculator::get_calculation_currency();
		$target_currency = FLCW_Currency_Calculator::get_target_currency();
		$rate            = FLCW_Currency_Calculator::get_rate( $target_currency, $store_currency, $bundle );
		if ( is_wp_error( $rate ) ) {
			return $rate;
		}

		$periods = array();
		foreach ( self::dashboard_periods() as $days ) {
			$periods[ $days ] = array(
				'label'            => sprintf(
					/* translators: %d: number of days. */
					__( 'Last %d days', 'fx-loss-calculator' ),
					$days
				),
				'orders_count'     => 0,
				'store_sales'      => 0,
				'converted_sales'  => 0,
				'estimated_loss'   => 0,
				'estimated_payout' => 0,
			);
		}

		$now      = time();
		$orders   = wc_get_orders(
			array(
				'limit'        => 5001,
				'status'       => array( 'processing', 'completed' ),
				'orderby'      => 'date',
				'order'        => 'DESC',
				'date_created' => '>=' . ( $now - 360 * DAY_IN_SECONDS ),
				'return'       => 'objects',
			)
		);
		$warnings = array();
		if ( count( $orders ) > 5000 ) {
			$orders = array_slice( $orders, 0, 5000 );
			$warnings[] = __( 'Report is limited to the latest 5000 matching orders.', 'fx-loss-calculator' );
		}

		$skipped = 0;
		foreach ( $orders as $order ) {
			if ( $order->get_currency() !== $store_currency ) {
				$skipped++;
				continue;
			}
			$created = $order->get_date_created();
			if ( ! $created ) {
				continue;
			}
			$age_days = ( $now - $created->getTimestamp() ) / DAY_IN_SECONDS;
			$estimate = FLCW_Payout_Calculator::estimate( (float) $order->get_total(), $store_currency, $profile, $bundle, $target_currency );
			if ( is_wp_error( $estimate ) || empty( $estimate ) ) {
				continue;
			}

			foreach ( self::dashboard_periods() as $days ) {
				if ( $age_days > $days ) {
					continue;
				}
				$periods[ $days ]['orders_count']++;
				$periods[ $days ]['store_sales']      += (float) $order->get_total();
				$periods[ $days ]['converted_sales']  += $estimate['gross_reference_target'];
				$periods[ $days ]['estimated_loss']   += $estimate['estimated_loss_target'];
				$periods[ $days ]['estimated_payout'] += $estimate['final_target'];
			}
		}

		return array(
			'generated_at'         => current_time( 'mysql' ),
			'store_currency'       => $store_currency,
			'target_currency'      => $target_currency,
			'rate_target_to_store' => (float) $rate,
			'profile_id'           => $profile['id'] ?? '',
			'profile_name'         => $profile['name'] ?? '',
			'statuses'             => array( 'processing', 'completed' ),
			'periods'              => $periods,
			'skipped_orders_count' => $skipped,
			'warnings'             => $warnings,
		);
	}
}
