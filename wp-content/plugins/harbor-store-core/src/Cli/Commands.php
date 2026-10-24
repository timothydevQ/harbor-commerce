<?php
/**
 * WP-CLI: `wp harbor audit | purge-cache | quote`.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Cli;

use Harbor\StoreCore\Integrations\CloudflareCache;
use Harbor\StoreCore\Shipping\RateCalculator;
use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Commands {

	public function __construct( private Settings $settings ) {}

	/**
	 * Security, performance and plugin-hygiene audit. Exits non-zero on failures (CI-friendly).
	 *
	 * ## EXAMPLES
	 *     wp harbor audit
	 *     wp harbor audit --format=json
	 *
	 * @param list<string>         $args
	 * @param array<string,string> $assoc
	 */
	public function audit( array $args, array $assoc ): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/update.php';
		$rows = array();
		$add  = static function ( string $check, bool $pass, string $detail, string $severity = 'fail' ) use ( &$rows ): void {
			$rows[] = array( 'check' => $check, 'status' => $pass ? 'ok' : $severity, 'detail' => $detail );
		};

		$is_prod = 'production' === wp_get_environment_type();
		$add( 'HTTPS site URL', str_starts_with( home_url(), 'https://' ), home_url(), $is_prod ? 'fail' : 'warn' );
		$add( 'WP_DEBUG off in production', ! ( $is_prod && WP_DEBUG ), WP_DEBUG ? 'WP_DEBUG=true' : 'WP_DEBUG=false' );
