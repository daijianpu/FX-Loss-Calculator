<?php
/**
 * Shared admin resource cards.
 *
 * @package FLCW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FLCW_Admin_Resource_Cards {
	/**
	 * Render shared static resource cards.
	 *
	 * @param string $slot Placement identifier.
	 */
	public static function render( $slot = 'default' ) {
		$slot   = sanitize_key( $slot );
		$content = self::get_content();

		echo '<div class="flcw-card flcw-admin-resource-card flcw-admin-resource-card-' . esc_attr( $slot ) . '" data-flcw-resource-slot="' . esc_attr( $slot ) . '">';
		echo '<div class="flcw-admin-resource-heading">';
		echo '<h2>' . esc_html( $content['heading'] ) . '</h2>';
		echo '<p>' . esc_html( $content['description'] ) . '</p>';
		echo '</div>';
		echo '<div class="flcw-admin-resource-grid">';

		foreach ( $content['resources'] as $resource ) {
			self::render_resource_item( $resource );
		}

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render one resource item.
	 *
	 * @param array $resource Resource data.
	 */
	private static function render_resource_item( array $resource ) {
		echo '<div class="flcw-admin-resource-item">';
		echo '<div class="flcw-admin-resource-image-wrap">';
		echo '<img class="flcw-admin-resource-image" src="' . esc_url( $resource['image'] ) . '" alt="' . esc_attr( $resource['image_alt'] ) . '" loading="lazy" />';
		echo '</div>';
		echo '<div class="flcw-admin-resource-body">';
		echo '<h3 class="flcw-admin-resource-title">' . esc_html( $resource['title'] ) . '</h3>';
		echo '<p class="flcw-admin-resource-text">' . esc_html( $resource['text'] ) . '</p>';
		echo '<p class="flcw-admin-resource-action"><a class="button button-primary" href="' . esc_url( $resource['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $resource['button'] ) . '</a></p>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Get content based on target currency.
	 *
	 * @return array
	 */
	private static function get_content() {
		$target_currency = strtoupper( (string) FLCW_Currency_Calculator::get_target_currency() );

		if ( 'CNY' === $target_currency ) {
			return self::get_zh_content();
		}

		return self::get_en_content();
	}

	/**
	 * Chinese content.
	 *
	 * @return array
	 */
	private static function get_zh_content() {
		return array(
			'heading'     => __( '推荐资源', 'fx-loss-calculator' ),
			'description' => __( '以下资源可帮助 WooCommerce 跨境卖家处理收款、建站与问题反馈。', 'fx-loss-calculator' ),
			'resources'   => array(
				array(
					'title'     => __( '跨境收款与公司服务咨询', 'fx-loss-calculator' ),
					'text'      => __( '可咨询香港、美国、新加坡个人户与公司户开户，以及香港、美国公司注册与年审服务，适合跨境收款与海外业务布局。', 'fx-loss-calculator' ),
					'button'    => __( '了解服务', 'fx-loss-calculator' ),
					'url'       => 'https://example.com/bank-account',
					'image'     => FLCW_PLUGIN_URL . 'assets/images/admin-resource-bank.png',
					'image_alt' => __( 'Cross-border payout and company service resource', 'fx-loss-calculator' ),
				),
				array(
					'title'     => __( 'WordPress / WooCommerce 独立站开发', 'fx-loss-calculator' ),
					'text'      => __( '专注跨境电商独立站搭建、功能定制与插件开发，帮助卖家打造稳定、高效、可扩展的 WooCommerce 运营系统。', 'fx-loss-calculator' ),
					'button'    => __( '了解开发服务', 'fx-loss-calculator' ),
					'url'       => 'https://example.com/woocommerce-development',
					'image'     => FLCW_PLUGIN_URL . 'assets/images/admin-resource-woocommerce.png',
					'image_alt' => __( 'WordPress and WooCommerce development resource', 'fx-loss-calculator' ),
				),
				array(
					'title'     => __( '反馈问题 / 提交 BUG', 'fx-loss-calculator' ),
					'text'      => __( '使用过程中如遇到问题，或有功能优化建议，欢迎提交反馈。我们会认真评估，并在后续版本中持续改进。', 'fx-loss-calculator' ),
					'button'    => __( '联系我们', 'fx-loss-calculator' ),
					'url'       => 'https://example.com/contact',
					'image'     => FLCW_PLUGIN_URL . 'assets/images/admin-resource-feedback.png',
					'image_alt' => __( 'Feedback and bug report resource', 'fx-loss-calculator' ),
				),
			),
		);
	}

	/**
	 * English content.
	 *
	 * @return array
	 */
	private static function get_en_content() {
		return array(
			'heading'     => __( 'Useful Resources', 'fx-loss-calculator' ),
			'description' => __( 'Optional resources for cross-border payouts, store development, and product feedback.', 'fx-loss-calculator' ),
			'resources'   => array(
				array(
					'title'     => __( 'Cross-border payout and company services', 'fx-loss-calculator' ),
					'text'      => __( 'Need help with overseas bank accounts or company maintenance? View optional resources for Hong Kong, US, and Singapore payout setups.', 'fx-loss-calculator' ),
					'button'    => __( 'Learn more', 'fx-loss-calculator' ),
					'url'       => 'https://example.com/bank-account',
					'image'     => FLCW_PLUGIN_URL . 'assets/images/admin-resource-bank.png',
					'image_alt' => __( 'Cross-border payout and company service resource', 'fx-loss-calculator' ),
				),
				array(
					'title'     => __( 'WordPress / WooCommerce store development', 'fx-loss-calculator' ),
					'text'      => __( 'Custom WordPress and WooCommerce development for cross-border sellers, including store setup, feature customization, and plugin development.', 'fx-loss-calculator' ),
					'button'    => __( 'Learn more', 'fx-loss-calculator' ),
					'url'       => 'https://example.com/woocommerce-development',
					'image'     => FLCW_PLUGIN_URL . 'assets/images/admin-resource-woocommerce.png',
					'image_alt' => __( 'WordPress and WooCommerce development resource', 'fx-loss-calculator' ),
				),
				array(
					'title'     => __( 'Feedback and bug reports', 'fx-loss-calculator' ),
					'text'      => __( 'Found a problem or have a suggestion? Send feedback so we can review it and improve future versions.', 'fx-loss-calculator' ),
					'button'    => __( 'Contact us', 'fx-loss-calculator' ),
					'url'       => 'https://example.com/contact',
					'image'     => FLCW_PLUGIN_URL . 'assets/images/admin-resource-feedback.png',
					'image_alt' => __( 'Feedback and bug report resource', 'fx-loss-calculator' ),
				),
			),
		);
	}
}