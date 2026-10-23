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
			);
		}

		$subtotal  = max( 0.0, $subtotal );
		$remaining = max( 0.0, round( $this->threshold - $subtotal, 2 ) );
		$percent   = (int) min( 100, floor( ( $subtotal / $this->threshold ) * 100 ) );
		$qualified = $remaining <= 0.0;

		// Stage drives copy + colour: "close" is the nudge window that most lifts AOV.
		$stage = match ( true ) {
			$qualified       => 'qualified',
			$percent >= 70   => 'close',
			$subtotal > 0    => 'started',
			default          => 'empty',
		};

		return array(
			'enabled'   => true,
			'qualified' => $qualified,
			'remaining' => $remaining,
			'percent'   => $percent,
			'stage'     => $stage,
		);
	}
}
