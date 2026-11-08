<?php
/**
 * Store-specific checks in Tools → Site Health.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Admin;

use Harbor\StoreCore\Integrations\CloudflareCache;

defined( 'ABSPATH' ) || exit;

final class SiteHealth {

	public function register(): void {
		add_filter( 'site_status_tests', array( $this, 'tests' ) );
	}

	/**
	 * @param array<string,array<string,mixed>> $tests
	 * @return array<string,array<string,mixed>>
	 */
	public function tests( array $tests ): array {
		$tests['direct']['harbor_object_cache'] = array(
			'label' => 'Persistent object cache',
			'test'  => array( $this, 'object_cache' ),
		);
		$tests['direct']['harbor_file_edit']    = array(
			'label' => 'File editor disabled',
			'test'  => array( $this, 'file_edit' ),
		);
		$tests['direct']['harbor_cloudflare']   = array(
			'label' => 'Cloudflare cache purge',
			'test'  => array( $this, 'cloudflare' ),
		);
		$tests['direct']['harbor_hpos']         = array(
			'label' => 'WooCommerce HPOS',
			'test'  => array( $this, 'hpos' ),
		);
		return $tests;
	}

	/** @return array<string,mixed> */
	private static function result( string $test, bool $good, string $label, string $description, string $badge = 'Performance' ): array {
		return array(
			'label'       => $label,
			'status'      => $good ? 'good' : 'recommended',
			'badge'       => array(
				'label' => $badge,
				'color' => $good ? 'blue' : 'orange',
			),
			'description' => '<p>' . esc_html( $description ) . '</p>',
			'test'        => $test,
		);
	}

	/** @return array<string,mixed> */
	public function object_cache(): array {
		$on = wp_using_ext_object_cache();
		return self::result( 'harbor_object_cache', $on, $on ? 'Redis object cache is active' : 'No persistent object cache', 'WooCommerce sessions, transients and carrier-rate caching are far faster with Redis.' );
	}

	/** @return array<string,mixed> */
	public function file_edit(): array {
		$on = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
		return self::result( 'harbor_file_edit', $on, $on ? 'Theme/plugin editor is disabled' : 'Theme/plugin editor is enabled', 'An enabled editor turns any stolen admin session into remote code execution.', 'Security' );
	}

	/** @return array<string,mixed> */
	public function cloudflare(): array {
		$on = CloudflareCache::configured();
		return self::result( 'harbor_cloudflare', $on, $on ? 'Cloudflare purge is configured' : 'Cloudflare purge is not configured', 'Without purge-on-update, edge-cached product pages can show stale prices or stock.' );
	}

	/** @return array<string,mixed> */
	public function hpos(): array {
		$on = 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' );
		return self::result( 'harbor_hpos', $on, $on ? 'High-Performance Order Storage is on' : 'Orders are stored in wp_posts', 'HPOS uses dedicated order tables and speeds up checkout and admin order screens.' );
	}
}
