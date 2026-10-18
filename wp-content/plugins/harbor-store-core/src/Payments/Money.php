<?php
/**
 * Currency helpers (pure, unit tested).
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

final class Money {

	private const ZERO_DECIMAL = array( 'BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );

	/** Converts a decimal amount to processor minor units (cents), respecting zero-decimal currencies. */
	public static function to_minor_units( float $amount, string $currency ): int {
		return in_array( strtoupper( $currency ), self::ZERO_DECIMAL, true )
			? (int) round( $amount )
			: (int) round( $amount * 100 );
	}
}
