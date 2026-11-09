<?php
/**
 * Theme supports, image sizes, menus.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 600,
				'single_image_width'    => 1000,
				'product_grid'          => array(
					'default_rows'    => 4,
					'default_columns' => 3,
					'min_columns'     => 2,
					'max_columns'     => 4,
				),
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'responsive-embeds' );

		register_nav_menus(
			array(
				'harbor-primary'        => __( 'Primary navigation', 'harbor-elementor' ),
				'harbor-footer-help'    => __( 'Footer: Help', 'harbor-elementor' ),
				'harbor-footer-company' => __( 'Footer: Company', 'harbor-elementor' ),
				'harbor-utility'        => __( 'Utility bar (top)', 'harbor-elementor' ),
			)
		);
	},
	20
);

// The header and footer come from this theme's template-parts/ (which override Hello's).
// An Elementor Pro Theme Builder header/footer, if one is published, still takes precedence.
add_filter( 'hello_elementor_header_footer', '__return_true' );
add_filter( 'hello_elementor_page_title', '__return_true' );

// Keep Hello's reset.css but drop its layout/header styles: this theme provides its own.
add_filter( 'hello_elementor_enqueue_theme_style', '__return_false' );
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_dequeue_style( 'hello-elementor-header-footer' );
	},
	20
);

// The homepage renders its own hero, so hide the page title there.
add_filter(
	'hello_elementor_page_title',
	static fn( bool $show ): bool => $show && ! is_front_page(),
	20
);

// Square product thumbnails avoid layout shift (CLS) in grids.
add_filter(
	'woocommerce_get_image_size_thumbnail',
	static fn() => array(
		'width'  => 600,
		'height' => 600,
		'crop'   => 1,
	)
);

// Announcement bar: one honest, high-value message.
add_action(
	'wp_body_open',
	static function (): void {
		$threshold = (float) ( get_option( 'harbor_store_core' )['free_shipping_threshold'] ?? 0 );
		if ( $threshold <= 0 ) {
			return;
		}
		printf(
			'<div class="harbor-announce" role="region" aria-label="%s">%s</div>',
			esc_attr__( 'Store announcement', 'harbor-elementor' ),
			wp_kses_post(
				sprintf(
				/* translators: %s: threshold */
					__( 'Free shipping on orders over %s · Free 30-day returns', 'harbor-elementor' ),
					function_exists( 'wc_price' ) ? wc_price( $threshold, array( 'decimals' => 0 ) ) : '$' . $threshold
				)
			)
		);
	}
);

// Theme favicon, unless a Site Icon has been set in the Customizer (WordPress prints that one).
add_action(
	'wp_head',
	static function (): void {
		if ( has_site_icon() ) {
			return;
		}
		$base = get_stylesheet_directory_uri() . '/assets/icons/';
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( $base . 'favicon.svg' ) );
		printf( '<link rel="icon" href="%s" type="image/png" sizes="32x32">' . "\n", esc_url( $base . 'favicon-32.png' ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . 'apple-touch-icon.png' ) );
	},
	5
);
