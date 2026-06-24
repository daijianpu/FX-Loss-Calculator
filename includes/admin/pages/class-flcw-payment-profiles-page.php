<?php
/**
 * Payment profiles page.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Payment_Profiles_Page {
	/**
	 * Render.
	 */
	public static function render() {
		$profiles = FLCW_Payment_Profile_Repository::get_profiles();
		$default_profile = FLCW_Payment_Profile_Repository::get_default_profile();
		$default  = $default_profile['id'] ?? '';
		$calculation_currency = FLCW_Currency_Calculator::get_calculation_currency();
		FLCW_Dashboard_Page::wrap_start( __( 'Payment Profiles', 'fx-loss-calculator' ), 'flcw-payment-profiles-page' );
		FLCW_Dashboard_Page::message();
		echo '<p>' . esc_html( sprintf(
			/* translators: %s: calculation currency code. */
			__( 'Enter fees for each payout method. Fixed fees use your calculation currency: %s.', 'fx-loss-calculator' ),
			$calculation_currency
		) ) . '</p>';
		echo '<p class="description">' . esc_html( sprintf(
			/* translators: 1: calculation currency code, 2: target currency code. */
			__( 'Calculation currency: %1$s | Target currency: %2$s', 'fx-loss-calculator' ),
			$calculation_currency,
			FLCW_Currency_Calculator::get_target_currency()
		) ) . '</p>';
		echo '<form method="post" class="flcw-payment-profiles-form" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'flcw_save_payment_profiles' );
		echo '<input type="hidden" name="action" value="flcw_save_payment_profiles" />';
		echo '<p class="description flcw-profile-help">' . esc_html__( 'The default enabled profile is used for estimates and reports. Add a profile in the blank row. To delete one, tick Delete and save.', 'fx-loss-calculator' ) . '</p>';
		echo '<p class="description flcw-profile-help">' . esc_html__( 'For product and item estimates, percentage fees work best for amount-based costs. Fixed fees are included in each calculation.', 'fx-loss-calculator' ) . '</p>';

		FLCW_Admin_Resource_Cards::render( 'payment-profiles' );

		echo '<div class="flcw-card flcw-scroll"><table class="widefat striped flcw-profile-table"><thead><tr>';
		$heads = array(
			__( 'Default', 'fx-loss-calculator' ),
			__( 'Enabled', 'fx-loss-calculator' ),
			__( 'Name', 'fx-loss-calculator' ),
			__( 'Gateway %', 'fx-loss-calculator' ),
			sprintf(
				/* translators: %s: calculation currency code. */
				__( 'Gateway Fixed (%s)', 'fx-loss-calculator' ),
				$calculation_currency
			),
			__( 'Withdraw %', 'fx-loss-calculator' ),
			sprintf(
				/* translators: %s: calculation currency code. */
				__( 'Withdraw Fixed (%s)', 'fx-loss-calculator' ),
				$calculation_currency
			),
			__( 'FX Spread %', 'fx-loss-calculator' ),
			__( 'Other Loss %', 'fx-loss-calculator' ),
			__( 'Notes', 'fx-loss-calculator' ),
			__( 'Delete', 'fx-loss-calculator' ),
		);
		foreach ( $heads as $head ) {
			echo '<th>' . esc_html( $head ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$rows = array_merge( $profiles, array( FLCW_Payment_Profile_Repository::new_blank_profile() ) );
		foreach ( $rows as $i => $profile ) {
			self::render_row( $i, $profile, $default );
		}
		echo '</tbody></table></div>';
		submit_button( __( 'Save profiles', 'fx-loss-calculator' ) );
		echo '</form>';
		FLCW_Dashboard_Page::wrap_end();
	}

	/**
	 * Render one profile row.
	 *
	 * @param int    $i Row index.
	 * @param array  $profile Profile.
	 * @param string $default Default id.
	 */
	private static function render_row( $i, array $profile, $default ) {
		$is_new = empty( $profile['id'] );
		echo '<tr>';
		echo '<td>' . ( $is_new ? '&mdash;' : '<input type="radio" name="default_profile_id" value="' . esc_attr( $profile['id'] ) . '" ' . checked( $default, $profile['id'], false ) . ' />' ) . '</td>';
		echo '<td><input type="checkbox" name="profiles[' . esc_attr( $i ) . '][enabled]" value="1" ' . checked( ! empty( $profile['enabled'] ), true, false ) . ' /></td>';
		echo '<td><input type="hidden" name="profiles[' . esc_attr( $i ) . '][id]" value="' . esc_attr( $profile['id'] ) . '" /><input type="text" name="profiles[' . esc_attr( $i ) . '][name]" value="' . esc_attr( $profile['name'] ) . '" placeholder="' . esc_attr__( 'New profile name', 'fx-loss-calculator' ) . '" /></td>';
		foreach ( array( 'gateway_fee_percent', 'gateway_fee_fixed', 'withdraw_fee_percent', 'withdraw_fee_fixed', 'fx_spread_percent', 'other_loss_percent' ) as $field ) {
			echo '<td><input type="number" min="0" step="0.01" name="profiles[' . esc_attr( $i ) . '][' . esc_attr( $field ) . ']" value="' . esc_attr( $profile[ $field ] ) . '" /></td>';
		}
		echo '<td><textarea name="profiles[' . esc_attr( $i ) . '][notes]" rows="2">' . esc_textarea( $profile['notes'] ) . '</textarea></td>';
		echo '<td>' . ( $is_new ? '&mdash;' : '<label><input type="checkbox" class="flcw-profile-delete-checkbox" name="profiles[' . esc_attr( $i ) . '][delete]" value="1" data-profile-name="' . esc_attr( $profile['name'] ) . '" /> ' . esc_html__( 'Delete', 'fx-loss-calculator' ) . '</label>' ) . '</td>';
		echo '</tr>';
	}
}
