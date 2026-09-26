<?php
/**
 * One-click order bump on the checkout ("Add a Gear Care Kit for $16.15?").
 *
 * The checkbox lives inside the order review fragment, so WooCommerce's own
 * update_order_review AJAX round-trip adds/removes the item and re-prices totals —
 * no custom endpoint, works with every gateway.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Checkout;

use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class OrderBump {

	private const FLAG = 'harbor_bump';

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'render' ), 1 );
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'sync' ), 20 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_discount' ), 20 );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'label' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'tag_line_item' ), 10, 3 );
	}

	private function product(): ?\WC_Product {
		$sku = $this->settings->string( 'order_bump_product_sku' );
		if ( '' === $sku ) {
			return null;
		}
		$product = wc_get_product( wc_get_product_id_by_sku( $sku ) );
		return ( $product && $product->is_purchasable() && $product->is_in_stock() ) ? $product : null;
	}

	private function bump_key_in_cart(): ?string {
		foreach ( WC()->cart->get_cart() as $key => $item ) {
