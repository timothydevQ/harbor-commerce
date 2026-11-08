<?php
/**
 * Checkout flow optimisation hooks.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Checkout;

defined( 'ABSPATH' ) || exit;

final class CheckoutOptimizer {

	public function register(): void {
		add_filter( 'woocommerce_checkout_fields', array( new FieldOptimizer(), 'optimize' ), 20 );
		add_filter( 'woocommerce_enable_order_notes_field', '__return_true' );

		// Reassurance at the moment of highest anxiety: right above "Place order".
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'trust_strip' ) );
		add_filter( 'woocommerce_order_button_text', array( $this, 'button_text' ) );

		// Coupon field hidden behind a link — a visible empty coupon box sends people off-site hunting for codes.
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'inline_coupon_toggle' ), 5 );

		// Keep the customer's email in the session as soon as it's typed (for cart recovery + analytics).
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'capture_email' ) );

		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );

		// Distraction-free checkout: no sidebar, no footer widgets.
		add_filter( 'body_class', static fn( array $c ) => function_exists( 'is_checkout' ) && is_checkout() ? array_merge( $c, array( 'harbor-focused-checkout' ) ) : $c );
	}

	public function trust_strip(): void {
		?>
		<ul class="harbor-trust" aria-label="<?php esc_attr_e( 'Why shop with us', 'harbor-store-core' ); ?>">
			<li><span aria-hidden="true">🔒</span> <?php esc_html_e( 'Secure, encrypted checkout', 'harbor-store-core' ); ?></li>
			<li><span aria-hidden="true">↩</span> <?php esc_html_e( 'Free 30-day returns', 'harbor-store-core' ); ?></li>
			<li><span aria-hidden="true">🛡</span> <?php esc_html_e( 'Lifetime warranty on packs', 'harbor-store-core' ); ?></li>
		</ul>
		<?php
	}

	public function button_text(): string {
		$total = WC()->cart ? WC()->cart->get_total( 'edit' ) : 0;
		/* translators: %s: order total */
		return $total ? sprintf( __( 'Place order · %s', 'harbor-store-core' ), wp_strip_all_tags( wc_price( $total ) ) ) : __( 'Place order', 'harbor-store-core' );
	}

	public function inline_coupon_toggle(): void {
		if ( ! wc_coupons_enabled() ) {
			return;
		}
		?>
		<details class="harbor-coupon">
			<summary><?php esc_html_e( 'Have a promo code?', 'harbor-store-core' ); ?></summary>
			<div class="harbor-coupon__row">
				<label for="harbor_coupon_code" class="screen-reader-text"><?php esc_html_e( 'Promo code', 'harbor-store-core' ); ?></label>
				<input type="text" id="harbor_coupon_code" autocomplete="off" placeholder="<?php esc_attr_e( 'Promo code', 'harbor-store-core' ); ?>">
				<button type="button" class="button" data-harbor-apply-coupon><?php esc_html_e( 'Apply', 'harbor-store-core' ); ?></button>
			</div>
		</details>
		<?php
	}

	public function capture_email( string $post_data ): void {
		parse_str( $post_data, $data );
		$email = sanitize_email( (string) ( $data['billing_email'] ?? '' ) );
		if ( $email && is_email( $email ) && WC()->session ) {
			WC()->session->set( 'harbor_checkout_email', $email );
		}
	}

	public function assets(): void {
		if ( ! is_checkout() || is_order_received_page() ) {
			return;
		}
		wp_enqueue_script(
			'harbor-checkout',
			HARBOR_CORE_URL . 'assets/js/checkout.js',
			array( 'jquery', 'wc-checkout' ),
			HARBOR_CORE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'harbor-checkout',
			'HarborCheckout',
			array(
				'applyCouponUrl' => \WC_AJAX::get_endpoint( 'apply_coupon' ),
				'couponNonce'    => wp_create_nonce( 'apply-coupon' ),
				'i18n'           => array(
					'addLine2' => __( '+ Add apartment, suite, etc.', 'harbor-store-core' ),
					'addNotes' => __( '+ Add delivery notes', 'harbor-store-core' ),
				),
			)
		);
		wp_enqueue_style( 'harbor-checkout', HARBOR_CORE_URL . 'assets/css/store.css', array(), HARBOR_CORE_VERSION );
	}
}
