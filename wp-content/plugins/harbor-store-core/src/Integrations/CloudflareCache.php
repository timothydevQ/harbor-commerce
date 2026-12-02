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

	public const HOOK          = 'harbor_cf_purge';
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

	public function queue_product_object( \WC_Product $product ): void {
		$this->queue_product( ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) );
	}

	public function queue_product( int $product_id ): void {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		if ( $product->get_parent_id() ) {
			$product_id = $product->get_parent_id();
		}
		$urls = array( get_permalink( $product_id ), home_url( '/' ), wc_get_page_permalink( 'shop' ) );
		foreach ( wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) ) as $term_id ) {
			$link = get_term_link( (int) $term_id, 'product_cat' );
			if ( ! is_wp_error( $link ) ) {
				$urls[] = $link;
			}
		}
		foreach ( array_filter( $urls ) as $url ) {
			$this->queue[ $url ] = true;
		}
	}

	/** Collapse all changes in this request into async jobs. */
	public function dispatch(): void {
		if ( ! $this->queue || ! function_exists( 'as_enqueue_async_action' ) ) {
			return;
		}
		foreach ( array_chunk( array_keys( $this->queue ), self::MAX_PER_CALL ) as $chunk ) {
			as_enqueue_async_action( self::HOOK, array( 'urls' => $chunk ), 'harbor' );
		}
		$this->queue = array();
	}

	/**
	 * @param list<string> $urls
	 * @return bool
	 */
	public static function purge( array $urls ): bool {
		if ( ! self::configured() || ! $urls ) {
			return false;
		}
		$response = wp_remote_post(
			sprintf( 'https://api.cloudflare.com/client/v4/zones/%s/purge_cache', rawurlencode( HARBOR_CF_ZONE_ID ) ),
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . HARBOR_CF_API_TOKEN,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( array( 'files' => array_values( $urls ) ) ),
			)
		);
		$ok       = ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );
		if ( ! $ok ) {
			wc_get_logger()->error( 'Cloudflare purge failed: ' . ( is_wp_error( $response ) ? $response->get_error_message() : wp_remote_retrieve_body( $response ) ), array( 'source' => 'harbor-cloudflare' ) );
			// Throwing makes Action Scheduler mark the job failed so it's visible in Tools → Scheduled Actions.
			throw new \RuntimeException( 'Cloudflare purge failed' );
		}
		return true;
	}

	/** Full purge — used by `wp harbor purge-cache --all` after deploys. */
	public static function purge_everything(): bool {
		if ( ! self::configured() ) {
			return false;
		}
		$response = wp_remote_post(
			sprintf( 'https://api.cloudflare.com/client/v4/zones/%s/purge_cache', rawurlencode( HARBOR_CF_ZONE_ID ) ),
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . HARBOR_CF_API_TOKEN,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( array( 'purge_everything' => true ) ),
			)
		);
		return ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );
	}
}
