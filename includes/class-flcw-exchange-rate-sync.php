<?php
/**
 * Exchange rate sync (cron) manager.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Exchange_Rate_Sync {
	/**
	 * Register cron schedules and hooks.
	 */
	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_monthly_schedule' ) );

		add_action( 'flcw_sync_hourly_exchange_rate', array( __CLASS__, 'sync_hourly_cron' ) );
		add_action( 'flcw_sync_daily_exchange_history', array( __CLASS__, 'sync_daily_history' ) );
		add_action( 'flcw_sync_monthly_exchange_history', array( __CLASS__, 'sync_monthly_history' ) );
		add_action( 'flcw_cleanup_exchange_rates', array( __CLASS__, 'cleanup' ) );
	}

	/**
	 * Add custom cron schedule for monthly.
	 *
	 * @param array $schedules Existing schedules.
	 * @return array
	 */
	public static function add_monthly_schedule( $schedules ) {
		$schedules['monthly'] = array(
			'interval' => 30 * DAY_IN_SECONDS,
			'display'  => __( 'Once Monthly', 'fx-loss-calculator' ),
		);
		return $schedules;
	}

	/**
	 * Schedule hooks on plugin activation.
	 */
	public static function schedule_events() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_monthly_schedule' ) );

		if ( ! wp_next_scheduled( 'flcw_sync_hourly_exchange_rate' ) ) {
			wp_schedule_event( time(), 'hourly', 'flcw_sync_hourly_exchange_rate' );
		}
		if ( ! wp_next_scheduled( 'flcw_sync_daily_exchange_history' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'flcw_sync_daily_exchange_history' );
		}
		if ( ! wp_next_scheduled( 'flcw_sync_monthly_exchange_history' ) ) {
			wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'monthly', 'flcw_sync_monthly_exchange_history' );
		}
		if ( ! wp_next_scheduled( 'flcw_cleanup_exchange_rates' ) ) {
			wp_schedule_event( time() + 3 * HOUR_IN_SECONDS, 'daily', 'flcw_cleanup_exchange_rates' );
		}
	}

	/**
	 * Clear scheduled hooks on deactivation.
	 */
	public static function clear_scheduled_events() {
		wp_clear_scheduled_hook( 'flcw_sync_hourly_exchange_rate' );
		wp_clear_scheduled_hook( 'flcw_sync_daily_exchange_history' );
		wp_clear_scheduled_hook( 'flcw_sync_monthly_exchange_history' );
		wp_clear_scheduled_hook( 'flcw_cleanup_exchange_rates' );

		delete_transient( 'flcw_exchange_rate_sync_hourly_lock' );
		delete_transient( 'flcw_exchange_rate_sync_hourly_history_lock' );
		delete_transient( 'flcw_exchange_rate_sync_daily_lock' );
		delete_transient( 'flcw_exchange_rate_sync_monthly_lock' );
	}

	/**
	 * Cron: sync hourly history + latest point.
	 */
	public static function sync_hourly_cron() {
		$history_result = self::sync_hourly_history();
		$latest_result  = self::sync_hourly();

		if ( ! is_wp_error( $history_result ) && ! is_wp_error( $latest_result ) ) {
			self::clear_error();
		}
	}

	/**
	 * Sync 24H bootstrap from dashboard.json chart24h.
	 *
	 * @return true|WP_Error
	 */
	public static function sync_hourly_history() {
		if ( get_transient( 'flcw_exchange_rate_sync_hourly_history_lock' ) ) {
			return new WP_Error( 'flcw_exchange_sync_locked', __( '24H history sync is already running. Please try again in a few minutes.', 'fx-loss-calculator' ) );
		}

		set_transient( 'flcw_exchange_rate_sync_hourly_history_lock', true, 10 * MINUTE_IN_SECONDS );

		$result = null;
		try {
			$rows = FLCW_Exchange_Rate_Client::get_dashboard_24h();
			if ( is_wp_error( $rows ) ) {
				self::record_error( $rows->get_error_message() );
				$result = $rows;
			} else {
				$upsert = FLCW_Exchange_Rate_Repository::bulk_upsert_rates( $rows );
				if ( $upsert['errors'] > 0 && 0 === $upsert['inserted'] ) {
					$err = new WP_Error( 'flcw_24h_upsert_failed', '24H history could not be saved.' );
					self::record_error( $err->get_error_message() );
					$result = $err;
				} else {
					$result = true;
				}
			}
		} finally {
			delete_transient( 'flcw_exchange_rate_sync_hourly_history_lock' );
		}

		return $result;
	}

	/**
	 * Sync hourly rate from remote.
	 *
	 * @return true|WP_Error
	 */
	public static function sync_hourly() {
		if ( get_transient( 'flcw_exchange_rate_sync_hourly_lock' ) ) {
			return new WP_Error( 'flcw_exchange_sync_locked', __( 'USD/CNY sync is already running. Please try again in a few minutes.', 'fx-loss-calculator' ) );
		}

		set_transient( 'flcw_exchange_rate_sync_hourly_lock', true, 10 * MINUTE_IN_SECONDS );

		$result = null;
		try {
			$data = FLCW_Exchange_Rate_Client::get_latest_rate();
			if ( is_wp_error( $data ) ) {
				self::record_error( $data->get_error_message() );
				$result = $data;
			} else {
				$row = array(
					'pair'               => $data['pair'],
					'granularity'        => 'hourly',
					'period_key'         => wp_date( 'Y-m-d-H' ),
					'rate'               => $data['rate'],
					'inverse_rate'       => $data['inverse_rate'],
					'source'             => $data['source'],
					'source_method'      => $data['source_method'],
					'remote_updated_at'  => $data['remote_updated_at'],
					'remote_updated_unix' => $data['remote_updated_unix'],
					'is_stale'           => $data['is_stale'],
				);

				$upsert = FLCW_Exchange_Rate_Repository::upsert_rate( $row );
				if ( is_wp_error( $upsert ) ) {
					self::record_error( $upsert->get_error_message() );
					$result = $upsert;
				} else {
					$result = true;
				}
			}
		} finally {
			delete_transient( 'flcw_exchange_rate_sync_hourly_lock' );
		}

		return $result;
	}

	/**
	 * Sync daily history from remote.
	 *
	 * @return true|WP_Error
	 */
	public static function sync_daily_history() {
		if ( get_transient( 'flcw_exchange_rate_sync_daily_lock' ) ) {
			return new WP_Error( 'flcw_exchange_sync_locked', __( 'USD/CNY sync is already running. Please try again in a few minutes.', 'fx-loss-calculator' ) );
		}

		set_transient( 'flcw_exchange_rate_sync_daily_lock', true, 10 * MINUTE_IN_SECONDS );

		$result = null;
		try {
			$history = FLCW_Exchange_Rate_Client::get_history();
			if ( is_wp_error( $history ) ) {
				self::record_error( $history->get_error_message() );
				$result = $history;
			} else {
				$rows = $history['daily'];
				if ( empty( $rows ) ) {
					$err = new WP_Error( 'flcw_no_daily_data', 'No daily history rows from remote.' );
					self::record_error( $err->get_error_message() );
					$result = $err;
				} else {
					$upsert = FLCW_Exchange_Rate_Repository::bulk_upsert_rates( $rows );
					if ( $upsert['errors'] > 0 && 0 === $upsert['inserted'] ) {
						$err = new WP_Error( 'flcw_bulk_upsert_failed', 'Daily history could not be saved.' );
						self::record_error( $err->get_error_message() );
						$result = $err;
					} else {
						$result = true;
					}
				}
			}
		} finally {
			delete_transient( 'flcw_exchange_rate_sync_daily_lock' );
		}

		return $result;
	}

	/**
	 * Sync monthly history from remote.
	 *
	 * @return true|WP_Error
	 */
	public static function sync_monthly_history() {
		if ( get_transient( 'flcw_exchange_rate_sync_monthly_lock' ) ) {
			return new WP_Error( 'flcw_exchange_sync_locked', __( 'USD/CNY sync is already running. Please try again in a few minutes.', 'fx-loss-calculator' ) );
		}

		set_transient( 'flcw_exchange_rate_sync_monthly_lock', true, 10 * MINUTE_IN_SECONDS );

		$result = null;
		try {
			$history = FLCW_Exchange_Rate_Client::get_history();
			if ( is_wp_error( $history ) ) {
				self::record_error( $history->get_error_message() );
				$result = $history;
			} else {
				$rows = $history['monthly'];
				if ( empty( $rows ) ) {
					$err = new WP_Error( 'flcw_no_monthly_data', 'No monthly history rows from remote.' );
					self::record_error( $err->get_error_message() );
					$result = $err;
				} else {
					$upsert = FLCW_Exchange_Rate_Repository::bulk_upsert_rates( $rows );
					if ( $upsert['errors'] > 0 && 0 === $upsert['inserted'] ) {
						$err = new WP_Error( 'flcw_bulk_upsert_failed', 'Monthly history could not be saved.' );
						self::record_error( $err->get_error_message() );
						$result = $err;
					} else {
						$result = true;
					}
				}
			}
		} finally {
			delete_transient( 'flcw_exchange_rate_sync_monthly_lock' );
		}

		return $result;
	}

	/**
	 * Sync both daily and monthly history.
	 *
	 * @return array{success: bool, partial: bool, errors: array}
	 */
	public static function sync_all_history() {
		$errors = array();

		$daily_result = self::sync_daily_history();
		if ( is_wp_error( $daily_result ) ) {
			$errors[] = 'daily';
		}

		$monthly_result = self::sync_monthly_history();
		if ( is_wp_error( $monthly_result ) ) {
			$errors[] = 'monthly';
		}

		$success = empty( $errors );
		$partial = ! $success && count( $errors ) < 2;

		return array(
			'success' => $success,
			'partial' => $partial,
			'errors'  => $errors,
		);
	}

	/**
	 * Cleanup old data.
	 */
	public static function cleanup() {
		FLCW_Exchange_Rate_Repository::cleanup_old_data();
	}

	/**
	 * Record sync error.
	 *
	 * @param string $message Error message.
	 */
	private static function record_error( $message ) {
		update_option( 'flcw_exchange_rate_last_error', sanitize_text_field( $message ) );
		update_option( 'flcw_exchange_rate_last_error_at', current_time( 'mysql' ) );
	}

	/**
	 * Clear the last chart sync error after a fully successful manual/cron sync.
	 */
	private static function clear_error() {
		delete_option( 'flcw_exchange_rate_last_error' );
		delete_option( 'flcw_exchange_rate_last_error_at' );
	}

	/**
	 * Handle manual sync POST action.
	 *
	 * @param string $type 'latest', 'history', or 'initialize'.
	 */
	public static function handle_manual_sync( $type ) {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'fx-loss-calculator' ) );
		}

		if ( 'latest' === $type ) {
			// Sync 24H history + latest point.
			$h24_result = self::sync_hourly_history();
			$lt_result  = self::sync_hourly();

			if ( is_wp_error( $h24_result ) && is_wp_error( $lt_result ) ) {
				$message = 'exchange_sync_failed';
			} elseif ( is_wp_error( $h24_result ) || is_wp_error( $lt_result ) ) {
				$message = 'exchange_synced_latest_partial';
			} else {
				self::clear_error();
				$message = 'exchange_synced_latest';
			}
		} elseif ( 'history' === $type ) {
			$sync_result = self::sync_all_history();
			if ( $sync_result['success'] ) {
				self::clear_error();
				$message = 'exchange_synced_history';
			} elseif ( $sync_result['partial'] ) {
				$message = 'exchange_synced_history_partial';
			} else {
				$message = 'exchange_sync_failed';
			}
		} elseif ( 'initialize' === $type ) {
			$h24_result  = self::sync_hourly_history();
			$lt_result   = self::sync_hourly();
			$hist_result = self::sync_all_history();

			$hist_all_ok = $hist_result['success'];

			if ( ! is_wp_error( $h24_result ) && ! is_wp_error( $lt_result ) && $hist_all_ok ) {
				self::clear_error();
				$message = 'exchange_charts_initialized';
			} elseif ( $hist_all_ok || $hist_result['partial'] || ! is_wp_error( $h24_result ) || ! is_wp_error( $lt_result ) ) {
				$message = 'exchange_charts_initialized_partial';
			} else {
				$message = 'exchange_sync_failed';
			}
		} else {
			$message = 'exchange_sync_failed';
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'flcw-rate-service',
					'flcw_message' => sanitize_key( $message ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Admin POST handler: sync 24H/latest.
	 */
	public static function handle_manual_sync_latest() {
		check_admin_referer( 'flcw_sync_exchange_latest' );
		self::handle_manual_sync( 'latest' );
	}

	/**
	 * Admin POST handler: sync history.
	 */
	public static function handle_manual_sync_history() {
		check_admin_referer( 'flcw_sync_exchange_history' );
		self::handle_manual_sync( 'history' );
	}

	/**
	 * Admin POST handler: initialize all charts.
	 */
	public static function handle_manual_sync_initialize() {
		check_admin_referer( 'flcw_sync_exchange_initialize' );
		self::handle_manual_sync( 'initialize' );
	}
}