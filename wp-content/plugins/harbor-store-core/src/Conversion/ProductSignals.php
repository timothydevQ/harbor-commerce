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
			return;
		}
		$qty = (int) $product->get_stock_quantity();
		if ( $qty > 0 && $qty <= 5 ) {
			/* translators: %d: units left */
			printf( '<p class="harbor-low-stock">%s</p>', esc_html( sprintf( _n( 'Only %d left in stock', 'Only %d left in stock', $qty, 'harbor-store-core' ), $qty ) ) );
		}
	}

	public function delivery_and_returns(): void {
		$now  = new \DateTimeImmutable( 'now', wp_timezone() );
		$from = RateCalculator::estimated_delivery( $now, 2 );
		$to   = RateCalculator::estimated_delivery( $now, 5 );
		?>
		<ul class="harbor-pdp-assurance">
			<li><?php printf( /* translators: 1: date 2: date */ esc_html__( 'Get it %1$s – %2$s', 'harbor-store-core' ), esc_html( wp_date( 'M j', $from->getTimestamp() ) ), esc_html( wp_date( 'M j', $to->getTimestamp() ) ) ); ?></li>
			<li><?php esc_html_e( 'Free 30-day returns', 'harbor-store-core' ); ?></li>
			<li><?php esc_html_e( 'Secure checkout with card, Apple Pay, Google Pay or PayPal', 'harbor-store-core' ); ?></li>
		</ul>
		<?php
	}

	public function availability_text( string $text, \WC_Product $product ): string {
		if ( $product->is_on_backorder() ) {
			return __( 'Backordered — ships in 2–3 weeks', 'harbor-store-core' );
		}
		return $text;
	}
}
