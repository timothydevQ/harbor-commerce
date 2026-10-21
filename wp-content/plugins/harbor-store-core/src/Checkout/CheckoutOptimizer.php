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
