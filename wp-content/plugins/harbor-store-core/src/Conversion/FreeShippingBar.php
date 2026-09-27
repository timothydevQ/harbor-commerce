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

	public function render(): string {
		$state = ( new FreeShippingProgress( $this->settings->float( 'free_shipping_threshold' ) ) )->for_subtotal( $this->subtotal() );
		if ( ! $state['enabled'] ) {
			return '<div class="harbor-fsb" hidden></div>';
		}

		$message = match ( $state['stage'] ) {
			'qualified' => __( 'You\'ve unlocked <strong>free shipping</strong> 🎉', 'harbor-store-core' ),
			/* translators: %s: amount remaining */
			default     => sprintf( __( 'You\'re <strong>%s</strong> away from free shipping', 'harbor-store-core' ), wc_price( $state['remaining'] ) ),
		};

		return sprintf(
			'<div class="harbor-fsb harbor-fsb--%1$s" role="status" aria-live="polite">
				<p class="harbor-fsb__msg">%2$s</p>
				<div class="harbor-fsb__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%3$d"><span style="width:%3$d%%"></span></div>
			</div>',
			esc_attr( $state['stage'] ),
			wp_kses_post( $message ),
			(int) $state['percent']
		);
	}

	public function echo_bar(): void {
		echo $this->render(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render().
	}

	public function echo_bar_row(): void {
		echo '<tr class="harbor-fsb-row"><td colspan="2">' . $this->render() . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Replace every bar on the page after AJAX add-to-cart.
	 *
	 * @param array<string,string> $fragments
	 * @return array<string,string>
	 */
	public function fragment( array $fragments ): array {
		$fragments['div.harbor-fsb'] = $this->render();
		return $fragments;
	}
}
