<?php
/**
 * Purges Cloudflare's edge cache for exactly the URLs a product change affects.
 *
 * Product HTML is cached at the edge (see infra/cloudflare). When price/stock/content changes,
 * we purge that product, its categories, the shop page and the home page — asynchronously via
 * Action Scheduler so wp-admin saves and stock decrements at checkout never wait on Cloudflare.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Integrations;

defined( 'ABSPATH' ) || exit;

final class CloudflareCache {

	public const HOOK  = 'harbor_cf_purge';
	private const MAX_PER_CALL = 30; // Cloudflare's limit for purge-by-URL on most plans.

	/** @var array<string,true> */
	private array $queue = array();

	public function register(): void {
		if ( ! self::configured() ) {
			return;
		}
		add_action( 'woocommerce_update_product', array( $this, 'queue_product' ) );
		add_action( 'woocommerce_product_set_stock', array( $this, 'queue_product_object' ) );
		add_action( 'woocommerce_variation_set_stock', array( $this, 'queue_product_object' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'queue_product' ) );
		add_action( 'shutdown', array( $this, 'dispatch' ) );
		add_action( self::HOOK, array( $this, 'purge' ) );
	}

	public static function configured(): bool {
		return defined( 'HARBOR_CF_ZONE_ID' ) && HARBOR_CF_ZONE_ID && defined( 'HARBOR_CF_API_TOKEN' ) && HARBOR_CF_API_TOKEN;
	}

