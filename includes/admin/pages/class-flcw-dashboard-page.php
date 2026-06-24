<?php
/**
 * Dashboard page.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Dashboard_Page {
	/**
	 * Render.
	 */
	public static function render() {
		$status  = FLCW_Rate_Store::get_status();
		$profile = FLCW_Payment_Profile_Repository::get_default_profile();
		$bundle  = FLCW_Rate_Store::get_bundle();
		$calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		$target_currency      = FLCW_Currency_Calculator::get_target_currency();
		$report               = FLCW_Report_Service::get_dashboard_cache();
		self::wrap_start( __( 'FX Loss Calculator', 'fx-loss-calculator' ) );
		self::message();
		FLCW_Formatting::render_disclaimer();

		echo '<div class="flcw-grid">';
		self::render_rate_status_card( $status, $bundle, $calculation_currency, $target_currency );
		self::render_default_profile_summary( $profile, $calculation_currency );
		self::render_setup_status( $status, $profile, $bundle, $calculation_currency, $target_currency, $report );
		echo '</div>';

		FLCW_Admin_Resource_Cards::render( 'dashboard' );

		self::render_report( $report );
		self::wrap_end();
	}

	/**
	 * Render the rate status card with action buttons.
	 *
	 * @param array  $status Status.
	 * @param array|null $bundle Rate bundle.
	 * @param string $calculation_currency Calculation currency.
	 * @param string $target_currency Target currency.
	 */
	private static function render_rate_status_card( $status, $bundle, $calculation_currency, $target_currency ) {
		echo '<div class="flcw-card"><h2>' . esc_html__( 'Rate status', 'fx-loss-calculator' ) . '</h2>';
		echo '<p><span class="flcw-status flcw-status-' . esc_attr( $status['level'] ) . '"></span>' . esc_html( $status['label'] ?? ucfirst( $status['level'] ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Last successful update:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $status['last_success_at'] ?: __( 'Never', 'fx-loss-calculator' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Rate bundle updated at:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $status['updated_at'] ?: __( 'Not available', 'fx-loss-calculator' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Currencies:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $bundle && ! empty( $bundle['currencies'] ) ? count( $bundle['currencies'] ) : 0 ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Calculation currency:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $calculation_currency ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Target currency:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $target_currency ) . '</p>';
		if ( $status['last_error'] ) {
			echo '<p class="flcw-error">' . esc_html( $status['last_error'] ) . '</p>';
		}
		echo '<p class="flcw-card-actions">';
		echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=flcw-rate-service' ) ) . '">' . esc_html__( 'Configure rate service', 'fx-loss-calculator' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=flcw_refresh_rates' ), 'flcw_refresh_rates' ) ) . '">' . esc_html__( 'Refresh rates', 'fx-loss-calculator' ) . '</a>';
		echo '</p>';
		echo '</div>';
	}

	/**
	 * Render cached sales report.
	 *
	 * @param array|null $report Report cache.
	 */
	private static function render_report( $report ) {
		echo '<div class="flcw-card flcw-scroll"><div class="flcw-report-heading"><h2>' . esc_html__( 'Sales & FX Loss Estimate', 'fx-loss-calculator' ) . '</h2>';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=flcw_refresh_dashboard_report' ), 'flcw_refresh_dashboard_report' ) ) . '">' . esc_html__( 'Refresh report', 'fx-loss-calculator' ) . '</a></div>';
		if ( ! $report ) {
			echo '<p>' . esc_html__( 'No cached report yet. Click Refresh report to generate it.', 'fx-loss-calculator' ) . '</p></div>';
			return;
		}

		echo '<p><strong>' . esc_html__( 'Last generated:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $report['generated_at'] ?? '' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr>';
		$headings = array(
			esc_html__( 'Period', 'fx-loss-calculator' ),
			esc_html__( 'Orders', 'fx-loss-calculator' ),
			esc_html__( 'Calculation-currency sales', 'fx-loss-calculator' ),
			esc_html__( 'Converted Sales', 'fx-loss-calculator' ),
			esc_html__( 'Estimated Loss', 'fx-loss-calculator' ),
			esc_html__( 'Estimated Payout', 'fx-loss-calculator' ),
		);
		foreach ( $headings as $heading ) {
			echo '<th>' . esc_html( $heading ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $report['periods'] ?? array() as $period ) {
			echo '<tr><td>' . esc_html( $period['label'] ) . '</td><td>' . esc_html( $period['orders_count'] ) . '</td>';
			echo '<td>' . wp_kses_post( FLCW_Formatting::money( $period['store_sales'], $report['store_currency'] ) ) . '</td>';
			echo '<td>' . wp_kses_post( FLCW_Formatting::money( $period['converted_sales'], $report['target_currency'] ) ) . '</td>';
			echo '<td>' . wp_kses_post( FLCW_Formatting::money( $period['estimated_loss'], $report['target_currency'] ) ) . '</td>';
			echo '<td>' . wp_kses_post( FLCW_Formatting::money( $period['estimated_payout'], $report['target_currency'] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$skipped = (int) ( $report['skipped_orders_count'] ?? 0 );
		if ( $skipped > 0 ) {
			echo '<p class="description">' . esc_html( sprintf(
				/* translators: 1: number of skipped orders, 2: store currency code. */
				__( 'Skipped orders in the report window: %1$d orders with currencies different from the calculation currency %2$s.', 'fx-loss-calculator' ),
				$skipped,
				$report['store_currency'] ?? ''
			) ) . '</p>';
		} else {
			echo '<p class="description">' . esc_html__( 'Skipped orders: 0', 'fx-loss-calculator' ) . '</p>';
		}
		foreach ( $report['warnings'] ?? array() as $warning ) {
			echo '<p class="flcw-error">' . esc_html( $warning ) . '</p>';
		}
		echo '<p class="description">' . esc_html__( 'This report uses completed and processing WooCommerce orders, the current exchange rate, the current target currency, and the current default payout profile. It is an estimate, not an accounting record.', 'fx-loss-calculator' ) . '</p></div>';
	}

	/**
	 * Render the default profile summary card.
	 *
	 * @param array|null $profile Profile.
	 * @param string     $currency Calculation currency.
	 */
	private static function render_default_profile_summary( $profile, $currency ) {
		echo '<div class="flcw-card"><h2>' . esc_html__( 'Default payout profile', 'fx-loss-calculator' ) . '</h2>';
		if ( ! $profile ) {
			echo '<p>' . esc_html__( 'Not configured', 'fx-loss-calculator' ) . '</p>';
		} else {
			echo '<p><strong>' . esc_html( $profile['name'] ?? '' ) . '</strong></p><ul class="flcw-profile-summary-list">';
			echo '<li>' . wp_kses_post(
			esc_html__( 'Gateway fee:', 'fx-loss-calculator' ) . ' ' .
			FLCW_Formatting::percent( $profile['gateway_fee_percent'] ?? 0 ) . ' + ' .
			FLCW_Formatting::money( $profile['gateway_fee_fixed'] ?? 0, $currency )
		) . '</li>';
			echo '<li>' . wp_kses_post(
			esc_html__( 'Withdraw fee:', 'fx-loss-calculator' ) . ' ' .
			FLCW_Formatting::percent( $profile['withdraw_fee_percent'] ?? 0 ) . ' + ' .
			FLCW_Formatting::money( $profile['withdraw_fee_fixed'] ?? 0, $currency )
		) . '</li>';
			echo '<li>' . wp_kses_post(
			esc_html__( 'FX spread:', 'fx-loss-calculator' ) . ' ' .
			FLCW_Formatting::percent( $profile['fx_spread_percent'] ?? 0 )
		) . '</li>';
			echo '<li>' . wp_kses_post(
			esc_html__( 'Other loss:', 'fx-loss-calculator' ) . ' ' .
			FLCW_Formatting::percent( $profile['other_loss_percent'] ?? 0 )
		) . '</li></ul>';
		}
		echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=flcw-payment-profiles' ) ) . '">' . esc_html__( 'Edit payment profiles', 'fx-loss-calculator' ) . '</a></p></div>';
	}

	/**
	 * Render setup status.
	 *
	 * @param array      $status Status.
	 * @param array|null $profile Profile.
	 * @param array|null $bundle Rate bundle.
	 * @param string     $store_currency Calculation currency.
	 * @param string     $target_currency Target currency.
	 * @param array|null $report Report cache.
	 */
	private static function render_setup_status( $status, $profile, $bundle, $store_currency, $target_currency, $report ) {
		$rate_label = $status['label'] ?? __( 'Not ready', 'fx-loss-calculator' );
		$rate_ok    = ! empty( $bundle ) && in_array( $status['level'] ?? 'red', array( 'green', 'yellow' ), true );

		echo '<div class="flcw-card"><h2>' . esc_html__( 'Setup status', 'fx-loss-calculator' ) . '</h2><ul class="flcw-setup-status-list">';
		self::render_status_item( __( 'Rate bundle', 'fx-loss-calculator' ), $rate_label, $rate_ok );
		self::render_status_item( __( 'Calculation currency', 'fx-loss-calculator' ), $store_currency, true );
		self::render_status_item( __( 'Target currency', 'fx-loss-calculator' ), $target_currency, true );
		self::render_status_item( __( 'Default profile', 'fx-loss-calculator' ), $profile ? ( $profile['name'] ?? __( 'Ready', 'fx-loss-calculator' ) ) : __( 'Missing', 'fx-loss-calculator' ), ! empty( $profile ) );
		self::render_status_item( __( 'Dashboard report', 'fx-loss-calculator' ), $report ? __( 'Cached', 'fx-loss-calculator' ) : __( 'Not generated', 'fx-loss-calculator' ), ! empty( $report ) );
		echo '</ul>';
		echo '<p class="flcw-card-actions"><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=flcw_refresh_dashboard_report' ), 'flcw_refresh_dashboard_report' ) ) . '">' . esc_html__( 'Refresh dashboard report', 'fx-loss-calculator' ) . '</a></p>';
		echo '</div>';
	}

	/**
	 * Render one setup status line.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param bool   $ok Positive state.
	 */
	private static function render_status_item( $label, $value, $ok ) {
		echo '<li><strong>' . esc_html( $label ) . ':</strong> <span class="' . esc_attr( $ok ? 'flcw-status-text-ok' : 'flcw-status-text-warning' ) . '">' . esc_html( $value ) . '</span></li>';
	}

	/**
	 * Page wrap start.
	 *
	 * @param string $title Title.
	 * @param string $extra_class Extra class.
	 */
	public static function wrap_start( $title, $extra_class = '' ) {
		$classes = trim( 'wrap flcw-wrap ' . sanitize_html_class( $extra_class ) );
		echo '<div class="' . esc_attr( $classes ) . '"><h1>' . esc_html( $title ) . '</h1>';
	}

	/**
	 * Page wrap end.
	 */
	public static function wrap_end() {
		echo '</div>';
	}

	/**
	 * Message renderer.
	 */
	public static function message() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin notice parameter.
		$message = sanitize_key( wp_unslash( $_GET['flcw_message'] ?? '' ) );
		if ( ! $message ) {
			return;
		}
		$map = array(
			'saved'          => array( 'notice-success', __( 'Settings saved.', 'fx-loss-calculator' ) ),
			'refreshed'      => array( 'notice-success', __( 'Rate bundle refreshed.', 'fx-loss-calculator' ) ),
			'refresh_failed' => array( 'notice-error', __( 'Rate bundle could not be downloaded or validated.', 'fx-loss-calculator' ) ),
			'refresh_locked' => array( 'notice-warning', __( 'Rate refresh is already running. Please try again in a few minutes.', 'fx-loss-calculator' ) ),
			'error'          => array( 'notice-error', __( 'The settings could not be saved.', 'fx-loss-calculator' ) ),
			'report_refreshed' => array( 'notice-success', __( 'Dashboard report refreshed.', 'fx-loss-calculator' ) ),
			'report_failed'    => array( 'notice-error', __( 'Dashboard report could not be generated.', 'fx-loss-calculator' ) ),
			'currency_changed_cache_cleared' => array( 'notice-warning', __( 'Currency settings changed. Dashboard report cache was cleared. Please refresh the dashboard report.', 'fx-loss-calculator' ) ),
			'error_currency_changed_cache_cleared' => array( 'notice-error', __( 'Settings could not be fully saved, but currency settings changed. Dashboard report cache was cleared. Please review the settings and refresh the dashboard report.', 'fx-loss-calculator' ) ),
			'exchange_synced_latest'  => array( 'notice-success', __( 'USD/CNY 24H and latest rate synced. The chart is rendered from local database data.', 'fx-loss-calculator' ) ),
			'exchange_synced_history' => array( 'notice-success', __( 'USD/CNY history synced. The 30D, 360D and 10Y charts are rendered from local database data.', 'fx-loss-calculator' ) ),
			'exchange_synced_history_partial' => array( 'notice-warning', __( 'Some USD/CNY history data could not be synced. Existing local data was kept.', 'fx-loss-calculator' ) ),
			'exchange_sync_failed'    => array( 'notice-error', __( 'USD/CNY chart data could not be synced. Existing local data was kept.', 'fx-loss-calculator' ) ),
			'exchange_sync_locked'    => array( 'notice-warning', __( 'USD/CNY sync is already running. Please try again in a few minutes.', 'fx-loss-calculator' ) ),
			'exchange_charts_initialized' => array( 'notice-success', __( 'USD/CNY charts initialized. Hourly, daily and monthly data have been synced.', 'fx-loss-calculator' ) ),
			'exchange_charts_initialized_partial' => array( 'notice-warning', __( 'USD/CNY charts partially initialized. Some data could not be synced. Existing local data was kept.', 'fx-loss-calculator' ) ),
			'exchange_synced_latest_partial' => array( 'notice-warning', __( 'Latest USD/CNY sample was synced, but 24H history could not be loaded. Existing local chart data was kept.', 'fx-loss-calculator' ) ),
		);
		if ( isset( $map[ $message ] ) ) {
			echo '<div class="notice ' . esc_attr( $map[ $message ][0] ) . '"><p>' . esc_html( $map[ $message ][1] ) . '</p></div>';
		}
	}
}
