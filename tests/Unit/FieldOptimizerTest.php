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
		$out = ( new FieldOptimizer() )->optimize( $this->defaults() );
		uasort( $out['billing'], static fn( $a, $b ) => $a['priority'] <=> $b['priority'] );
		$this->assertSame( 'billing_email', array_key_first( $out['billing'] ) );
	}

	public function test_phone_and_line2_are_optional(): void {
		$out = ( new FieldOptimizer() )->optimize( $this->defaults() );
		$this->assertFalse( $out['billing']['billing_phone']['required'] );
		$this->assertSame( 'tel', $out['billing']['billing_phone']['type'] );
		$this->assertFalse( $out['billing']['billing_address_2']['required'] );
		$this->assertContains( 'harbor-collapsible', $out['billing']['billing_address_2']['class'] );
	}

	public function test_autocomplete_tokens_are_section_scoped(): void {
		$out = ( new FieldOptimizer() )->optimize( $this->defaults() );
		$this->assertSame( 'billing email', $out['billing']['billing_email']['autocomplete'] );
		$this->assertSame( 'billing postal-code', $out['billing']['billing_postcode']['autocomplete'] );
		$this->assertSame( 'shipping address-line1', $out['shipping']['shipping_address_1']['autocomplete'] );
	}

	public function test_names_share_a_row(): void {
		$out = ( new FieldOptimizer() )->optimize( $this->defaults() );
		$this->assertSame( array( 'form-row-first' ), $out['billing']['billing_first_name']['class'] );
		$this->assertSame( array( 'form-row-last' ), $out['billing']['billing_last_name']['class'] );
	}

	public function test_order_notes_relabelled(): void {
		$out = ( new FieldOptimizer() )->optimize( $this->defaults() );
		$this->assertSame( 'Delivery notes (optional)', $out['order']['order_comments']['label'] );
	}

	public function test_missing_groups_are_tolerated(): void {
		$out = ( new FieldOptimizer() )->optimize( array( 'billing' => array() ) );
		$this->assertSame( array(), $out['billing'] );
	}
}
