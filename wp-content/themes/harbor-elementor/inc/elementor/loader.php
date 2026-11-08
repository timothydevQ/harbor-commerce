<?php
/**
 * Registers the "Harbor" widget category and custom Elementor widgets.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/elements/categories_registered',
	static function ( $elements_manager ): void {
		$elements_manager->add_category(
			'harbor',
			array(
				'title' => __( 'Harbor Store', 'harbor-elementor' ),
				'icon'  => 'eicon-cart',
			)
		);
	}
);

add_action(
	'elementor/widgets/register',
	static function ( $widgets_manager ): void {
		require_once __DIR__ . '/widgets/class-trust-badges.php';
		require_once __DIR__ . '/widgets/class-free-shipping-bar.php';
		require_once __DIR__ . '/widgets/class-product-hero.php';

		$widgets_manager->register( new \Harbor\Elementor\Trust_Badges() );
		$widgets_manager->register( new \Harbor\Elementor\Free_Shipping_Bar() );
		if ( class_exists( 'WooCommerce' ) ) {
			$widgets_manager->register( new \Harbor\Elementor\Product_Hero() );
		}
	}
);

// Elementor performance defaults for this site (set once; editable in Elementor → Settings).
add_action(
	'after_switch_theme',
	static function (): void {
		update_option( 'elementor_css_print_method', 'external' );   // cacheable CSS files instead of inline <style>
		update_option( 'elementor_experiment-e_optimized_markup', 'active' );
		update_option( 'elementor_experiment-e_font_icon_svg', 'active' ); // inline SVG instead of icon fonts
		update_option( 'elementor_experiment-additional_custom_breakpoints', 'active' );
		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );
		update_option( 'elementor_google_font', '0' );
	}
);
