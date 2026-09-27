<?php

namespace Harbor\Tests\Unit;

use Harbor\StoreCore\Conversion\FreeShippingProgress;
use PHPUnit\Framework\TestCase;

final class FreeShippingProgressTest extends TestCase {

	public function test_disabled_when_threshold_is_zero(): void {
		$state = ( new FreeShippingProgress( 0 ) )->for_subtotal( 50 );
		$this->assertFalse( $state['enabled'] );
		$this->assertSame( 'off', $state['stage'] );
	}

	public function test_empty_cart(): void {
		$state = ( new FreeShippingProgress( 75 ) )->for_subtotal( 0 );
		$this->assertSame( 'empty', $state['stage'] );
		$this->assertSame( 75.0, $state['remaining'] );
		$this->assertSame( 0, $state['percent'] );
	}

	public function test_started(): void {
		$state = ( new FreeShippingProgress( 75 ) )->for_subtotal( 30 );
		$this->assertSame( 'started', $state['stage'] );
		$this->assertSame( 45.0, $state['remaining'] );
		$this->assertSame( 40, $state['percent'] );
