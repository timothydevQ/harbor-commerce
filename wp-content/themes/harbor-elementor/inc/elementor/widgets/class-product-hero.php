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
