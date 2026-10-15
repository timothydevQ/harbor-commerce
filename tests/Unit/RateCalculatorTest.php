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

	public function test_parcels_are_capped_at_max_package_weight(): void {
		$calc = new RateCalculator( 0.0, 50.0 );
		$this->assertSame( array( 50 ), $calc->parcels( array( self::item( 70, '10x10x10' ) ) ) );
	}

	public function test_domestic_quote(): void {
		$calc  = new RateCalculator();
		$quote = $calc->quote( 'domestic', array( self::item( 4.2, '6x6x6' ) ) ); // 5 lb billable
		// ground: 7.95 + 4 × 0.55 = 10.15 ; express: 19.95 + 4 × 1.40 = 25.55
		$this->assertEqualsWithDelta( 10.15, $quote['ground']['cost'], 0.001 );
		$this->assertEqualsWithDelta( 25.55, $quote['express']['cost'], 0.001 );
		$this->assertSame( 5, $quote['ground']['transit_days'] );
		$this->assertSame( 1, $quote['ground']['parcels'] );
	}

	public function test_handling_fee_is_added_once_per_shipment(): void {
		$with    = ( new RateCalculator( 2.50 ) )->quote( 'local', array( self::item( 1.8, '18x11x7', 2 ) ) );
		$without = ( new RateCalculator() )->quote( 'local', array( self::item( 1.8, '18x11x7', 2 ) ) );
		$this->assertEqualsWithDelta( 2.50, $with['ground']['cost'] - $without['ground']['cost'], 0.001 );
	}

	public function test_empty_cart_returns_no_quotes(): void {
		$this->assertSame( array(), ( new RateCalculator() )->quote( 'domestic', array() ) );
	}

	public function test_unknown_zone_throws(): void {
		$this->expectException( \InvalidArgumentException::class );
		( new RateCalculator() )->quote( 'mars', array( self::item( 1, '1x1x1' ) ) );
	}

	public function test_zone_mapping(): void {
		$this->assertSame( 'local', RateCalculator::zone_for( 'US', 'mi' ) );
		$this->assertSame( 'domestic', RateCalculator::zone_for( 'US', 'CA' ) );
		$this->assertSame( 'canada', RateCalculator::zone_for( 'CA', 'ON' ) );
		$this->assertNull( RateCalculator::zone_for( 'GB', '' ) );
	}

	public function test_delivery_estimate_skips_weekends(): void {
		$friday = new \DateTimeImmutable( '2026-12-04' ); // Friday
		$this->assertSame( '2026-12-07', RateCalculator::estimated_delivery( $friday, 1 )->format( 'Y-m-d' ) ); // Monday
		$this->assertSame( '2026-12-11', RateCalculator::estimated_delivery( $friday, 5 )->format( 'Y-m-d' ) ); // next Friday
	}
}
