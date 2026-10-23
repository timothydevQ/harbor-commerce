<?php
/**
 * Pure progress calculation for the free-shipping bar (unit tested).
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Conversion;

final class FreeShippingProgress {

	public function __construct( private float $threshold ) {}

	/**
	 * @return array{enabled:bool,qualified:bool,remaining:float,percent:int,stage:string}
	 */
	public function for_subtotal( float $subtotal ): array {
		if ( $this->threshold <= 0 ) {
			return array(
				'enabled'   => false,
				'qualified' => false,
				'remaining' => 0.0,
				'percent'   => 0,
				'stage'     => 'off',
