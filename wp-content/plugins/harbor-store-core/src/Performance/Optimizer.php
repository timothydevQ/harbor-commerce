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
		}
		return (bool) apply_filters( 'harbor_is_shop_context', false );
	}

	public function trim_assets(): void {
		if ( is_admin() || $this->is_shop_context() ) {
			return;
		}

		if ( $this->settings->bool( 'disable_cart_fragments_outside_shop' ) ) {
			// Cart fragments fire an uncached admin-ajax call on every page view.
			wp_dequeue_script( 'wc-cart-fragments' );
		}

		if ( $this->settings->bool( 'dequeue_woo_assets_outside_shop' ) ) {
			foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $style ) {
				wp_dequeue_style( $style );
			}
			foreach ( array( 'woocommerce', 'wc-add-to-cart', 'sourcebuster-js', 'wc-order-attribution' ) as $script ) {
				wp_dequeue_script( $script );
			}
		}
	}

	public function preload_product_image(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		$id      = $product ? $product->get_image_id() : 0;
		if ( ! $id ) {
			return;
		}
		$src    = wp_get_attachment_image_url( $id, 'woocommerce_single' );
		$srcset = wp_get_attachment_image_srcset( $id, 'woocommerce_single' );
		if ( ! $src ) {
			return;
		}
		printf(
			'<link rel="preload" as="image" href="%s"%s imagesizes="(max-width: 768px) 100vw, 50vw" fetchpriority="high">' . "\n",
			esc_url( $src ),
			$srcset ? ' imagesrcset="' . esc_attr( $srcset ) . '"' : ''
		);
	}

	/**
	 * @param array<string,string> $attr
	 * @param \WP_Post             $attachment
	 * @return array<string,string>
	 */
	public function prioritise_main_image( array $attr, $attachment ): array {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product && (int) $product->get_image_id() === (int) $attachment->ID ) {
				$attr['fetchpriority'] = 'high';
				$attr['loading']       = 'eager';
				$attr['decoding']      = 'async';
			}
		}
		return $attr;
	}

	/** @param array<string,mixed> $settings */
	public function slow_heartbeat( array $settings ): array {
		$settings['interval'] = 60;
		return $settings;
	}

	public function clean_head(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	}

	/**
	 * @param list<string|array<string,string>> $urls
	 * @return list<string|array<string,string>>
	 */
	public function resource_hints( array $urls, string $relation ): array {
		if ( 'preconnect' === $relation && function_exists( 'is_checkout' ) && is_checkout() ) {
			$urls[] = array(
				'href'        => 'https://js.stripe.com',
				'crossorigin' => 'anonymous',
			);
			$urls[] = array(
				'href'        => 'https://api.stripe.com',
				'crossorigin' => 'anonymous',
			);
		}
		return $urls;
	}
}
