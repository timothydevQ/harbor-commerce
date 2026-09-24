<?php

namespace Harbor\Tests\Unit;

use Harbor\StoreCore\Checkout\FieldOptimizer;
use PHPUnit\Framework\TestCase;

final class FieldOptimizerTest extends TestCase {

	/** Shape of WooCommerce's default checkout fields (subset). */
	private function defaults(): array {
		$keys    = array( 'first_name', 'last_name', 'company', 'country', 'address_1', 'address_2', 'city', 'state', 'postcode', 'phone', 'email' );
		$billing = array();
		$prio    = 10;
		foreach ( $keys as $k ) {
			$billing[ "billing_{$k}" ] = array( 'label' => ucfirst( $k ), 'required' => true, 'priority' => $prio += 10, 'class' => array( 'form-row-wide' ) );
		}
		$shipping = array();
		foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2' ) as $k ) {
			$shipping[ "shipping_{$k}" ] = array( 'label' => ucfirst( $k ), 'required' => true );
		}
		return array(
			'billing'  => $billing,
			'shipping' => $shipping,
			'order'    => array( 'order_comments' => array( 'label' => 'Order notes' ) ),
		);
	}

	public function test_company_fields_are_removed(): void {
		$out = ( new FieldOptimizer() )->optimize( $this->defaults() );
		$this->assertArrayNotHasKey( 'billing_company', $out['billing'] );
		$this->assertArrayNotHasKey( 'shipping_company', $out['shipping'] );
	}

	public function test_email_is_first(): void {
