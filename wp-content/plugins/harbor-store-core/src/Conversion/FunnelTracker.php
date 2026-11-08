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
				'<script async src="https://www.googletagmanager.com/gtag/js?id=%1$s"></script><script>function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","%1$s");</script>' . "\n", // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- standard gtag.js loader must be inline in <head>.
				esc_attr( $id )
			);
		}
	}

	/** @return array<string,mixed> */
	public static function item( \WC_Product $product, int $qty = 1, ?float $price = null ): array {
		$cats = wp_get_post_terms( ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ), 'product_cat', array( 'fields' => 'names' ) );
		return array_filter(
			array(
				'item_id'       => ( $product->get_sku() ? $product->get_sku() : (string) $product->get_id() ),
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
		$this->events[] = array(
			'event'     => $event,
			'ecommerce' => array( 'currency' => get_woocommerce_currency() ) + $params,
		);
	}

	public function view_item(): void {
		global $product;
		if ( $product instanceof \WC_Product ) {
			$this->push(
				'view_item',
				array(
					'value' => (float) wc_get_price_to_display( $product ),
					'items' => array( self::item( $product ) ),
				)
			);
		}
	}

	public function view_cart(): void {
		$this->push(
			'view_cart',
			array(
				'value' => (float) WC()->cart->get_cart_contents_total(),
				'items' => $this->cart_items(),
			)
		);
	}

	public function begin_checkout(): void {
		$this->push(
			'begin_checkout',
			array(
				'value' => (float) WC()->cart->get_total( 'edit' ),
				'items' => $this->cart_items(),
			)
		);
	}

	public function purchase( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_meta( '_harbor_ga4_sent' ) ) {
			return;
		}
		$items = array();
		foreach ( $order->get_items() as $line ) {
			/** @var \WC_Order_Item_Product $line */
			$product = $line->get_product();
			if ( $product ) {
				$items[] = self::item( $product, (int) $line->get_quantity(), (float) $order->get_item_subtotal( $line, false, true ) );
			}
		}
		$this->push(
			'purchase',
			array(
				'transaction_id' => $order->get_order_number(),
				'value'          => (float) $order->get_total(),
				'tax'            => (float) $order->get_total_tax(),
				'shipping'       => (float) $order->get_shipping_total(),
				'coupon'         => implode( ',', $order->get_coupon_codes() ),
				'items'          => $items,
			)
		);
		$order->update_meta_data( '_harbor_ga4_sent', time() );
		$order->save();
	}

	public function flush(): void {
		if ( ! $this->events ) {
			return;
		}
		echo '<script>';
		foreach ( $this->events as $e ) {
			echo 'dataLayer.push({ecommerce:null});dataLayer.push(' . wp_json_encode( $e ) . ');';
		}
		echo "</script>\n";
	}

	/** Client-side events that need user interaction (AJAX add-to-cart, shipping selection). */
	public function script(): void {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return;
		}
		wp_enqueue_script(
			'harbor-funnel',
			HARBOR_CORE_URL . 'assets/js/funnel.js',
			array( 'jquery' ),
			HARBOR_CORE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script( 'harbor-funnel', 'HarborFunnel', array( 'currency' => get_woocommerce_currency() ) );
	}
}
