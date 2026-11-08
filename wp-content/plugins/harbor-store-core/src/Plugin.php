<?php
/**
 * Composition root: wires every module to WordPress.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore;

use Harbor\StoreCore\Admin\SettingsPage;
use Harbor\StoreCore\Admin\SiteHealth;
use Harbor\StoreCore\Checkout\CheckoutOptimizer;
use Harbor\StoreCore\Checkout\OrderBump;
use Harbor\StoreCore\Cli\Commands;
use Harbor\StoreCore\Conversion\FreeShippingBar;
use Harbor\StoreCore\Conversion\FunnelTracker;
use Harbor\StoreCore\Conversion\ProductSignals;
use Harbor\StoreCore\Integrations\CloudflareCache;
use Harbor\StoreCore\Payments\GatewayRules;
use Harbor\StoreCore\Payments\HarborPayGateway;
use Harbor\StoreCore\Payments\WebhookController;
use Harbor\StoreCore\Performance\Optimizer;
use Harbor\StoreCore\Security\Hardening;
use Harbor\StoreCore\Shipping\CarrierRateMethod;
use Harbor\StoreCore\Shipping\ShippingRules;
use Harbor\StoreCore\Shipping\Tracking;
use Harbor\StoreCore\Support\MailSender;
use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		$settings = new Settings();

		// Site-wide modules.
		( new Hardening( $settings ) )->register();
		( new Optimizer( $settings ) )->register();
		( new SiteHealth() )->register();
		( new MailSender() )->register();
		( new SettingsPage( $settings ) )->register();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'harbor', new Commands( $settings ) );
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( self::class, 'missing_woocommerce_notice' ) );
			return;
		}

		// Payments.
		add_filter(
			'woocommerce_payment_gateways',
			static function ( array $gateways ): array {
				$gateways[] = HarborPayGateway::class;
				return $gateways;
			}
		);
		( new GatewayRules( $settings ) )->register();
		( new WebhookController() )->register();

		// Shipping.
		add_filter(
			'woocommerce_shipping_methods',
			static function ( array $methods ): array {
				$methods['harbor_carrier_rate'] = CarrierRateMethod::class;
				return $methods;
			}
		);
		( new ShippingRules() )->register();
		( new Tracking() )->register();

		// Checkout + conversion.
		( new CheckoutOptimizer() )->register();
		( new OrderBump( $settings ) )->register();
		( new FreeShippingBar( $settings ) )->register();
		( new ProductSignals() )->register();
		( new FunnelTracker( $settings ) )->register();

		// Edge cache.
		( new CloudflareCache() )->register();
	}

	public static function missing_woocommerce_notice(): void {
		echo '<div class="notice notice-error"><p>' .
			esc_html__( 'Harbor Store Core needs WooCommerce to be active. Commerce features are paused.', 'harbor-store-core' ) .
			'</p></div>';
	}

	public static function activate(): void {
		add_option( Settings::OPTION, Settings::defaults() );
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( CloudflareCache::HOOK );
		}
	}
}
