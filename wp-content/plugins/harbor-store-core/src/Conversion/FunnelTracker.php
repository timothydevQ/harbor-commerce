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
