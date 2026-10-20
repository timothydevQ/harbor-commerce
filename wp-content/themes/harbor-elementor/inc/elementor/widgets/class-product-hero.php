<?php
/**
 * Elementor widget: Product Hero — a landing-page hero bound to a real WooCommerce product
 * (live price, stock, AJAX add-to-cart), so campaign pages never drift from the catalog.
 *
 * @package HarborElementor
 */

namespace Harbor\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Product_Hero extends Widget_Base {

	public function get_name(): string {
		return 'harbor-product-hero';
	}

	public function get_title(): string {
		return __( 'Product Hero', 'harbor-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-product-images';
	}

	public function get_categories(): array {
		return array( 'harbor' );
	}

	public function get_script_depends(): array {
		return array( 'wc-add-to-cart' );
	}

	/** @return array<int,string> */
	private function product_options(): array {
		$ids = wc_get_products( array( 'status' => 'publish', 'limit' => 200, 'return' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ) );
		$out = array();
		foreach ( $ids as $id ) {
			$out[ $id ] = get_the_title( $id );
		}
		return $out;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Product', 'harbor-elementor' ) ) );
		$this->add_control( 'product_id', array(
			'label'   => __( 'Product', 'harbor-elementor' ),
			'type'    => Controls_Manager::SELECT2,
			'options' => $this->product_options(),
		) );
		$this->add_control( 'eyebrow', array(
			'label'   => __( 'Eyebrow', 'harbor-elementor' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'New this season', 'harbor-elementor' ),
		) );
		$this->add_control( 'headline', array(
			'label'       => __( 'Headline override', 'harbor-elementor' ),
			'type'        => Controls_Manager::TEXT,
			'description' => __( 'Leave empty to use the product name.', 'harbor-elementor' ),
		) );
		$this->add_control( 'bullets', array(
			'label'       => __( 'Key benefits (one per line)', 'harbor-elementor' ),
			'type'        => Controls_Manager::TEXTAREA,
			'default'     => "Weatherproof shell\nLifetime warranty\nFits a 16\" laptop",
		) );
		$this->add_control( 'image_side', array(
			'label'   => __( 'Image side', 'harbor-elementor' ),
			'type'    => Controls_Manager::CHOOSE,
			'options' => array(
				'left'  => array( 'title' => __( 'Left', 'harbor-elementor' ), 'icon' => 'eicon-h-align-left' ),
				'right' => array( 'title' => __( 'Right', 'harbor-elementor' ), 'icon' => 'eicon-h-align-right' ),
			),
			'default' => 'right',
		) );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$product = ! empty( $s['product_id'] ) ? wc_get_product( (int) $s['product_id'] ) : null;
		if ( ! $product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
