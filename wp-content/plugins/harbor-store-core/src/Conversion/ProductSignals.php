<?php
/**
 * Honest purchase signals on product pages: real low-stock counts, delivery estimate,
 * and return-policy reassurance next to the add-to-cart button.
 *
 * (No fake timers or invented "X people are viewing" counters — they erode trust and
 * can breach consumer-protection rules.)
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Conversion;

use Harbor\StoreCore\Shipping\RateCalculator;

defined( 'ABSPATH' ) || exit;

final class ProductSignals {

	public function register(): void {
		add_action( 'woocommerce_single_product_summary', array( $this, 'stock_signal' ), 25 );
		add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'delivery_and_returns' ), 5 );
		add_filter( 'woocommerce_get_availability_text', array( $this, 'availability_text' ), 10, 2 );
	}

	public function stock_signal(): void {
		global $product;
		if ( ! $product instanceof \WC_Product || ! $product->managing_stock() ) {
