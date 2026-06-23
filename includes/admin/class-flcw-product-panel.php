<?php
/**
 * Product editor panel.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Product_Panel {
	/**
	 * Hooks.
	 */
	public function hooks() {
		add_action( 'woocommerce_product_options_pricing', array( $this, 'render_inline_pricing_assistant_marker' ), 99 );
	}

	/**
	 * Render the marker used by the inline pricing assistant.
	 */
	public function render_inline_pricing_assistant_marker() {
		$product_id = get_the_ID();
		if ( ! $product_id ) {
			return;
		}

		echo '<div id="flcw-inline-pricing-assistant-marker" class="flcw-inline-pricing-assistant-marker" data-product-id="' . esc_attr( $product_id ) . '"></div>';
		echo '<p class="form-field flcw-price-assistant-note">';
		echo '<span class="description">' . esc_html__( 'Loading rate information...', 'fx-loss-calculator' ) . '</span>';
		echo '</p>';
	}
}
