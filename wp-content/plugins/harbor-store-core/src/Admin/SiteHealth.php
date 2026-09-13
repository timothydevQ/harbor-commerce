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
		$tests['direct']['harbor_object_cache'] = array( 'label' => 'Persistent object cache', 'test' => array( $this, 'object_cache' ) );
		$tests['direct']['harbor_file_edit']    = array( 'label' => 'File editor disabled', 'test' => array( $this, 'file_edit' ) );
		$tests['direct']['harbor_cloudflare']   = array( 'label' => 'Cloudflare cache purge', 'test' => array( $this, 'cloudflare' ) );
		$tests['direct']['harbor_hpos']         = array( 'label' => 'WooCommerce HPOS', 'test' => array( $this, 'hpos' ) );
		return $tests;
	}

	/** @return array<string,mixed> */
	private static function result( string $test, bool $good, string $label, string $description, string $badge = 'Performance' ): array {
