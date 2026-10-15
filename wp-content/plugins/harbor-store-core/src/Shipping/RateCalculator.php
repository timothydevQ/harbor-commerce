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
