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

// Sticky add-to-cart bar on mobile once the main button scrolls away.
add_action(
	'woocommerce_after_single_product',
	static function (): void {
		global $product;
		if ( $product instanceof WC_Product && $product->is_purchasable() && $product->is_in_stock() ) {
			get_template_part( 'template-parts/sticky-atc', null, array( 'product' => $product ) );
		}
	}
);

// Variable products: show the price range as "From $X" — clearer than "$X – $Y".
add_filter(
	'woocommerce_variable_price_html',
	static function ( string $html, WC_Product_Variable $product ): string {
		$min = $product->get_variation_price( 'min', true );
		$max = $product->get_variation_price( 'max', true );
		/* translators: %s: lowest price */
		return $min !== $max ? sprintf( __( 'From %s', 'harbor-elementor' ), wc_price( $min ) ) : $html;
	},
	10,
	2
);

/* ---------- Archives ---------- */

add_filter( 'loop_shop_per_page', static fn() => 24 );

// Show "Sale" as the actual saving — concrete numbers convert better than a generic badge.
add_filter(
	'woocommerce_sale_flash',
	static function ( string $html, $post, WC_Product $product ): string {
		if ( $product->is_type( 'simple' ) && $product->get_regular_price() ) {
			$pct = round( 100 - ( (float) $product->get_sale_price() / (float) $product->get_regular_price() * 100 ) );
			/* translators: %d: percent off */
			return '<span class="onsale">' . esc_html( sprintf( __( 'Save %d%%', 'harbor-elementor' ), $pct ) ) . '</span>';
		}
		return $html;
	},
	10,
	3
);

// Lazy-load archive images below the first row; the first 3 load eagerly for LCP.
add_filter(
	'woocommerce_product_get_image',
	static function ( string $html ): string {
		static $i = 0;
		if ( is_admin() || ! ( is_shop() || is_product_taxonomy() ) ) {
			return $html;
		}
		++$i;
		return $i <= 3 ? str_replace( 'loading="lazy"', 'loading="eager" fetchpriority="high"', $html ) : $html;
	}
);

/* ---------- Cart ---------- */

// Cross-sells after the cart table, limited to 3 to avoid choice overload.
add_filter( 'woocommerce_cross_sells_total', static fn() => 3 );
add_filter( 'woocommerce_cross_sells_columns', static fn() => 3 );

// "Continue shopping" goes back to the last category viewed, not the shop root.
add_filter(
	'woocommerce_continue_shopping_redirect',
	static function ( string $url ): string {
		$ref = wp_get_referer();
		return $ref && str_contains( $ref, home_url() ) ? $ref : $url;
	}
);

/* ---------- Header cart count (AJAX fragment) ---------- */

function harbor_cart_count_html(): string {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return sprintf(
		'<a class="harbor-cart-link" href="%1$s" aria-label="%2$s"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM6.2 6l.6 3H20l-1.6 7H8.1L5.3 3H2V1h4.9l.7 3H22v2Z"/></svg><span class="harbor-cart-count" %3$s>%4$d</span></a>',
		esc_url( wc_get_cart_url() ),
		/* translators: %d: item count */
		esc_attr( sprintf( _n( 'Cart, %d item', 'Cart, %d items', $count, 'harbor-elementor' ), $count ) ),
		$count ? '' : 'hidden',
		(int) $count
	);
}
add_shortcode( 'harbor_cart_link', 'harbor_cart_count_html' );
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( array $fragments ): array {
		$fragments['a.harbor-cart-link'] = harbor_cart_count_html();
		return $fragments;
	}
);
