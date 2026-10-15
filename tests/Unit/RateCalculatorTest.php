<?php

namespace Harbor\Tests\Unit;

use Harbor\StoreCore\Shipping\RateCalculator;
use PHPUnit\Framework\TestCase;

final class RateCalculatorTest extends TestCase {

	private static function item( float $lb, string $dims, int $qty = 1 ): array {
		[ $l, $w, $h ] = array_map( 'floatval', explode( 'x', $dims ) );
		return array( 'weight' => $lb, 'length' => $l, 'width' => $w, 'height' => $h, 'qty' => $qty );
	}

	public function test_billable_weight_uses_actual_when_heavier(): void {
		// 6x6x6 = 216 in³ / 139 = 1.55 lb dim; actual 4.2 lb → 5 lb billable.
		$this->assertSame( 5, RateCalculator::billable_weight( 4.2, 6, 6, 6 ) );
	}

	public function test_billable_weight_uses_dimensional_when_bulky(): void {
		// Light but bulky pack box: 24x13x10 = 3120 / 139 = 22.4 → 23 lb billable despite 3.1 lb actual.
		$this->assertSame( 23, RateCalculator::billable_weight( 3.1, 24, 13, 10 ) );
	}

	public function test_billable_weight_minimum_is_one_pound(): void {
		$this->assertSame( 1, RateCalculator::billable_weight( 0.1, 0, 0, 0 ) );
	}

	public function test_exact_integer_weight_is_not_rounded_up(): void {
		$this->assertSame( 2, RateCalculator::billable_weight( 2.0, 0, 0, 0 ) );
	}

	public function test_small_items_are_consolidated_into_one_parcel(): void {
		$calc    = new RateCalculator();
		$parcels = $calc->parcels( array( self::item( 0.2, '6x2x1', 3 ) ) ); // 3 fire starters
		$this->assertSame( array( 1 ), $parcels );
	}

	public function test_each_boxed_unit_ships_separately(): void {
		$calc    = new RateCalculator();
		$parcels = $calc->parcels( array( self::item( 1.8, '18x11x7', 2 ) ) ); // 1386/139 = 9.97 → 10 lb each
		$this->assertSame( array( 10, 10 ), $parcels );
	}
