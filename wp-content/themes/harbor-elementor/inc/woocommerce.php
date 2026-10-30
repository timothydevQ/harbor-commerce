<?php
/**
 * WooCommerce presentation: product page layout, sticky add-to-cart, cart and archives.
 * Uses hooks rather than template overrides wherever possible so WooCommerce updates
 * don't leave outdated templates behind (check WooCommerce → Status → Templates).
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* ---------- Product page ---------- */

// Reviews summary directly under the title (social proof where the eye lands first).
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 6 );

// Meta (SKU/categories) is noise in the buy box — move it below the tabs.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
add_action( 'woocommerce_after_single_product_summary', 'woocommerce_template_single_meta', 12 );

// Rename tabs to answer real questions.
add_filter(
	'woocommerce_product_tabs',
	static function ( array $tabs ): array {
		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['title'] = __( 'Details', 'harbor-elementor' );
		}
		if ( isset( $tabs['additional_information'] ) ) {
			$tabs['additional_information']['title'] = __( 'Specs', 'harbor-elementor' );
		}
		$tabs['shipping_returns'] = array(
			'title'    => __( 'Shipping & returns', 'harbor-elementor' ),
			'priority' => 25,
			'callback' => static function (): void {
				get_template_part( 'template-parts/shipping-returns' );
			},
		);
		return $tabs;
	}
);

