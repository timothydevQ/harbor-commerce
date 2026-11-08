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
			$rows[] = array(
				'check'  => $check,
				'status' => $pass ? 'ok' : $severity,
				'detail' => $detail,
			);
		};

		$is_prod = 'production' === wp_get_environment_type();
		$add( 'HTTPS site URL', str_starts_with( home_url(), 'https://' ), home_url(), $is_prod ? 'fail' : 'warn' );
		$add( 'WP_DEBUG off in production', ! ( $is_prod && WP_DEBUG ), WP_DEBUG ? 'WP_DEBUG=true' : 'WP_DEBUG=false' );
		$add( 'DISALLOW_FILE_EDIT', defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT, '' );
		$add( 'No "admin" username', ! username_exists( 'admin' ), 'Rename predictable admin accounts', 'warn' );
		$add( 'XML-RPC disabled', ! apply_filters( 'xmlrpc_enabled', true ), '' );
		$add( 'Persistent object cache', wp_using_ext_object_cache(), 'Redis', 'warn' );
		$add( 'Cloudflare purge configured', CloudflareCache::configured(), '', 'warn' );
		$add( 'HPOS enabled', 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' ), '', 'warn' );

		// Autoloaded options bloat slows every uncached request.
		$autoload = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto')" );
		$add( 'Autoloaded options < 800 KB', $autoload < 800 * 1024, size_format( $autoload ), 'warn' );

		// Plugin hygiene.
		wp_update_plugins();
		$updates = get_site_transient( 'update_plugins' );
		$pending = $updates && ! empty( $updates->response ) ? array_keys( (array) $updates->response ) : array();
		$add( 'Plugins up to date', ! $pending, $pending ? implode( ', ', array_map( 'dirname', $pending ) ) : 'all current', 'warn' );

		$inactive = array_diff( array_keys( get_plugins() ), (array) get_option( 'active_plugins', array() ) );
		$add( 'No inactive plugins installed', ! $inactive, $inactive ? count( $inactive ) . ' inactive — delete unused code' : '', 'warn' );

		if ( function_exists( 'as_get_scheduled_actions' ) ) {
			$failed = count(
				as_get_scheduled_actions(
					array(
						'status'       => 'failed',
						'per_page'     => 100,
						'date'         => gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ),
						'date_compare' => '>=',
					),
					'ids'
				)
			);
			$add( 'Action Scheduler: no failures (24h)', 0 === $failed, "{$failed} failed", 'warn' );
		}

		\WP_CLI\Utils\format_items( $assoc['format'] ?? 'table', $rows, array( 'check', 'status', 'detail' ) );
		$fails = count( array_filter( $rows, static fn( $r ) => 'fail' === $r['status'] ) );
		$fails ? \WP_CLI::error( "{$fails} check(s) failed." ) : \WP_CLI::success( 'Audit passed.' );
	}

	/**
	 * Purge Cloudflare cache.
	 *
	 * ## OPTIONS
	 * [<url>...]
	 * : URLs to purge.
	 *
	 * [--all]
	 * : Purge everything (use after theme deploys).
	 *
	 * @subcommand purge-cache
	 * @param list<string>         $args
	 * @param array<string,string> $assoc
	 */
	public function purge_cache( array $args, array $assoc ): void {
		if ( ! CloudflareCache::configured() ) {
			\WP_CLI::error( 'Set CF_ZONE_ID and CF_API_TOKEN.' );
		}
		$ok = isset( $assoc['all'] ) ? CloudflareCache::purge_everything() : CloudflareCache::purge( $args ? $args : array( home_url( '/' ) ) );
		$ok ? \WP_CLI::success( 'Cloudflare cache purged.' ) : \WP_CLI::error( 'Purge failed.' );
	}

	/**
	 * Quote table shipping rates.
	 *
	 * ## OPTIONS
	 * --zone=<zone>
	 * : local | domestic | canada
	 *
	 * --weight=<lb>
	 * : Parcel weight in pounds.
	 *
	 * [--dims=<LxWxH>]
	 * : Inches, e.g. 18x11x7.
	 *
	 * ## EXAMPLES
	 *     wp harbor quote --zone=domestic --weight=3.1 --dims=24x13x10
	 *
	 * @param list<string>         $args
	 * @param array<string,string> $assoc
	 */
	public function quote( array $args, array $assoc ): void {
		[ $l, $w, $h ] = array_map( 'floatval', array_pad( explode( 'x', $assoc['dims'] ?? '0x0x0' ), 3, 0 ) );
		$quotes        = ( new RateCalculator() )->quote(
			$assoc['zone'],
			array(
				array(
					'weight' => (float) $assoc['weight'],
					'length' => $l,
					'width'  => $w,
					'height' => $h,
					'qty'    => 1,
				),
			)
		);
		$rows          = array();
		foreach ( $quotes as $service => $q ) {
			$rows[] = array( 'service' => $service ) + $q;
		}
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'service', 'cost', 'transit_days', 'parcels' ) );
	}
}
