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
	}

	public function test_close_nudge_window_starts_at_70_percent(): void {
		$this->assertSame( 'started', ( new FreeShippingProgress( 100 ) )->for_subtotal( 69.99 )['stage'] );
		$this->assertSame( 'close', ( new FreeShippingProgress( 100 ) )->for_subtotal( 70 )['stage'] );
	}

	public function test_qualified_at_exact_threshold(): void {
		$state = ( new FreeShippingProgress( 75 ) )->for_subtotal( 75 );
		$this->assertTrue( $state['qualified'] );
		$this->assertSame( 0.0, $state['remaining'] );
		$this->assertSame( 100, $state['percent'] );
	}

	public function test_percent_never_exceeds_100(): void {
		$this->assertSame( 100, ( new FreeShippingProgress( 75 ) )->for_subtotal( 500 )['percent'] );
	}

	public function test_float_precision_does_not_leave_a_cent_remaining(): void {
		// 0.1 + 0.2 style rounding must not show "$0.00 away".
		$state = ( new FreeShippingProgress( 0.3 ) )->for_subtotal( 0.1 + 0.2 );
		$this->assertTrue( $state['qualified'] );
	}

	public function test_negative_subtotal_is_clamped(): void {
		$this->assertSame( 0, ( new FreeShippingProgress( 75 ) )->for_subtotal( -10 )['percent'] );
	}
}
