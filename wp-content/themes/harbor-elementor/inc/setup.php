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
		add_theme_support( 'woocommerce', array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1000,
			'product_grid'          => array(
				'default_rows'    => 4,
				'default_columns' => 3,
				'min_columns'     => 2,
				'max_columns'     => 4,
			),
		) );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
		add_theme_support( 'responsive-embeds' );

		register_nav_menus( array(
			'harbor-utility' => __( 'Utility bar (top)', 'harbor-elementor' ),
		) );
