<?php
/**
 * GA4 e-commerce funnel events via dataLayer (works with GTM or direct gtag).
 *
 * view_item → add_to_cart → view_cart → begin_checkout → add_shipping_info → purchase.
 * Purchase fires once per order (meta flag) so thank-you page reloads don't double count revenue.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Conversion;

use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class FunnelTracker {

	/** @var list<array<string,mixed>> */
	private array $events = array();

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'wp_head', array( $this, 'bootstrap' ), 1 );
		add_action( 'woocommerce_after_single_product', array( $this, 'view_item' ) );
		add_action( 'woocommerce_after_cart', array( $this, 'view_cart' ) );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'begin_checkout' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'purchase' ) );
		add_action( 'wp_footer', array( $this, 'flush' ), 99 );
		add_action( 'wp_enqueue_scripts', array( $this, 'script' ) );
	}

	public function bootstrap(): void {
		$id = $this->settings->string( 'ga4_measurement_id' );
		echo "<script>window.dataLayer=window.dataLayer||[];</script>\n";
		if ( preg_match( '/^G-[A-Z0-9]+$/', $id ) ) {
			printf(
				'<script async src="https://www.googletagmanager.com/gtag/js?id=%1$s"></script><script>function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","%1$s");</script>' . "\n",
				esc_attr( $id )
			);
		}
	}

	/** @return array<string,mixed> */
	public static function item( \WC_Product $product, int $qty = 1, ?float $price = null ): array {
		$cats = wp_get_post_terms( $product->get_parent_id() ?: $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
		return array_filter(
			array(
				'item_id'       => $product->get_sku() ?: (string) $product->get_id(),
				'item_name'     => $product->get_name(),
				'item_category' => is_array( $cats ) ? ( $cats[0] ?? null ) : null,
				'item_variant'  => $product->is_type( 'variation' ) ? wc_get_formatted_variation( $product, true, false ) : null,
				'price'         => round( $price ?? (float) wc_get_price_to_display( $product ), 2 ),
				'quantity'      => $qty,
			),
			static fn( $v ) => null !== $v
		);
	}

	/** @return list<array<string,mixed>> */
	private function cart_items(): array {
		$items = array();
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $line ) {
			$items[] = self::item( $line['data'], (int) $line['quantity'] );
		}
		return $items;
	}

	private function push( string $event, array $params ): void {
		$this->events[] = array( 'event' => $event, 'ecommerce' => array( 'currency' => get_woocommerce_currency() ) + $params );
	}

	public function view_item(): void {
		global $product;
		if ( $product instanceof \WC_Product ) {
			$this->push( 'view_item', array( 'value' => (float) wc_get_price_to_display( $product ), 'items' => array( self::item( $product ) ) ) );
		}
	}

	public function view_cart(): void {
		$this->push( 'view_cart', array( 'value' => (float) WC()->cart->get_cart_contents_total(), 'items' => $this->cart_items() ) );
	}

	public function begin_checkout(): void {
		$this->push( 'begin_checkout', array( 'value' => (float) WC()->cart->get_total( 'edit' ), 'items' => $this->cart_items() ) );
	}

	public function purchase( int $order_id ): void {
		$order = wc_get_order( $order_id );
