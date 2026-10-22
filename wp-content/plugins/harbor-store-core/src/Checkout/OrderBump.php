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
			if ( ! empty( $item[ self::FLAG ] ) ) {
				return $key;
			}
		}
		return null;
	}

	private function discounted_price( \WC_Product $product ): float {
		$pct = max( 0, min( 90, $this->settings->float( 'order_bump_discount_pct' ) ) );
		return round( (float) $product->get_price() * ( 1 - $pct / 100 ), wc_get_price_decimals() );
	}

	public function render(): void {
		$product = $this->product();
		if ( ! $product ) {
			return;
		}
		// Don't offer what's already in the cart at full price.
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( (int) $item['product_id'] === $product->get_id() && empty( $item[ self::FLAG ] ) ) {
				return;
			}
		}
		$checked = null !== $this->bump_key_in_cart();
		?>
		<div class="harbor-bump <?php echo $checked ? 'is-checked' : ''; ?>">
			<label>
				<input type="checkbox" name="harbor_order_bump" value="1" <?php checked( $checked ); ?> onchange="jQuery(document.body).trigger('update_checkout')">
				<span class="harbor-bump__title">
					<?php
					printf(
						/* translators: 1: product name 2: discounted price 3: regular price */
						wp_kses_post( __( 'Yes, add the <strong>%1$s</strong> for %2$s <del>%3$s</del>', 'harbor-store-core' ) ),
						esc_html( $product->get_name() ),
						wp_kses_post( wc_price( $this->discounted_price( $product ) ) ),
						wp_kses_post( wc_price( (float) $product->get_price() ) )
					);
					?>
				</span>
			</label>
			<p class="harbor-bump__desc"><?php echo esc_html( wp_strip_all_tags( $product->get_short_description() ) ); ?></p>
		</div>
		<?php
	}

	public function sync( string $post_data ): void {
		parse_str( $post_data, $data );
		$want    = ! empty( $data['harbor_order_bump'] );
		$key     = $this->bump_key_in_cart();
		$product = $this->product();

		if ( $want && ! $key && $product ) {
			WC()->cart->add_to_cart( $product->get_id(), 1, 0, array(), array( self::FLAG => true ) );
		} elseif ( ! $want && $key ) {
			WC()->cart->remove_cart_item( $key );
		}
	}

	public function apply_discount( \WC_Cart $cart ): void {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( ! empty( $item[ self::FLAG ] ) && $item['data'] instanceof \WC_Product ) {
				$parent = wc_get_product( $item['product_id'] );
				if ( $parent ) {
					$item['data']->set_price( $this->discounted_price( $parent ) );
				}
			}
		}
	}

	/** @param array<string,mixed> $item */
	public function label( string $name, array $item ): string {
		return empty( $item[ self::FLAG ] ) ? $name : $name . ' <small class="harbor-bump-tag">' . esc_html__( 'Checkout offer', 'harbor-store-core' ) . '</small>';
	}

	/** Mark bump lines on the order so bump take-rate can be reported. */
	public function tag_line_item( \WC_Order_Item_Product $item, string $key, array $values ): void {
		if ( ! empty( $values[ self::FLAG ] ) ) {
			$item->add_meta_data( '_harbor_order_bump', 'yes', true );
		}
	}
}
