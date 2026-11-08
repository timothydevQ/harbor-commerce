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
	static function ( string $class_name ): void {
		$prefix = 'Harbor\\StoreCore\\';
		if ( strncmp( $class_name, $prefix, strlen( $prefix ) ) !== 0 ) {
			return;
		}
		$file = HARBOR_CORE_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// Declare compatibility with WooCommerce High-Performance Order Storage and the Cart/Checkout blocks.
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, false );
		}
	}
);

// Security + performance modules run even if WooCommerce is temporarily disabled.
add_action( 'plugins_loaded', array( \Harbor\StoreCore\Plugin::class, 'boot' ), 20 );

register_activation_hook( __FILE__, array( \Harbor\StoreCore\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Harbor\StoreCore\Plugin::class, 'deactivate' ) );
