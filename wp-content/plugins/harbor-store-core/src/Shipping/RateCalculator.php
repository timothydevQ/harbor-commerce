<?php
/**
 * Pure shipping-rate engine (no WordPress dependencies — fully unit tested).
 *
 * Models how parcel carriers bill: each package is charged on the greater of actual
 * weight and dimensional weight (L×W×H / divisor), rounded up to the next pound,
 * then priced from a zone table. Used both as the offline fallback for the live
 * carrier API and as the source of truth for estimated rates in tests.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Shipping;

final class RateCalculator {

	/** Retail dimensional divisor (in³/lb) used by UPS/FedEx for US domestic. */
	public const DIM_DIVISOR = 139;

	/**
	 * Zone → service → [base, per_lb, transit_days].
	 *
	 * @var array<string,array<string,array{0:float,1:float,2:int}>>
	 */
	private const TABLE = array(
		'local'    => array(
			'ground'  => array( 5.95, 0.35, 2 ),
			'express' => array( 12.95, 0.80, 1 ),
		),
		'domestic' => array(
			'ground'  => array( 7.95, 0.55, 5 ),
			'express' => array( 19.95, 1.40, 2 ),
		),
		'canada'   => array(
			'ground'  => array( 16.95, 1.10, 8 ),
			'express' => array( 34.95, 2.25, 4 ),
		),
	);

	public function __construct(
		private float $handling_fee = 0.0,
		private float $max_package_lb = 50.0
	) {}

	/**
	 * Billable weight for one parcel.
	 *
	 * @param float $weight_lb Actual weight.
	 * @param float $l Length (in).
	 * @param float $w Width (in).
	 * @param float $h Height (in).
	 */
	public static function billable_weight( float $weight_lb, float $l, float $w, float $h ): int {
		$dim = ( $l > 0 && $w > 0 && $h > 0 ) ? ( $l * $w * $h ) / self::DIM_DIVISOR : 0.0;
		return (int) max( 1, ceil( max( $weight_lb, $dim ) - 1e-9 ) );
	}

	/**
	 * Splits cart lines into parcels no heavier than the max package weight.
	 * Each unit is treated as its own box (good default for boxed outdoor gear);
	 * small items are consolidated into a shared parcel when under 1 lb each.
	 *
	 * @param list<array{weight:float,length:float,width:float,height:float,qty:int}> $items
	 * @return list<int> Billable weight per parcel.
	 */
	public function parcels( array $items ): array {
		$parcels     = array();
		$consolidate = 0.0;

		foreach ( $items as $item ) {
			$qty = max( 0, (int) $item['qty'] );
			for ( $i = 0; $i < $qty; $i++ ) {
				if ( $item['weight'] < 1.0 && $item['length'] * $item['width'] * $item['height'] < 200 ) {
					$consolidate += $item['weight'];
					continue;
				}
				$parcels[] = min(
					(int) ceil( $this->max_package_lb ),
					self::billable_weight( $item['weight'], $item['length'], $item['width'], $item['height'] )
				);
			}
		}

		while ( $consolidate > 0 ) {
			$chunk        = min( $consolidate, $this->max_package_lb );
			$parcels[]    = (int) max( 1, ceil( $chunk - 1e-9 ) );
			$consolidate -= $chunk;
		}

		return $parcels;
	}

	/**
	 * Quote every service for a zone.
	 *
	 * @param list<array{weight:float,length:float,width:float,height:float,qty:int}> $items
	 * @return array<string,array{cost:float,transit_days:int,parcels:int}>
	 */
	public function quote( string $zone, array $items ): array {
		if ( ! isset( self::TABLE[ $zone ] ) ) {
			throw new \InvalidArgumentException( "Unknown shipping zone: {$zone}" ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception messages are not echoed.
		}

		$parcels = $this->parcels( $items );
		if ( array() === $parcels ) {
			return array();
		}

		$quotes = array();
		foreach ( self::TABLE[ $zone ] as $service => [ $base, $per_lb, $days ] ) {
			$cost = 0.0;
			foreach ( $parcels as $lb ) {
				// First pound is included in the base price.
				$cost += $base + max( 0, $lb - 1 ) * $per_lb;
			}
			$quotes[ $service ] = array(
				'cost'         => round( $cost + $this->handling_fee, 2 ),
				'transit_days' => $days,
				'parcels'      => count( $parcels ),
			);
		}
		return $quotes;
	}

	/** Maps a WooCommerce destination to a rate zone. */
	public static function zone_for( string $country, string $state, string $origin_state = 'MI' ): ?string {
		return match ( true ) {
			'US' === $country && strtoupper( $state ) === $origin_state => 'local',
			'US' === $country                                         => 'domestic',
			'CA' === $country                                         => 'canada',
			default                                                   => null,
		};
	}

	/**
	 * Adds business days (skipping weekends) to get an estimated delivery date.
	 */
	public static function estimated_delivery( \DateTimeImmutable $ship_date, int $transit_days ): \DateTimeImmutable {
		$date  = $ship_date;
		$added = 0;
		while ( $added < $transit_days ) {
			$date = $date->modify( '+1 day' );
			if ( (int) $date->format( 'N' ) < 6 ) {
				++$added;
			}
		}
		return $date;
	}
}
