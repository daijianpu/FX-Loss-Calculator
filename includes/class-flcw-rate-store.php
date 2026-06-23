<?php
/**
 * Local rate bundle storage.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Rate_Store {
	/**
	 * Store a valid bundle without autoloading the large option.
	 *
	 * @param array $bundle Validated bundle.
	 */
	public static function save_bundle( array $bundle ) {
		self::update_non_autoload_option( 'flcw_rates_bundle', $bundle );
		self::update_non_autoload_option( 'flcw_rates_updated_at', isset( $bundle['updated_at'] ) ? sanitize_text_field( $bundle['updated_at'] ) : '' );
		self::update_non_autoload_option( 'flcw_rates_last_success_at', current_time( 'mysql' ) );
		self::update_non_autoload_option( 'flcw_rates_last_success_ts', time() );
		self::update_non_autoload_option( 'flcw_rates_data_service', self::bundle_service_name( $bundle ) );
		self::clear_error();
	}

	/**
	 * Get local bundle.
	 *
	 * @return array|null
	 */
	public static function get_bundle() {
		$bundle = get_option( 'flcw_rates_bundle', null );
		return is_array( $bundle ) ? $bundle : null;
	}

	/**
	 * Get service base URL.
	 *
	 * @return string
	 */
	public static function get_base_url() {
		$url = get_option( 'flcw_rate_service_base_url', FLCW_DEFAULT_RATE_SERVICE_BASE_URL );
		return self::sanitize_base_url( $url );
	}

	/**
	 * Save service base URL.
	 *
	 * @param string $url URL.
	 * @return true|WP_Error
	 */
	public static function save_base_url( $url ) {
		$sanitized = self::sanitize_base_url( $url );
		if ( ! $sanitized ) {
			return new WP_Error( 'flcw_invalid_rate_domain', __( 'Please enter a valid HTTP or HTTPS domain.', 'fx-loss-calculator' ) );
		}

		$scheme = wp_parse_url( $sanitized, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return new WP_Error( 'flcw_invalid_rate_domain', __( 'Only HTTP and HTTPS URLs are allowed.', 'fx-loss-calculator' ) );
		}

		self::update_non_autoload_option( 'flcw_rate_service_base_url', $sanitized );
		return true;
	}

	/**
	 * Validate a base URL without saving.
	 *
	 * @param string $url URL.
	 * @return string|WP_Error Sanitized URL on success, WP_Error on failure.
	 */
	public static function validate_base_url( $url ) {
		$sanitized = self::sanitize_base_url( $url );
		if ( ! $sanitized ) {
			return new WP_Error( 'flcw_invalid_rate_domain', __( 'Please enter a valid HTTP or HTTPS domain.', 'fx-loss-calculator' ) );
		}

		$scheme = wp_parse_url( $sanitized, PHP_URL_SCHEME );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return new WP_Error( 'flcw_invalid_rate_domain', __( 'Only HTTP and HTTPS URLs are allowed.', 'fx-loss-calculator' ) );
		}

		return $sanitized;
	}

	/**
	 * Sanitize base URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function sanitize_base_url( $url ) {
		$url = trim( (string) $url );
		$url = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( empty( $url ) ) {
			return '';
		}
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		$host   = wp_parse_url( $url, PHP_URL_HOST );
		$port   = wp_parse_url( $url, PHP_URL_PORT );
		if ( ! $scheme || ! $host ) {
			return '';
		}
		$base = $scheme . '://' . $host;
		if ( $port ) {
			$base .= ':' . (int) $port;
		}
		return trailingslashit( $base );
	}

	/**
	 * Update an option with autoload disabled on creation.
	 *
	 * @param string $name Option name.
	 * @param mixed  $value Value.
	 */
	public static function update_non_autoload_option( $name, $value ) {
		if ( false === get_option( $name, false ) ) {
			add_option( $name, $value, '', 'no' );
			return;
		}
		update_option( $name, $value, false );
	}

	/**
	 * Save short error.
	 *
	 * @param string $message Error message.
	 */
	public static function save_error( $message ) {
		self::update_non_autoload_option( 'flcw_rates_last_error', sanitize_text_field( $message ) );
		self::update_non_autoload_option( 'flcw_rates_last_error_at', current_time( 'mysql' ) );
	}

	/**
	 * Clear stored error.
	 */
	public static function clear_error() {
		self::update_non_autoload_option( 'flcw_rates_last_error', '' );
		self::update_non_autoload_option( 'flcw_rates_last_error_at', '' );
	}

	/**
	 * Rate status summary.
	 *
	 * @return array
	 */
	public static function get_status() {
		$last_success    = get_option( 'flcw_rates_last_success_at', '' );
		$last_success_ts = (int) get_option( 'flcw_rates_last_success_ts', 0 );
		$bundle          = self::get_bundle();
		$has_bundle      = is_array( $bundle );
		$age_seconds     = null;

		if ( $last_success_ts > 0 ) {
			$age_seconds = max( 0, time() - $last_success_ts );
		} elseif ( $last_success ) {
			$gmt = function_exists( 'get_gmt_from_date' ) ? get_gmt_from_date( $last_success ) : $last_success;
			$ts  = strtotime( $gmt . ' UTC' );
			if ( $ts ) {
				$age_seconds = max( 0, time() - $ts );
			}
		}

		$level = 'red';
		if ( $has_bundle && null !== $age_seconds && $age_seconds <= DAY_IN_SECONDS ) {
			$level = ( $age_seconds > 6 * HOUR_IN_SECONDS ) ? 'yellow' : 'green';
		}

		if ( ! $has_bundle ) {
			$label = __( 'Not ready', 'fx-loss-calculator' );
		} elseif ( 'green' === $level ) {
			$label = __( 'Ready', 'fx-loss-calculator' );
		} elseif ( 'yellow' === $level ) {
			$label = __( 'Needs refresh', 'fx-loss-calculator' );
		} else {
			$label = __( 'Stale', 'fx-loss-calculator' );
		}

		return array(
			'level'           => $level,
			'label'           => $label,
			'has_bundle'      => $has_bundle,
			'last_success_at' => $last_success,
			'last_success_ts' => $last_success_ts,
			'updated_at'      => get_option( 'flcw_rates_updated_at', '' ),
			'data_service'    => get_option( 'flcw_rates_data_service', '' ),
			'last_error'      => get_option( 'flcw_rates_last_error', '' ),
			'last_error_at'   => get_option( 'flcw_rates_last_error_at', '' ),
		);
	}

	/**
	 * Keep service label short and generic.
	 *
	 * @param array $bundle Bundle.
	 * @return string
	 */
	private static function bundle_service_name( array $bundle ) {
		if ( ! empty( $bundle['data_service'] ) ) {
			return sanitize_text_field( $bundle['data_service'] );
		}
		if ( ! empty( $bundle['service'] ) ) {
			return sanitize_text_field( $bundle['service'] );
		}
		return 'official';
	}
}
