<?php
/**
 * Free-shipping progress bar — cart, mini-cart (live via fragments), shortcode and Elementor widget.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Conversion;

use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class FreeShippingBar {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_before_cart_table', array( $this, 'echo_bar' ) );
		add_action( 'woocommerce_before_mini_cart_contents', array( $this, 'echo_bar' ) );
		add_action( 'woocommerce_review_order_before_cart_contents', array( $this, 'echo_bar_row' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'fragment' ) );
		add_shortcode( 'harbor_free_shipping_bar', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'styles' ) );
	}

	public function styles(): void {
		wp_register_style( 'harbor-store', HARBOR_CORE_URL . 'assets/css/store.css', array(), HARBOR_CORE_VERSION );
		if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() ) ) {
			wp_enqueue_style( 'harbor-store' );
		}
	}

	private function subtotal(): float {
		if ( ! WC()->cart ) {
			return 0.0;
		}
		// Compare against what the customer sees: subtotal after coupons, before shipping.
		return (float) WC()->cart->get_displayed_subtotal() - (float) WC()->cart->get_discount_total();
	}

