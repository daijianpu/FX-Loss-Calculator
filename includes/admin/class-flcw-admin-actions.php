<?php
/**
 * Admin actions and AJAX.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Admin_Actions {
	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'admin_post_flcw_save_rate_settings', array( $this, 'save_rate_settings' ) );
		add_action( 'admin_post_flcw_refresh_rates', array( $this, 'refresh_rates' ) );
		add_action( 'admin_post_flcw_save_payment_profiles', array( $this, 'save_payment_profiles' ) );
		add_action( 'admin_post_flcw_refresh_dashboard_report', array( $this, 'refresh_dashboard_report' ) );
		add_action( 'wp_ajax_flcw_product_estimate_payout', array( $this, 'ajax_product_estimate_payout' ) );
		add_action( 'wp_ajax_flcw_reverse_product_price', array( $this, 'ajax_reverse_product_price' ) );
	}

	/**
	 * Save rate settings.
	 */
	public function save_rate_settings() {
		$this->require_capability();
		check_admin_referer( 'flcw_save_rate_settings' );

		$old_calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		$old_target_currency      = FLCW_Currency_Calculator::get_target_currency();

		// Validate all fields first without saving.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by validate_base_url().
		$valid_url = FLCW_Rate_Store::validate_base_url( wp_unslash( $_POST['flcw_rate_service_base_url'] ?? '' ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by validate_calculation_currency().
		$valid_calc = FLCW_Currency_Calculator::validate_calculation_currency( wp_unslash( $_POST['flcw_calculation_currency'] ?? '' ) );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by validate_target_currency().
		$valid_tgt  = FLCW_Currency_Calculator::validate_target_currency( wp_unslash( $_POST['flcw_target_currency'] ?? '' ) );

		if ( is_wp_error( $valid_url ) || is_wp_error( $valid_calc ) || is_wp_error( $valid_tgt ) ) {
			// Do not save anything. No cache clear.
			$message = 'error';
			$this->redirect( 'flcw-rate-service', $message );
			return;
		}

		// All valid: save now.
		FLCW_Rate_Store::update_non_autoload_option( 'flcw_rate_service_base_url', $valid_url );
		FLCW_Currency_Calculator::save_calculation_currency( $valid_calc );
		FLCW_Currency_Calculator::save_target_currency( $valid_tgt );
		FLCW_Rate_Store::update_non_autoload_option( 'flcw_rate_settings_locked', 'yes' );

		$new_calc = FLCW_Currency_Calculator::get_calculation_currency();
		$new_tgt  = FLCW_Currency_Calculator::get_target_currency();
		$currency_changed = $old_calculation_currency !== $new_calc || $old_target_currency !== $new_tgt;

		if ( $currency_changed ) {
			FLCW_Report_Service::clear_dashboard_cache();
			$this->redirect( 'flcw-rate-service', 'currency_changed_cache_cleared' );
		} else {
			$this->redirect( 'flcw-rate-service', 'saved' );
		}
	}

	/**
	 * Refresh rates.
	 */
	public function refresh_rates() {
		$this->require_capability();
		check_admin_referer( 'flcw_refresh_rates' );
		$result = FLCW_Rate_Client::fetch_and_store();
		if ( is_wp_error( $result ) ) {
			$message = 'flcw_rate_fetch_locked' === $result->get_error_code() ? 'refresh_locked' : 'refresh_failed';
		} else {
			FLCW_Report_Service::clear_dashboard_cache();
			$message = 'refreshed';
		}
		$this->redirect( 'flcw-rate-service', $message );
	}

	/**
	 * Save payment profiles.
	 */
	public function save_payment_profiles() {
		$this->require_capability();
		check_admin_referer( 'flcw_save_payment_profiles' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Array sanitized per-field in save_profiles().
		$profiles = isset( $_POST['profiles'] ) && is_array( $_POST['profiles'] ) ? wp_unslash( $_POST['profiles'] ) : array();
		$default  = sanitize_key( wp_unslash( $_POST['default_profile_id'] ?? '' ) );
		FLCW_Payment_Profile_Repository::save_profiles( $profiles, $default );
		FLCW_Report_Service::clear_dashboard_cache();
		$this->redirect( 'flcw-payment-profiles', 'saved' );
	}

	/**
	 * Refresh dashboard report cache.
	 */
	public function refresh_dashboard_report() {
		$this->require_capability();
		check_admin_referer( 'flcw_refresh_dashboard_report' );
		$result = FLCW_Report_Service::generate_dashboard_cache();
		$this->redirect( 'flcw-dashboard', is_wp_error( $result ) ? 'report_failed' : 'report_refreshed' );
	}

	/**
	 * AJAX estimate.
	 */
	public function ajax_product_estimate_payout() {
		$this->ajax_requirements();
		$bundle  = FLCW_Rate_Store::get_bundle();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by ajax_requirements() above.
		$profile = FLCW_Payment_Profile_Repository::get_enabled_profile( sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) ) );
		if ( ! $bundle || ! $profile ) {
			wp_send_json_error( array( 'message' => __( 'Please configure rates and payment profile first.', 'fx-loss-calculator' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified by ajax_requirements(); value sanitized by wc_format_decimal().
		$result = FLCW_Payout_Calculator::estimate( (float) wc_format_decimal( wp_unslash( $_POST['amount'] ?? 0 ) ), FLCW_Currency_Calculator::get_calculation_currency(), $profile, $bundle, FLCW_Currency_Calculator::get_target_currency() );
		$this->send_calculation_response( $result );
	}

	/**
	 * AJAX reverse.
	 */
	public function ajax_reverse_product_price() {
		$this->ajax_requirements();
		$bundle  = FLCW_Rate_Store::get_bundle();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by ajax_requirements() above.
		$profile = FLCW_Payment_Profile_Repository::get_enabled_profile( sanitize_key( wp_unslash( $_POST['profile_id'] ?? '' ) ) );
		if ( ! $bundle || ! $profile ) {
			wp_send_json_error( array( 'message' => __( 'Please configure rates and payment profile first.', 'fx-loss-calculator' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified by ajax_requirements(); value sanitized by wc_format_decimal().
		$result = FLCW_Payout_Calculator::reverse_price( (float) wc_format_decimal( wp_unslash( $_POST['target_cny'] ?? 0 ) ), FLCW_Currency_Calculator::get_calculation_currency(), $profile, $bundle, sanitize_key( wp_unslash( $_POST['rounding_mode'] ?? 'round_exact' ) ), FLCW_Currency_Calculator::get_target_currency() );
		$this->send_calculation_response( $result );
	}

	/**
	 * Send calculation result.
	 *
	 * @param mixed $result Result.
	 */
	private function send_calculation_response( $result ) {
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( $result );
	}

	/**
	 * AJAX checks.
	 */
	private function ajax_requirements() {
		check_ajax_referer( 'flcw_product_calculator', 'nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'fx-loss-calculator' ) ), 403 );
		}
	}

	/**
	 * Require capability.
	 */
	private function require_capability() {
		if ( ! current_user_can( FLCW_WooCommerce_Compat::admin_capability() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'fx-loss-calculator' ) );
		}
	}

	/**
	 * Redirect.
	 *
	 * @param string $page Page.
	 * @param string $message Message.
	 */
	private function redirect( $page, $message ) {
		wp_safe_redirect( add_query_arg( array( 'page' => $page, 'flcw_message' => sanitize_key( $message ) ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
