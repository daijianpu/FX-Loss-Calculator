<?php
/**
 * Exchange rate chart rendering service.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Exchange_Rate_Chart_Service {
	/**
	 * Render the USD/CNY Reference Charts section at the bottom of Rate Service page.
	 */
	public static function render_rate_service_charts() {
		$hourly  = FLCW_Exchange_Rate_Repository::get_hourly_points( 'USD/CNY', 24 );
		$daily30 = FLCW_Exchange_Rate_Repository::get_daily_points( 'USD/CNY', 30 );
		$daily360 = FLCW_Exchange_Rate_Repository::get_daily_points( 'USD/CNY', 360 );
		$monthly = FLCW_Exchange_Rate_Repository::get_monthly_points( 'USD/CNY', 120 );

		$count_hourly  = FLCW_Exchange_Rate_Repository::count_points( 'USD/CNY', 'hourly' );
		$count_daily   = FLCW_Exchange_Rate_Repository::count_points( 'USD/CNY', 'daily' );
		$count_monthly = FLCW_Exchange_Rate_Repository::count_points( 'USD/CNY', 'monthly' );

		$payload = array(
			'latest' => FLCW_Exchange_Rate_Repository::get_latest_hourly( 'USD/CNY' ),
			'charts' => array(
				'hourly24'  => self::format_points_for_js( array_reverse( $hourly ), 'hourly' ),
				'daily30'   => self::format_points_for_js( array_reverse( $daily30 ), 'daily' ),
				'daily360'  => self::format_points_for_js( array_reverse( $daily360 ), 'daily' ),
				'monthly10y' => self::format_points_for_js( array_reverse( $monthly ), 'monthly' ),
			),
			'counts' => array(
				'hourly'  => $count_hourly,
				'daily'   => $count_daily,
				'monthly' => $count_monthly,
			),
			'i18n'   => array(
				'usdCny'           => esc_html__( 'USD/CNY', 'fx-loss-calculator' ),
				'cnyUsd'           => esc_html__( 'CNY/USD', 'fx-loss-calculator' ),
				'changePercent'    => esc_html__( 'Change %', 'fx-loss-calculator' ),
				'last24Hours'      => esc_html__( 'Last 24 Hours USD/CNY', 'fx-loss-calculator' ),
				'last30Days'       => esc_html__( 'Last 30 Days USD/CNY', 'fx-loss-calculator' ),
				'last360Days'      => esc_html__( 'Last 360 Days USD/CNY', 'fx-loss-calculator' ),
				'last10Years'      => esc_html__( 'Last 10 Years USD/CNY Monthly Reference Rate', 'fx-loss-calculator' ),
				'stale'            => esc_html__( 'Stale data', 'fx-loss-calculator' ),
			),
		);

		?>
		<div class="flcw-exchange-rate-charts">
			<h2><?php echo esc_html__( 'USD/CNY Reference Charts', 'fx-loss-calculator' ); ?></h2>
			<p class="description"><?php echo esc_html__( 'These charts show USD/CNY reference history only. They do not change your selected calculation currency or target currency.', 'fx-loss-calculator' ); ?></p>

			<p class="flcw-exchange-rate-counts">
				<?php
				printf(
					/* translators: 1: hourly count, 2: daily count, 3: monthly count */
					esc_html__( 'Local data — Hourly: %1$d | Daily: %2$d | Monthly: %3$d', 'fx-loss-calculator' ),
					(int) $count_hourly,
					(int) $count_daily,
					(int) $count_monthly
				);
				?>
			</p>

			<?php self::render_sync_error(); ?>

			<div class="flcw-exchange-rate-actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
					<?php wp_nonce_field( 'flcw_sync_exchange_initialize' ); ?>
					<input type="hidden" name="action" value="flcw_sync_exchange_initialize" />
					<?php submit_button( __( 'Initialize USD/CNY charts', 'fx-loss-calculator' ), 'primary', '', false ); ?>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline; margin-left:8px">
					<?php wp_nonce_field( 'flcw_sync_exchange_latest' ); ?>
					<input type="hidden" name="action" value="flcw_sync_exchange_latest" />
					<?php submit_button( __( 'Sync 24H/latest USD/CNY', 'fx-loss-calculator' ), 'secondary', '', false ); ?>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline; margin-left:8px">
					<?php wp_nonce_field( 'flcw_sync_exchange_history' ); ?>
					<input type="hidden" name="action" value="flcw_sync_exchange_history" />
					<?php submit_button( __( 'Sync USD/CNY history', 'fx-loss-calculator' ), 'secondary', '', false ); ?>
				</form>
			</div>

			<?php self::render_chart_card( 'hourly24', $payload ); ?>
			<?php self::render_chart_card( 'daily30', $payload ); ?>
			<?php self::render_chart_card( 'daily360', $payload ); ?>
			<?php self::render_chart_card( 'monthly10y', $payload ); ?>
		</div>

		<script>
		window.flcwExchangeRateCharts = <?php echo wp_json_encode( $payload ); ?>;
		</script>
		<?php
	}

	/**
	 * Render last sync error if available.
	 */
	private static function render_sync_error() {
		$error    = get_option( 'flcw_exchange_rate_last_error', '' );
		$error_at = get_option( 'flcw_exchange_rate_last_error_at', '' );
		if ( ! $error ) {
			return;
		}
		echo '<div class="notice notice-warning inline" style="margin:8px 0"><p>';
		if ( $error_at ) {
			printf(
				/* translators: 1: error time, 2: error message */
				esc_html__( 'Last chart sync error (%1$s): %2$s', 'fx-loss-calculator' ),
				esc_html( $error_at ),
				esc_html( $error )
			);
		} else {
			printf(
				/* translators: %s: error message */
				esc_html__( 'Last chart sync error: %s', 'fx-loss-calculator' ),
				esc_html( $error )
			);
		}
		echo '</p></div>';
	}

	/**
	 * Render one chart card.
	 *
	 * @param string $key     Chart key.
	 * @param array  $payload Full payload.
	 */
	private static function render_chart_card( $key, $payload ) {
		$data     = $payload['charts'][ $key ] ?? array();
		$i18n     = $payload['i18n'];
		$titles   = array(
			'hourly24'  => $i18n['last24Hours'],
			'daily30'   => $i18n['last30Days'],
			'daily360'  => $i18n['last360Days'],
			'monthly10y' => $i18n['last10Years'],
		);
		$title    = $titles[ $key ] ?? $key;
		$has_data = count( $data ) >= 2;

		echo '<div class="flcw-exchange-rate-chart-card">';
		echo '<div class="flcw-exchange-rate-chart-header"><h3>' . esc_html( $title ) . '</h3></div>';
		echo '<div class="flcw-exchange-rate-chart-meta">';
		if ( $has_data ) {
			$latest = end( $data );
			echo '<span class="flcw-exchange-rate-meta-rate">';
			printf(
				/* translators: %s: latest USD/CNY rate value. */
				esc_html__( 'Latest: 1 USD = %s CNY', 'fx-loss-calculator' ),
				esc_html( $latest['rate'] )
			);
			echo '</span>';
		}
		echo '</div>';

		$empty_msg = self::get_empty_message( $key, $payload['counts'] );
		if ( ! $has_data ) {
			echo '<div class="flcw-exchange-rate-empty"><p>' . esc_html( $empty_msg ) . '</p></div>';
		} else {
			echo '<div class="flcw-exchange-rate-chart-canvas"><canvas id="flcw-chart-' . esc_attr( $key ) . '" width="800" height="260"></canvas></div>';
		}

		echo '</div>';
	}

	/**
	 * Get contextual empty state message per chart type.
	 *
	 * @param string $key    Chart key.
	 * @param array  $counts Data counts.
	 * @return string
	 */
	private static function get_empty_message( $key, $counts ) {
		if ( 'hourly24' === $key ) {
			if ( 0 === $counts['hourly'] ) {
				return esc_html__( 'No hourly USD/CNY data yet. Click "Sync 24H/latest USD/CNY" or "Initialize USD/CNY charts".', 'fx-loss-calculator' );
			}
			if ( 1 === $counts['hourly'] ) {
				return esc_html__( 'Only one hourly sample is available. Click "Sync 24H/latest USD/CNY" or wait for the next hourly sync.', 'fx-loss-calculator' );
			}
		}
		if ( in_array( $key, array( 'daily30', 'daily360' ), true ) && 0 === $counts['daily'] ) {
			return esc_html__( 'No daily USD/CNY history yet. Click "Sync USD/CNY history".', 'fx-loss-calculator' );
		}
		if ( 'monthly10y' === $key && 0 === $counts['monthly'] ) {
			return esc_html__( 'No monthly USD/CNY history yet. Click "Sync USD/CNY history".', 'fx-loss-calculator' );
		}
		return esc_html__( 'Not enough data points to draw this chart yet.', 'fx-loss-calculator' );
	}

	/**
	 * Format DB rows for Chart.js consumption.
	 *
	 * @param array  $points DB rows.
	 * @param string $type   hourly|daily|monthly.
	 * @return array
	 */
	private static function format_points_for_js( $points, $type ) {
		$result = array();
		foreach ( $points as $p ) {
			$rate         = (float) $p['rate'];
			$inverse_rate = (float) $p['inverse_rate'];
			$period_key   = sanitize_text_field( $p['period_key'] ?? '' );
			$label        = $period_key;

			if ( 'hourly' === $type ) {
				$dt = date_create_from_format( 'Y-m-d-H', $period_key, wp_timezone() );
				$label = $dt ? wp_date( 'm-d H:00', $dt->getTimestamp() ) : $period_key;
			} elseif ( 'monthly' === $type ) {
				$dt = date_create_from_format( 'Y-m', $period_key, wp_timezone() );
				$label = $dt ? wp_date( 'Y-m', $dt->getTimestamp() ) : $period_key;
			}

			$result[] = array(
				'label'        => $label,
				'rate'         => $rate,
				'inverse_rate' => $inverse_rate > 0 ? $inverse_rate : ( $rate > 0 ? 1 / $rate : 0 ),
				'source'       => sanitize_text_field( $p['source'] ?? '' ),
				'sourceMethod' => sanitize_text_field( $p['source_method'] ?? '' ),
				'is_stale'     => ! empty( $p['is_stale'] ),
			);
		}
		return $result;
	}
}