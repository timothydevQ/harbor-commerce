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
use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static bool $booted = false;

	public static function boot(): void {
