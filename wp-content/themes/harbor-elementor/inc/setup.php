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
				'harbor-utility' => __( 'Utility bar (top)', 'harbor-elementor' ),
			)
		);
	},
	20
);

// Hello Elementor ships with its own header/footer — let Elementor Theme Builder own them,
// but keep Hello's minimal fallback for pages without a template.
add_filter( 'hello_elementor_header_footer', '__return_true' );
add_filter( 'hello_elementor_page_title', '__return_true' );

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
