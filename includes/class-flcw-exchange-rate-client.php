<?php
/**
 * Exchange rate remote client.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Exchange_Rate_Client {
	const LATEST_PRIMARY   = 'https://rmb.840156.xyz/api/v1/flcw/usd-cny.json';
	const LATEST_FALLBACK  = 'https://rmb.840156.xyz/rates/usd-cny.json';
	const HISTORY_URL      = 'https://rmb.840156.xyz/api/v1/usdcny/history.json';
	const DASHBOARD_URL    = 'https://rmb.840156.xyz/api/v1/usdcny/dashboard.json';
	const TIMEOUT          = 10;
	const REDIRECTIONS     = 3;

	/**
	 * Fetch and validate the latest USD/CNY rate.
	 *
	 * @return array|WP_Error
	 */
	public static function get_latest_rate() {
		$json = self::request_json( self::LATEST_PRIMARY );
		if ( is_wp_error( $json ) ) {
			$json = self::request_json( self::LATEST_FALLBACK );
			if ( is_wp_error( $json ) ) {
				return $json;
			}
		}

		$valid = self::validate_latest( $json );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		return self::normalize_latest( $json );
	}

	/**
	 * Fetch and validate USD/CNY history.
	 *
	 * @return array|WP_Error {
	 *     @type array $daily   Rows for chart360d.
	 *     @type array $monthly Rows for chart10y.
	 * }
	 */
	public static function get_history() {
		$json = self::request_json( self::HISTORY_URL );
		if ( is_wp_error( $json ) ) {
			return $json;
		}

		$valid = self::validate_history( $json );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		return array(
			'daily'   => self::normalize_history_daily( $json ),
			'monthly' => self::normalize_history_monthly( $json ),
		);
	}

	/**
	 * Fetch 24H bootstrap data from dashboard.json.
	 *
	 * @return array|WP_Error Array of hourly rows.
	 */
	public static function get_dashboard_24h() {
		$json = self::request_json( self::DASHBOARD_URL );
		if ( is_wp_error( $json ) ) {
			return $json;
		}

		$valid = self::validate_dashboard_24h( $json );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		return self::normalize_dashboard_24h( $json );
	}

	/**
	 * HTTP GET a JSON endpoint.
	 *
	 * @param string $url Remote URL.
	 * @return array|WP_Error
	 */
	private static function request_json( $url ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => self::TIMEOUT,
				'redirection' => self::REDIRECTIONS,
				'headers'    => array(
					'User-Agent' => 'FX Loss Calculator/' . FLCW_VERSION . '; WordPress',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return new WP_Error( 'flcw_http_error', "HTTP {$code} from {$url}" );
		}

		$body = wp_remote_retrieve_body( $response );
		$data = json_decode( $body, true );

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'flcw_json_error', 'Invalid JSON response' );
		}

		return $data;
	}

	/**
	 * Validate latest rate JSON.
	 *
	 * @param array $json Decoded response.
	 * @return true|WP_Error
	 */
	private static function validate_latest( $json ) {
		if ( empty( $json['ok'] ) ) {
			return new WP_Error( 'flcw_invalid_latest', 'ok must be true' );
		}
		if ( ! isset( $json['schema'] ) || 'flcw-usd-cny-v1' !== $json['schema'] ) {
			return new WP_Error( 'flcw_invalid_schema', 'Unexpected schema' );
		}
		if ( ! isset( $json['pair'] ) || 'USD/CNY' !== $json['pair'] ) {
			return new WP_Error( 'flcw_invalid_pair', 'Pair must be USD/CNY' );
		}
		if ( ! isset( $json['rate'] ) || (float) $json['rate'] <= 0 ) {
			return new WP_Error( 'flcw_invalid_rate', 'Rate must be > 0' );
		}
		return true;
	}

	/**
	 * Validate dashboard JSON chart24h.
	 *
	 * @param array $json Decoded response.
	 * @return true|WP_Error
	 */
	private static function validate_dashboard_24h( $json ) {
		if ( isset( $json['ok'] ) && empty( $json['ok'] ) ) {
			return new WP_Error( 'flcw_dashboard_not_ok', 'dashboard.json ok is false' );
		}
		if ( isset( $json['pair'] ) && 'USD/CNY' !== $json['pair'] ) {
			return new WP_Error( 'flcw_dashboard_wrong_pair', 'Pair must be USD/CNY' );
		}
		if ( ! isset( $json['chart24h'] ) || ! is_array( $json['chart24h'] ) ) {
			return new WP_Error( 'flcw_dashboard_missing_chart24h', 'chart24h must be an array' );
		}
		if ( count( $json['chart24h'] ) < 2 ) {
			return new WP_Error( 'flcw_dashboard_24h_too_few', 'chart24h has fewer than 2 points' );
		}
		return true;
	}

	/**
	 * Validate history JSON.
	 *
	 * @param array $json Decoded response.
	 * @return true|WP_Error
	 */
	private static function validate_history( $json ) {
		if ( empty( $json['ok'] ) ) {
			return new WP_Error( 'flcw_invalid_history', 'ok must be true' );
		}
		if ( ! isset( $json['schema'] ) || 'rmb-usdcny-history-v1' !== $json['schema'] ) {
			return new WP_Error( 'flcw_invalid_history_schema', 'Unexpected schema' );
		}
		if ( ! isset( $json['pair'] ) || 'USD/CNY' !== $json['pair'] ) {
			return new WP_Error( 'flcw_invalid_history_pair', 'Pair must be USD/CNY' );
		}
		if ( ! isset( $json['chart360d'] ) || ! is_array( $json['chart360d'] ) ) {
			return new WP_Error( 'flcw_missing_chart360d', 'chart360d must be an array' );
		}
		if ( ! isset( $json['chart10y'] ) || ! is_array( $json['chart10y'] ) ) {
			return new WP_Error( 'flcw_missing_chart10y', 'chart10y must be an array' );
		}
		foreach ( $json['chart360d'] as $point ) {
			if ( ! isset( $point['ts'] ) || (int) $point['ts'] <= 0 ) {
				return new WP_Error( 'flcw_invalid_point_ts', 'Each point must have a positive ts' );
			}
			if ( ! isset( $point['rate'] ) || (float) $point['rate'] <= 0 ) {
				return new WP_Error( 'flcw_invalid_point_rate', 'Each point must have a positive rate' );
			}
		}
		foreach ( $json['chart10y'] as $point ) {
			if ( ! isset( $point['ts'] ) || (int) $point['ts'] <= 0 ) {
				return new WP_Error( 'flcw_invalid_point_ts', 'Each point must have a positive ts' );
			}
			if ( ! isset( $point['rate'] ) || (float) $point['rate'] <= 0 ) {
				return new WP_Error( 'flcw_invalid_point_rate', 'Each point must have a positive rate' );
			}
		}
		return true;
	}

	/**
	 * Normalize latest rate JSON.
	 *
	 * @param array $json Decoded response.
	 * @return array
	 */
	private static function normalize_latest( $json ) {
		$rate         = (float) $json['rate'];
		$inverse_rate = isset( $json['inverse_rate'] ) && (float) $json['inverse_rate'] > 0
			? (float) $json['inverse_rate']
			: ( $rate > 0 ? 1 / $rate : 0 );

		return array(
			'pair'              => 'USD/CNY',
			'rate'              => $rate,
			'inverse_rate'      => $inverse_rate,
			'source'            => sanitize_text_field( $json['source'] ?? '' ),
			'source_method'     => sanitize_text_field( $json['source_method'] ?? '' ),
			'remote_updated_at' => sanitize_text_field( $json['updated_at'] ?? '' ),
			'remote_updated_unix' => (int) ( $json['updated_unix'] ?? 0 ),
			'is_stale'          => ! empty( $json['is_stale'] ) ? 1 : 0,
		);
	}

	/**
	 * Normalize dashboard chart24h to hourly rows.
	 *
	 * @param array $json Decoded response.
	 * @return array
	 */
	private static function normalize_dashboard_24h( $json ) {
		$points = $json['chart24h'];
		$rows   = array();

		foreach ( $points as $point ) {
			$ts = 0;
			if ( ! empty( $point['ts'] ) ) {
				$ts = (int) $point['ts'];
			} elseif ( ! empty( $point['timestamp'] ) ) {
				$ts = is_numeric( $point['timestamp'] ) ? (int) $point['timestamp'] : strtotime( (string) $point['timestamp'] );
			} elseif ( ! empty( $point['time'] ) ) {
				$ts = is_numeric( $point['time'] ) ? (int) $point['time'] : strtotime( (string) $point['time'] );
			}
			if ( $ts <= 0 ) {
				continue;
			}

			$rate = 0;
			if ( isset( $point['rate'] ) && (float) $point['rate'] > 0 ) {
				$rate = (float) $point['rate'];
			} elseif ( isset( $point['value'] ) && (float) $point['value'] > 0 ) {
				$rate = (float) $point['value'];
			}
			if ( $rate <= 0 ) {
				continue;
			}

			$inverse_rate = isset( $point['inverse_rate'] ) && (float) $point['inverse_rate'] > 0
				? (float) $point['inverse_rate']
				: ( $rate > 0 ? 1 / $rate : 0 );

			$source = '';
			if ( ! empty( $point['source'] ) ) {
				$source = sanitize_text_field( $point['source'] );
			} elseif ( ! empty( $json['source'] ) ) {
				$source = sanitize_text_field( $json['source'] );
			}

			$source_method = '';
			if ( ! empty( $point['source_method'] ) ) {
				$source_method = sanitize_text_field( $point['source_method'] );
			} elseif ( ! empty( $json['source_method'] ) ) {
				$source_method = sanitize_text_field( $json['source_method'] );
			}

			$rows[] = array(
				'pair'               => 'USD/CNY',
				'granularity'        => 'hourly',
				'period_key'         => wp_date( 'Y-m-d-H', $ts ),
				'rate'               => $rate,
				'inverse_rate'       => $inverse_rate,
				'source'             => $source,
				'source_method'      => $source_method,
				'remote_updated_at'  => null,
				'remote_updated_unix' => $ts,
				'is_stale'           => ! empty( $point['is_stale'] ) ? 1 : 0,
			);
		}

		if ( count( $rows ) < 2 ) {
			return new WP_Error( 'flcw_dashboard_24h_too_few', 'dashboard.json chart24h has fewer than 2 valid points.' );
		}

		return $rows;
	}

	/**
	 * Normalize daily history rows.
	 *
	 * @param array $json Decoded response.
	 * @return array
	 */
	private static function normalize_history_daily( $json ) {
		$rows = array();
		foreach ( $json['chart360d'] as $point ) {
			$rate         = (float) $point['rate'];
			$rows[]       = array(
				'pair'              => 'USD/CNY',
				'granularity'       => 'daily',
				'period_key'        => wp_date( 'Y-m-d', (int) $point['ts'] ),
				'rate'              => $rate,
				'inverse_rate'      => isset( $point['inverse_rate'] ) && (float) $point['inverse_rate'] > 0
					? (float) $point['inverse_rate']
					: ( $rate > 0 ? 1 / $rate : 0 ),
				'source'            => sanitize_text_field( $point['source'] ?? '' ),
				'source_method'     => sanitize_text_field( $point['source_method'] ?? '' ),
				'remote_updated_at' => null,
				'remote_updated_unix' => (int) $point['ts'],
			);
		}
		return $rows;
	}

	/**
	 * Normalize monthly history rows.
	 *
	 * @param array $json Decoded response.
	 * @return array
	 */
	private static function normalize_history_monthly( $json ) {
		$rows = array();
		foreach ( $json['chart10y'] as $point ) {
			$rate         = (float) $point['rate'];
			$rows[]       = array(
				'pair'              => 'USD/CNY',
				'granularity'       => 'monthly',
				'period_key'        => wp_date( 'Y-m', (int) $point['ts'] ),
				'rate'              => $rate,
				'inverse_rate'      => isset( $point['inverse_rate'] ) && (float) $point['inverse_rate'] > 0
					? (float) $point['inverse_rate']
					: ( $rate > 0 ? 1 / $rate : 0 ),
				'source'            => sanitize_text_field( $point['source'] ?? '' ),
				'source_method'     => sanitize_text_field( $point['source_method'] ?? '' ),
				'remote_updated_at' => null,
				'remote_updated_unix' => (int) $point['ts'],
			);
		}
		return $rows;
	}
}