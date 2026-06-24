<?php
/**
 * Order editor panel.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Order_Panel {
	/**
	 * Order currently rendered in the editor.
	 *
	 * @var WC_Order|null
	 */
	private $current_order;

	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'add_meta_boxes_shop_order', array( $this, 'add_meta_box' ) );
		add_action( 'add_meta_boxes_woocommerce_page_wc-orders', array( $this, 'add_meta_box' ) );
		add_action( 'woocommerce_admin_order_totals_after_total', array( $this, 'render_order_total_inline_estimate' ), 20, 1 );
		add_action( 'admin_footer', array( $this, 'render_order_item_fx_estimate_script' ) );
	}

	/**
	 * Render an estimate below Order Total.
	 *
	 * @param mixed $order_id Order ID or object.
	 */
	public function render_order_total_inline_estimate( $order_id ) {
		$order = is_object( $order_id ) && method_exists( $order_id, 'get_total' )
			? $order_id
			: ( function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : null );
		$this->current_order = $order;
		$profile = $this->resolve_selected_profile();
		$summary = FLCW_Estimate_Display::build_payout_summary_from_order( $order, $profile );

		if ( is_wp_error( $summary ) ) {
			if ( 'flcw_order_currency_mismatch' !== $summary->get_error_code() ) {
				return;
			}
			$content = FLCW_Estimate_Display::render_skipped( $summary->get_error_message() );
		} else {
			$content = FLCW_Estimate_Display::render_order_total_summary( $summary );
		}

		echo '<tr class="flcw-order-total-estimate-row"><td class="label">' . esc_html__( 'FX estimate:', 'fx-loss-calculator' ) . '</td><td width="1%"></td><td class="total">' . wp_kses_post( $content ) . '</td></tr>';
	}

	/**
	 * Append payout estimates below each order line total.
	 */
	public function render_order_item_fx_estimate_script() {
		if ( ! $this->is_order_edit_screen() ) {
			return;
		}

		$order = $this->resolve_current_admin_order();
		if ( ! $order || ! method_exists( $order, 'get_items' ) || ! method_exists( $order, 'get_currency' ) ) {
			return;
		}

		$profile = $this->resolve_selected_profile();
		if ( ! $profile ) {
			return;
		}

		$estimates = array();
		foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
			if ( ! is_object( $item ) || ! method_exists( $item, 'get_total' ) ) {
				continue;
			}
			$summary = FLCW_Estimate_Display::build_item_payout_summary( (float) $item->get_total(), $order->get_currency(), $profile );
			if ( is_wp_error( $summary ) ) {
				continue;
			}
			$estimates[ (string) absint( $item_id ) ] = FLCW_Estimate_Display::render_item_payout_summary( $summary );
		}

		if ( ! $estimates ) {
			return;
		}
		?>
		<script>
		jQuery(function ($) {
			var estimates = <?php echo wp_json_encode( $estimates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded JSON consumed by local admin script. ?>;
			$.each(estimates, function (itemId, html) {
				var safeItemId = String(itemId).replace(/[^0-9]/g, '');
				if (!safeItemId) {
					return;
				}

				var $row = $('tr.item[data-order_item_id="' + safeItemId + '"]').first();
				if (!$row.length) {
					return;
				}

				var $target = $row.find('td.line_cost .view').first();
				if (!$target.length) {
					$target = $row.find('td.line_cost').first();
				}

				if ($target.length && !$target.find('.flcw-order-item-fx-estimate').length) {
					$target.append(html);
				}
			});
		});
		</script>
		<?php
	}

	/**
	 * Check whether the current admin screen is an order edit screen.
	 *
	 * @return bool
	 */
	private function is_order_edit_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$screen_id = $screen ? (string) $screen->id : '';

		if ( 'shop_order' === $screen_id ) {
			return true;
		}

		if ( 'woocommerce_page_wc-orders' !== $screen_id ) {
			return false;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin screen context.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		$order_id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return 'edit' === $action && $order_id > 0;
	}

	/**
	 * Resolve the order currently open in the admin editor.
	 *
	 * The item-line estimate script runs in admin_footer, where WooCommerce may
	 * not pass an order object. Prefer the order captured by existing hooks, then
	 * fall back to WooCommerce globals, post context, and finally the sanitized
	 * read-only admin request arguments used by HPOS and legacy order screens.
	 *
	 * @return WC_Order|null
	 */
	private function resolve_current_admin_order() {
		if ( $this->current_order && is_object( $this->current_order ) && method_exists( $this->current_order, 'get_total' ) ) {
			return $this->current_order;
		}

		global $theorder;
		if ( is_object( $theorder ) && method_exists( $theorder, 'get_total' ) ) {
			$this->current_order = $theorder;
			return $theorder;
		}

		global $post;
		if ( is_object( $post ) && isset( $post->ID ) && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( (int) $post->ID );
			if ( $order ) {
				$this->current_order = $order;
				return $order;
			}
		}

		if ( ! function_exists( 'wc_get_order' ) ) {
			return null;
		}

		$order_id = 0;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only admin screen context for resolving the currently open order.
		if ( isset( $_GET['id'] ) ) {
			$order_id = absint( wp_unslash( $_GET['id'] ) );
		} elseif ( isset( $_GET['post'] ) ) {
			$order_id = absint( wp_unslash( $_GET['post'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! $order_id ) {
			return null;
		}

		$order = wc_get_order( $order_id );
		if ( $order ) {
			$this->current_order = $order;
			return $order;
		}

		return null;
	}

	/**
	 * Resolve the currently selected payment profile from GET parameter or default.
	 *
	 * @return array|null
	 */
	private function resolve_selected_profile() {
		$default_profile = FLCW_Payment_Profile_Repository::get_default_profile();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only GET for profile selection in order editor.
		$profile_id = sanitize_key( wp_unslash( $_GET['flcw_profile_id'] ?? ( $default_profile['id'] ?? '' ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return FLCW_Payment_Profile_Repository::get_enabled_profile( $profile_id ) ?: $default_profile;
	}

	/**
	 * Add meta box.
	 */
	public function add_meta_box() {
		add_meta_box( 'flcw_order_calculator', __( 'FX Loss Calculator', 'fx-loss-calculator' ), array( $this, 'render' ), null, 'side', 'default' );
	}

	/**
	 * Render panel.
	 *
	 * @param mixed $post_or_order Post or order.
	 */
	public function render( $post_or_order ) {
		$order = $this->resolve_order( $post_or_order );
		if ( ! $order ) {
			echo '<p>' . esc_html__( 'Order could not be loaded.', 'fx-loss-calculator' ) . '</p>';
			return;
		}
		$this->current_order = $order;

		$profiles = FLCW_Payment_Profile_Repository::get_enabled_profiles();
		$profile  = $this->resolve_selected_profile();
		$estimate = $profile ? FLCW_Order_Estimator::estimate_order( $order, $profile ) : new WP_Error( 'flcw_no_profile', __( 'Please configure at least one payment profile.', 'fx-loss-calculator' ) );
		$status               = FLCW_Rate_Store::get_status();
		$calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		$target_currency      = FLCW_Currency_Calculator::get_target_currency();

		echo '<div class="flcw-order-box">';
		echo '<p><strong>' . esc_html__( 'Order currency:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $order->get_currency() ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Calculation currency:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $calculation_currency ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Target currency:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $target_currency ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Order total:', 'fx-loss-calculator' ) . '</strong> ' . wp_kses_post( FLCW_Formatting::money( $order->get_total(), $order->get_currency() ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Rate updated:', 'fx-loss-calculator' ) . '</strong> ' . esc_html( $status['updated_at'] ?: __( 'Not available', 'fx-loss-calculator' ) ) . '</p>';

		echo '<form method="get">';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only form action regeneration with sanitized values.
		foreach ( $_GET as $key => $value ) {
			if ( 'flcw_profile_id' === $key ) {
				continue;
			}
			if ( is_array( $value ) ) {
				continue;
			}
			echo '<input type="hidden" name="' . esc_attr( sanitize_key( $key ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $value ) ) ) . '" />';
		}
		echo '<p><label>' . esc_html__( 'Payment profile', 'fx-loss-calculator' ) . '</label><select class="widefat" name="flcw_profile_id" onchange="this.form.submit()">';
		foreach ( $profiles as $item ) {
			echo '<option value="' . esc_attr( $item['id'] ) . '" ' . selected( $profile['id'] ?? '', $item['id'], false ) . '>' . esc_html( $item['name'] ) . '</option>';
		}
		echo '</select></p></form>';

		if ( is_wp_error( $estimate ) ) {
			echo '<p class="flcw-error">' . esc_html( $estimate->get_error_message() ) . '</p>';
			if ( 'flcw_order_currency_mismatch' === $estimate->get_error_code() ) {
				echo '<p class="description">' . esc_html__( 'Orders in a different currency are skipped to avoid misleading estimates.', 'fx-loss-calculator' ) . '</p>';
			}
		} elseif ( ! empty( $estimate ) ) {
			echo '<table class="widefat striped"><tbody>';
			echo '<tr><td>' . esc_html__( 'Estimated payout', 'fx-loss-calculator' ) . '</td><td>' . wp_kses_post( FLCW_Formatting::money( $estimate['final_target'] ?? $estimate['final_cny'], $target_currency ) ) . '</td></tr>';
			echo '<tr><td>' . esc_html__( 'Estimated loss', 'fx-loss-calculator' ) . '</td><td>' . wp_kses_post( FLCW_Formatting::money( $estimate['estimated_loss_target'] ?? $estimate['estimated_loss_cny'], $target_currency ) ) . '</td></tr>';
			echo '<tr><td>' . esc_html__( 'Effective loss', 'fx-loss-calculator' ) . '</td><td>' . wp_kses_post( FLCW_Formatting::percent( $estimate['effective_loss_percent'] ) ) . '</td></tr>';
			echo '</tbody></table>';
		}
		echo '<p class="description">' . esc_html__( 'This is an estimate using current cached rates, not a historical settlement record.', 'fx-loss-calculator' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Resolve order.
	 *
	 * Meta box callbacks already receive either a WC_Order-compatible object
	 * on the HPOS order screen or a WP_Post-compatible object on the legacy
	 * order edit screen. Do not read order IDs from $_GET here: those admin
	 * query arguments are read-only context, but direct superglobal access still
	 * triggers WordPress.Security.NonceVerification.Recommended in Plugin Check.
	 *
	 * @param mixed $post_or_order Post or order object.
	 * @return WC_Order|null
	 */
	private function resolve_order( $post_or_order ) {
		if ( is_object( $post_or_order ) && method_exists( $post_or_order, 'get_id' ) && method_exists( $post_or_order, 'get_total' ) ) {
			return $post_or_order;
		}

		$id = 0;
		if ( is_object( $post_or_order ) && isset( $post_or_order->ID ) ) {
			$id = (int) $post_or_order->ID;
		}

		if ( ! $id ) {
			global $post;
			if ( is_object( $post ) && isset( $post->ID ) ) {
				$id = (int) $post->ID;
			}
		}

		return $id && function_exists( 'wc_get_order' ) ? wc_get_order( $id ) : null;
	}
}
