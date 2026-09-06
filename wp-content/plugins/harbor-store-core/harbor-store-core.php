<?php
/**
 * Plugin Name:       Harbor Store Core
 * Description:       Checkout optimisation, Harbor Pay gateway, carrier-rate shipping, conversion features, security hardening, performance tuning and Cloudflare cache integration for the Harbor & Pine store.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Timothy J. Cote II
 * Text Domain:       harbor-store-core
 * WC requires at least: 8.5
 *
 * @package Harbor\StoreCore
 */

defined( 'ABSPATH' ) || exit;

define( 'HARBOR_CORE_VERSION', '1.0.0' );
define( 'HARBOR_CORE_FILE', __FILE__ );
define( 'HARBOR_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'HARBOR_CORE_URL', plugin_dir_url( __FILE__ ) );

// PSR-4 autoloader for Harbor\StoreCore\* → src/.
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'Harbor\\StoreCore\\';
