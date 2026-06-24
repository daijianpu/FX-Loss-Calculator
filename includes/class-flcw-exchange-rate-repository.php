<?php
/**
 * Exchange rate repository.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Exchange_Rate_Repository {
	const CACHE_GROUP = 'flcw_exchange_rates';

	/**
	 * Table name with prefix.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'flcw_exchange_rates';
	}


	/**
	 * Build a cache key with versioning.
	 *
	 * @param string $prefix Key prefix.
	 * @param array  $parts  Parts to hash.
	 * @return string
	 */
	private static function cache_key( $prefix, array $parts = array() ) {
		$version = wp_cache_get( 'version', self::CACHE_GROUP );
		if ( false === $version ) {
			$version = '1';
			wp_cache_set( 'version', $version, self::CACHE_GROUP );
		}
		return $prefix . '_' . $version . '_' . md5( wp_json_encode( $parts ) );
	}

	/**
	 * Bump cache version after writes.
	 */
	private static function bump_cache_version() {
		$version = wp_cache_get( 'version', self::CACHE_GROUP );
		$version = false === $version ? 1 : absint( $version );
		wp_cache_set( 'version', (string) ( $version + 1 ), self::CACHE_GROUP );
	}

	/**
	 * Check if the table exists. Compatible with MySQL and SQLite.
	 *
	 * @return bool
	 */
	public static function table_exists() {
		global $wpdb;

		$cached = wp_cache_get( 'table_exists', self::CACHE_GROUP );
		if ( false !== $cached ) {
			return (bool) $cached;
		}

		$table = self::table_name();

		$previous_suppression = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required for table existence check; result cached externally via wp_cache_set() in this method.
		$mysql_found = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $table )
		);
		$wpdb->suppress_errors( $previous_suppression );

		if ( $mysql_found === $table ) {
			wp_cache_set( 'table_exists', true, self::CACHE_GROUP, HOUR_IN_SECONDS );
			return true;
		}

		// SQLite Database Integration fallback.
		$previous_suppression = $wpdb->suppress_errors( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- SQLite compatibility fallback; result cached externally.
		$sqlite_found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT name FROM sqlite_master WHERE type='table' AND name=%s",
				$table
			)
		);
		$wpdb->suppress_errors( $previous_suppression );

		$exists = $sqlite_found === $table;
		wp_cache_set( 'table_exists', $exists, self::CACHE_GROUP, HOUR_IN_SECONDS );

		return $exists;
	}

	/**
	 * Create the table if it does not exist.
	 *
	 * @return bool|WP_Error
	 */
	public static function ensure_table() {
		if ( self::table_exists() ) {
			return true;
		}

		self::create_table();

		if ( self::table_exists() ) {
			update_option( 'flcw_exchange_rate_db_version', FLCW_EXCHANGE_RATE_DB_VERSION, false );
			return true;
		}

		return new WP_Error( 'flcw_table_create_failed', 'Could not create exchange rates table.' );
	}

	/**
	 * Create or update the exchange rates table.
	 */
	public static function create_table() {
		global $wpdb;

		$table_name = self::table_name();
		$charset    = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			pair VARCHAR(20) NOT NULL,
			granularity VARCHAR(20) NOT NULL,
			period_key VARCHAR(20) NOT NULL,
			rate DECIMAL(18,8) NOT NULL,
			inverse_rate DECIMAL(18,8) NOT NULL,
			source VARCHAR(100) DEFAULT '',
			source_method VARCHAR(100) DEFAULT '',
			remote_updated_at DATETIME NULL,
			remote_updated_unix BIGINT UNSIGNED NULL,
			fetched_at DATETIME NOT NULL,
			fetched_unix BIGINT UNSIGNED NOT NULL,
			is_stale TINYINT(1) NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY pair_granularity_period (pair, granularity, period_key),
			KEY granularity_period (granularity, period_key),
			KEY pair_period (pair, period_key),
			KEY fetched_unix (fetched_unix)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Standard WordPress dbDelta for plugin's own table creation; caching handled by table_exists().
		dbDelta( $sql );

		wp_cache_delete( 'table_exists', self::CACHE_GROUP );
		self::bump_cache_version();
	}

	/**
	 * Check DB version and upgrade if needed.
	 */
	public static function maybe_upgrade() {
		$db_version = get_option( 'flcw_exchange_rate_db_version', '' );

		if ( FLCW_EXCHANGE_RATE_DB_VERSION !== $db_version || ! self::table_exists() ) {
			$result = self::ensure_table();
			if ( is_wp_error( $result ) ) {
				update_option( 'flcw_exchange_rate_last_error', sanitize_text_field( $result->get_error_message() ) );
				update_option( 'flcw_exchange_rate_last_error_at', current_time( 'mysql' ) );
			}
		}
	}

	/**
	 * Upsert a single rate row. Uses select-then-insert/update for SQLite compatibility.
	 *
	 * @param array $row {
	 *     @type string  $pair
	 *     @type string  $granularity
	 *     @type string  $period_key
	 *     @type float   $rate
	 *     @type float   $inverse_rate
	 *     @type string  $source
	 *     @type string  $source_method
	 *     @type string  $remote_updated_at
	 *     @type int     $remote_updated_unix
	 *     @type string  $fetched_at
	 *     @type int     $fetched_unix
	 *     @type int     $is_stale
	 * }
	 * @param bool  $bump_cache Whether to bump cache version on success.
	 * @return true|WP_Error
	 */
	public static function upsert_rate( array $row, $bump_cache = true ) {
		global $wpdb;

		$table = self::table_name();

		$ensure = self::ensure_table();
		if ( is_wp_error( $ensure ) ) {
			return $ensure;
		}

		$defaults = array(
			'source'             => '',
			'source_method'      => '',
			'remote_updated_at'  => null,
			'remote_updated_unix' => null,
			'fetched_at'         => current_time( 'mysql' ),
			'fetched_unix'       => time(),
			'is_stale'           => 0,
		);
		$row = wp_parse_args( $row, $defaults );

		// Sanitize and cast.
		$pair          = sanitize_text_field( $row['pair'] );
		$allowed_gran  = array( 'hourly', 'daily', 'monthly' );
		$granularity   = in_array( $row['granularity'], $allowed_gran, true ) ? $row['granularity'] : 'hourly';
		$period_key    = sanitize_text_field( $row['period_key'] );
		$rate          = (float) $row['rate'];
		$inverse_rate  = (float) $row['inverse_rate'];
		$source        = sanitize_text_field( $row['source'] );
		$source_method = sanitize_text_field( $row['source_method'] );
		$remote_up_at  = ! empty( $row['remote_updated_at'] ) ? sanitize_text_field( $row['remote_updated_at'] ) : null;
		$remote_up_ux  = ! empty( $row['remote_updated_unix'] ) ? absint( $row['remote_updated_unix'] ) : null;
		$fetched_at    = ! empty( $row['fetched_at'] ) ? sanitize_text_field( $row['fetched_at'] ) : current_time( 'mysql' );
		$fetched_unix  = ! empty( $row['fetched_unix'] ) ? absint( $row['fetched_unix'] ) : time();
		$is_stale      = ! empty( $row['is_stale'] ) ? 1 : 0;
		$now           = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required lookup in this plugin's custom exchange rate table.
		$existing_id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE pair = %s AND granularity = %s AND period_key = %s LIMIT 1',
				$table,
				$pair,
				$granularity,
				$period_key
			)
		);

		if ( $existing_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required update for this plugin's custom exchange rate table; cache bumped on success.
			$updated = $wpdb->update(
				$table,
				array(
					'rate'               => $rate,
					'inverse_rate'       => $inverse_rate,
					'source'             => $source,
					'source_method'      => $source_method,
					'remote_updated_at'  => $remote_up_at,
					'remote_updated_unix' => $remote_up_ux,
					'fetched_at'         => $fetched_at,
					'fetched_unix'       => $fetched_unix,
					'is_stale'           => $is_stale,
					'updated_at'         => $now,
				),
				array( 'id' => (int) $existing_id ),
				array( '%f', '%f', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s' ),
				array( '%d' )
			);

			if ( false === $updated ) {
				return new WP_Error( 'flcw_upsert_update_failed', 'Database update failed.' );
			}
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required insert for this plugin's custom exchange rate table; cache bumped on success.
			$inserted = $wpdb->insert(
				$table,
				array(
					'pair'               => $pair,
					'granularity'        => $granularity,
					'period_key'         => $period_key,
					'rate'               => $rate,
					'inverse_rate'       => $inverse_rate,
					'source'             => $source,
					'source_method'      => $source_method,
					'remote_updated_at'  => $remote_up_at,
					'remote_updated_unix' => $remote_up_ux,
					'fetched_at'         => $fetched_at,
					'fetched_unix'       => $fetched_unix,
					'is_stale'           => $is_stale,
					'created_at'         => $now,
					'updated_at'         => $now,
				),
				array( '%s', '%s', '%s', '%f', '%f', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s' )
			);

			if ( false === $inserted ) {
				return new WP_Error( 'flcw_upsert_insert_failed', 'Database insert failed.' );
			}
		}

		if ( $bump_cache ) {
			self::bump_cache_version();
		}

		return true;
	}

	/**
	 * Bulk upsert rows in batches of 100.
	 *
	 * @param array $rows Array of row arrays.
	 * @return array{inserted: int, errors: int}
	 */
	public static function bulk_upsert_rates( array $rows ) {
		$inserted = 0;
		$errors   = 0;

		$chunks = array_chunk( $rows, 100 );
		foreach ( $chunks as $chunk ) {
			foreach ( $chunk as $row ) {
				$result = self::upsert_rate( $row, false );
				if ( is_wp_error( $result ) ) {
					$errors++;
				} else {
					$inserted++;
				}
			}
		}

		if ( $inserted > 0 ) {
			self::bump_cache_version();
		}

		return array( 'inserted' => $inserted, 'errors' => $errors );
	}

	/**
	 * Count points for a pair + granularity.
	 *
	 * @param string $pair        Currency pair.
	 * @param string $granularity hourly|daily|monthly.
	 * @return int
	 */
	public static function count_points( $pair, $granularity ) {
		if ( ! self::table_exists() ) {
			return 0;
		}

		$pair        = sanitize_text_field( $pair );
		$granularity = sanitize_key( $granularity );
		$cache_key   = self::cache_key( 'count_points', array( $pair, $granularity ) );
		$cached      = wp_cache_get( $cache_key, self::CACHE_GROUP );
		if ( false !== $cached ) {
			return (int) $cached;
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Required read from this plugin's custom exchange rate table; result is cached.
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE pair = %s AND granularity = %s',
				$table,
				$pair,
				$granularity
			)
		);

		wp_cache_set( $cache_key, $count, self::CACHE_GROUP, HOUR_IN_SECONDS );

		return $count;
	}

	/**
	 * Get hourly points for a pair, newest first.
	 *
	 * @param string $pair  Currency pair.
	 * @param int    $limit Max rows.
	 * @return array
	 */
	public static function get_hourly_points( $pair = 'USD/CNY', $limit = 24 ) {
		return self::get_points( $pair, 'hourly', $limit );
	}

	/**
	 * Get daily points.
	 *
	 * @param string $pair  Currency pair.
	 * @param int    $limit Max rows.
	 * @return array
	 */
	public static function get_daily_points( $pair = 'USD/CNY', $limit = 30 ) {
		return self::get_points( $pair, 'daily', $limit );
	}

	/**
	 * Get monthly points.
	 *
	 * @param string $pair  Currency pair.
	 * @param int    $limit Max rows.
	 * @return array
	 */
	public static function get_monthly_points( $pair = 'USD/CNY', $limit = 120 ) {
		return self::get_points( $pair, 'monthly', $limit );
	}

	/**
	 * Get points for a pair + granularity, newest first, limited.
	 *
	 * @param string $pair        Currency pair.
	 * @param string $granularity hourly|daily|monthly.
	 * @param int    $limit       Max rows.
	 * @return array
	 */
	private static function get_points( $pair, $granularity, $limit ) {
		if ( ! self::table_exists() ) {
			return array();
		}

		$pair         = sanitize_text_field( $pair );
		$allowed_gran = array( 'hourly', 'daily', 'monthly' );
		$granularity  = in_array( $granularity, $allowed_gran, true ) ? $granularity : 'hourly';
		$limit        = max( 1, min( 500, absint( $limit ) ) );
		$cache_key    = self::cache_key( 'points', array( $pair, $granularity, $limit ) );
		$cached       = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return is_array( $cached ) ? $cached : array();
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Required read from this plugin's custom exchange rate table; result is cached.
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT rate, inverse_rate, period_key, source, source_method, fetched_at, fetched_unix, is_stale
				FROM %i
				WHERE pair = %s AND granularity = %s
				ORDER BY period_key DESC
				LIMIT %d",
				$table,
				$pair,
				$granularity,
				$limit
			),
			ARRAY_A
		);

		wp_cache_set( $cache_key, $rows, self::CACHE_GROUP, HOUR_IN_SECONDS );

		return $rows;
	}

	/**
	 * Remove stale data beyond retention thresholds.
	 *
	 * hourly  > 48 hours
	 * daily   > 420 days
	 * monthly > 150 months
	 */
	public static function cleanup_old_data() {
		if ( ! self::table_exists() ) {
			return;
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required retention cleanup for this plugin's custom exchange rate table.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE granularity = 'hourly' AND period_key < %s",
				$table,
				wp_date( 'Y-m-d-H', time() - 48 * HOUR_IN_SECONDS )
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required retention cleanup for this plugin's custom exchange rate table.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE granularity = 'daily' AND period_key < %s",
				$table,
				wp_date( 'Y-m-d', time() - 420 * DAY_IN_SECONDS )
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Required retention cleanup for this plugin's custom exchange rate table.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE granularity = 'monthly' AND period_key < %s",
				$table,
				wp_date( 'Y-m', strtotime( '-150 months' ) )
			)
		);

		self::bump_cache_version();
	}

	/**
	 * Get the latest hourly row.
	 *
	 * @param string $pair Currency pair.
	 * @return array|null
	 */
	public static function get_latest_hourly( $pair = 'USD/CNY' ) {
		if ( ! self::table_exists() ) {
			return null;
		}

		$pair      = sanitize_text_field( $pair );
		$cache_key = self::cache_key( 'latest_hourly', array( $pair ) );
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return is_array( $cached ) ? $cached : null;
		}

		global $wpdb;
		$table = self::table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Required read from this plugin's custom exchange rate table; result is cached.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT rate, inverse_rate, source, source_method, remote_updated_at,
				        remote_updated_unix, fetched_at, fetched_unix, is_stale
				FROM %i
				WHERE pair = %s AND granularity = 'hourly'
				ORDER BY period_key DESC
				LIMIT 1",
				$table,
				$pair
			),
			ARRAY_A
		);

		wp_cache_set( $cache_key, $row ? $row : null, self::CACHE_GROUP, HOUR_IN_SECONDS );

		return $row;
	}
}
