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
		$elements_manager->add_category( 'harbor', array(
			'title' => __( 'Harbor Store', 'harbor-elementor' ),
			'icon'  => 'eicon-cart',
		) );
	}
);

add_action(
	'elementor/widgets/register',
	static function ( $widgets_manager ): void {
		require_once __DIR__ . '/widgets/class-trust-badges.php';
