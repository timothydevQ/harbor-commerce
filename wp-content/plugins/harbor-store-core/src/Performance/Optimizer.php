<?php
/**
 * Front-end performance tuning for WooCommerce + Elementor.
 *
 * Targets Core Web Vitals: LCP (preload + fetchpriority on the hero product image),
 * INP (less JS on non-shop pages, no cart-fragments AJAX on every page view) and
 * TTFB (lighter <head>, cache-friendly responses for Cloudflare).
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Performance;

use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class Optimizer {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'trim_assets' ), 99 );
		add_action( 'wp_head', array( $this, 'preload_product_image' ), 2 );
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'prioritise_main_image' ), 10, 2 );
		add_filter( 'heartbeat_settings', array( $this, 'slow_heartbeat' ) );
		add_action( 'init', array( $this, 'clean_head' ) );
		add_filter( 'woocommerce_background_image_regeneration', '__return_false' );
		// Keep Action Scheduler tables small (default retention is 30 days).
		add_filter( 'action_scheduler_retention_period', static fn() => 7 * DAY_IN_SECONDS );
		add_filter( 'wp_resource_hints', array( $this, 'resource_hints' ), 10, 2 );
	}

	private function is_shop_context(): bool {
		if ( ! function_exists( 'is_woocommerce' ) ) {
			return false;
		}
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			return true;
		}
		// Elementor pages that embed WooCommerce widgets/shortcodes still need Woo assets.
		$post = get_post();
		if ( $post && ( has_shortcode( $post->post_content, 'products' ) || str_contains( (string) get_post_meta( $post->ID, '_elementor_data', true ), 'woocommerce-' ) ) ) {
			return true;
