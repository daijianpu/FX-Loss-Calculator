<?php
/**
 * Remote rate client.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Rate_Client {
	/**
	 * Download, validate and store rate bundle.
	 *
	 * @return true|WP_Error
	 */
	public static function fetch_and_store() {
		if ( get_transient( 'flcw_rate_fetch_lock' ) ) {
			return new WP_Error( 'flcw_rate_fetch_locked', __( 'Rate refresh is already running. Please try again in a few minutes.', 'fx-loss-calculator' ) );
		}

		set_transient( 'flcw_rate_fetch_lock', 1, 5 * MINUTE_IN_SECONDS );

		$result = self::download();
		delete_transient( 'flcw_rate_fetch_lock' );

		if ( is_wp_error( $result ) ) {
			FLCW_Rate_Store::save_error( $result->get_error_message() );
			return $result;
		}

		FLCW_Rate_Store::save_bundle( $result );
		return true;
	}

	/**
	 * Download bundle.
	 *
	 * @return array|WP_Error
	 */
	private static function download() {
		$endpoint = trailingslashit( FLCW_Rate_Store::get_base_url() ) . FLCW_RATE_BUNDLE_PATH;
		$response = wp_remote_get(
			$endpoint,
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'headers'     => array(
					'Accept'     => 'application/json',
					'User-Agent' => 'FX Loss Calculator/' . FLCW_VERSION . '; WordPress',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'flcw_download_failed', __( 'Rate bundle could not be downloaded.', 'fx-loss-calculator' ) );
		}

		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'flcw_bad_status', __( 'Rate bundle could not be downloaded.', 'fx-loss-calculator' ) );
		}

		$body = wp_remote_retrieve_body( $response );
		if ( '' === trim( (string) $body ) ) {
			return new WP_Error( 'flcw_empty_body', __( 'Rate bundle could not be downloaded.', 'fx-loss-calculator' ) );
		}

		$decoded = json_decode( $body, true );
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			return new WP_Error( 'flcw_json_error', __( 'Rate bundle validation failed.', 'fx-loss-calculator' ) );
		}

		$valid = FLCW_Rate_Validator::validate( $decoded );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}

		return $decoded;
	}
}
