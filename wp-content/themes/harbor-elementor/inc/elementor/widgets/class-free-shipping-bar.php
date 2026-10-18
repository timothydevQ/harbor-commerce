<?php
/**
 * Elementor widget: free-shipping progress bar (renders the plugin's shortcode so the logic
 * lives in one place and updates live via WooCommerce cart fragments).
 *
 * @package HarborElementor
 */

namespace Harbor\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Free_Shipping_Bar extends Widget_Base {

	public function get_name(): string {
		return 'harbor-free-shipping-bar';
	}

	public function get_title(): string {
		return __( 'Free Shipping Bar', 'harbor-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-skill-bar';
	}

	public function get_categories(): array {
		return array( 'harbor' );
	}

