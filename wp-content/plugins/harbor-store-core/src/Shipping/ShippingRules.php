<?php
/**
 * Rate presentation rules.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Shipping;

defined( 'ABSPATH' ) || exit;

final class ShippingRules {

	public function register(): void {
		add_filter( 'woocommerce_package_rates', array( $this, 'prefer_free_shipping' ), 100 );
		add_filter( 'woocommerce_shipping_package_name', static fn() => __( 'Delivery', 'harbor-store-core' ) );
	}

	/**
	 * When free shipping is unlocked, hide paid *standard* rates (they'd be a strictly worse choice)
	 * but keep Express and Local pickup, which are still meaningful options.
	 *
	 * @param array<string,\WC_Shipping_Rate> $rates
	 * @return array<string,\WC_Shipping_Rate>
	 */
	public function prefer_free_shipping( array $rates ): array {
		$has_free = false;
		foreach ( $rates as $rate ) {
			if ( 'free_shipping' === $rate->get_method_id() ) {
				$has_free = true;
				break;
			}
		}
		if ( ! $has_free ) {
			return $rates;
		}
		return array_filter(
			$rates,
			static function ( \WC_Shipping_Rate $rate ): bool {
				if ( 'harbor_carrier_rate' !== $rate->get_method_id() ) {
					return true;
				}
				$meta = $rate->get_meta_data();
				return 'express' === ( $meta['service'] ?? '' );
			}
		);
	}
}
