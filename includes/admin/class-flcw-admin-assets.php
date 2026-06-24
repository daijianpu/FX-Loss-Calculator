<?php
/**
 * Admin assets.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Admin_Assets {
	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue assets.
	 *
	 * @param string $hook Hook.
	 */
	public function enqueue( $hook ) {
		$screen = get_current_screen();
		$is_flcw = false !== strpos( (string) $hook, 'flcw' ) || ( $screen && in_array( $screen->id, array( 'product', 'shop_order', 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) );
		if ( ! $is_flcw ) {
			return;
		}

		wp_enqueue_style( 'dashicons' );
			wp_enqueue_style( 'flcw-admin', FLCW_PLUGIN_URL . 'assets/css/admin.css', array( 'dashicons' ), FLCW_VERSION );
		wp_enqueue_script( 'flcw-admin', FLCW_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), FLCW_VERSION, true );
		wp_localize_script(
			'flcw-admin',
			'flcwAdmin',
			array(
				'i18n' => array(
					'deleteProfilesIntro' => __( 'The selected payment profiles will be deleted after saving:', 'fx-loss-calculator' ),
					'continueConfirm'     => __( 'Continue?', 'fx-loss-calculator' ),
					'unnamedProfile'      => __( 'Unnamed profile', 'fx-loss-calculator' ),
				),
			)
		);

		if ( $screen && 'product' === $screen->id ) {
			$bundle            = FLCW_Rate_Store::get_bundle();
			$store_currency    = FLCW_Currency_Calculator::get_calculation_currency();
			$target_currency   = FLCW_Currency_Calculator::get_target_currency();
			$profile           = FLCW_Payment_Profile_Repository::get_default_profile();
			$status            = FLCW_Rate_Store::get_status();
			$rate_to_target    = $bundle ? FLCW_Currency_Calculator::get_rate( $store_currency, $target_currency, $bundle ) : 0;
			$ready             = $bundle && $profile && ! is_wp_error( $rate_to_target ) && $rate_to_target > 0;
			$rate_target_to_store = $bundle ? FLCW_Currency_Calculator::get_rate( $target_currency, $store_currency, $bundle ) : 0;
			if ( is_wp_error( $rate_target_to_store ) ) {
				$rate_target_to_store = 0;
			}

			$base_host          = wp_parse_url( FLCW_Rate_Store::get_base_url(), PHP_URL_HOST );
			$rate_service_label = $base_host ? strtoupper( sanitize_text_field( $base_host ) ) : 'API.840156.XYZ';
			$updated_raw        = $status['updated_at'] ?? '';
			$updated_display    = '';
			if ( $updated_raw ) {
				$timestamp       = strtotime( $updated_raw );
				$updated_display = $timestamp ? wp_date( 'Y-m-d H:i', $timestamp ) : sanitize_text_field( $updated_raw );
			}

			wp_enqueue_script( 'flcw-product-calculator', FLCW_PLUGIN_URL . 'assets/js/product-calculator.js', array( 'jquery' ), FLCW_VERSION, true );
			wp_localize_script(
				'flcw-product-calculator',
				'flcwProductCalculator',
				array(
					'ajaxurl'              => admin_url( 'admin-ajax.php' ),
					'nonce'                => wp_create_nonce( 'flcw_product_calculator' ),
					'ready'                => (bool) $ready,
					'currency'             => $store_currency,
					'storeCurrency'        => $store_currency,
					'targetCurrency'       => $target_currency,
					'rateToTarget'         => $ready ? (float) $rate_to_target : 0,
					'rateToCny'            => $ready ? (float) $rate_to_target : 0,
					'rateUpdatedAt'        => $status['updated_at'] ?? '',
					'rateTargetToStore'    => $ready ? (float) $rate_target_to_store : 0,
					'rateCnyToStore'       => $ready ? (float) $rate_target_to_store : 0,
					'rateServiceLabel'     => $rate_service_label,
					'rateUpdatedAtDisplay' => $updated_display,
					'storeCurrencyLabel'   => $store_currency,
					'targetCurrencyLabel'  => $target_currency,
					'profile'              => $profile ? array(
						'id'                   => sanitize_key( $profile['id'] ?? '' ),
						'name'                 => sanitize_text_field( $profile['name'] ?? '' ),
						'gateway_fee_percent'  => (float) ( $profile['gateway_fee_percent'] ?? 0 ),
						'gateway_fee_fixed'    => (float) ( $profile['gateway_fee_fixed'] ?? 0 ),
						'withdraw_fee_percent' => (float) ( $profile['withdraw_fee_percent'] ?? 0 ),
						'withdraw_fee_fixed'   => (float) ( $profile['withdraw_fee_fixed'] ?? 0 ),
						'fx_spread_percent'    => (float) ( $profile['fx_spread_percent'] ?? 0 ),
						'other_loss_percent'   => (float) ( $profile['other_loss_percent'] ?? 0 ),
					) : null,
					'priceDecimals'        => function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2,
					'i18n'                 => array(
						'notReady'           => __( 'Please configure rates and payment profile first.', 'fx-loss-calculator' ),
						'iWantToSell'        => __( 'Target', 'fx-loss-calculator' ),
						'targetLabel'        => __( 'Target', 'fx-loss-calculator' ),
						'fill'               => __( 'Fill', 'fx-loss-calculator' ),
						'fillTitle'          => __( 'Fill this WooCommerce price field. The product is not saved until you click Update/Publish.', 'fx-loss-calculator' ),
						'enterTarget'        => __( 'Enter a target amount.', 'fx-loss-calculator' ),
						'invalidConfig'      => __( 'The configured percentage fees are too high to calculate a price.', 'fx-loss-calculator' ),
						'liveRate'           => __( 'live rate', 'fx-loss-calculator' ),
						'updatedTime'        => __( 'Updated', 'fx-loss-calculator' ),
						'fillNotice'         => __( 'Fill buttons only update fields on this page. Click Update/Publish to save the product.', 'fx-loss-calculator' ),
						'loss'               => __( 'LOSS', 'fx-loss-calculator' ),
						'suggestedPrice'     => __( 'Suggested price', 'fx-loss-calculator' ),
						'productPrice'       => __( 'Product price', 'fx-loss-calculator' ),
						'rate'               => __( 'Rate', 'fx-loss-calculator' ),
						'gross'              => __( 'Gross', 'fx-loss-calculator' ),
						'payout'             => __( 'Payout', 'fx-loss-calculator' ),
						'targetPayout'       => __( 'Target payout', 'fx-loss-calculator' ),
						'requiredPreLoss'    => __( 'Required pre-loss target amount', 'fx-loss-calculator' ),
					),
				)
			);
		}

		// Exchange rate charts: only on Rate Service page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page parameter.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'flcw-rate-service' === $page || false !== strpos( (string) $hook, 'flcw-rate-service' ) ) {
			wp_enqueue_style( 'flcw-exchange-rate-admin', FLCW_PLUGIN_URL . 'assets/css/flcw-exchange-rate-admin.css', array(), FLCW_VERSION );
			wp_enqueue_script( 'chart-js', FLCW_PLUGIN_URL . 'assets/vendor/chart.umd.min.js', array(), '4.4.8', true );
			wp_enqueue_script( 'flcw-exchange-rate-charts', FLCW_PLUGIN_URL . 'assets/js/flcw-exchange-rate-charts.js', array( 'chart-js' ), FLCW_VERSION, true );
		}
	}
}
