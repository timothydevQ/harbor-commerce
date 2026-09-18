<?php
/**
 * Business rules for which payment methods appear at checkout, and in what order.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

use Harbor\StoreCore\Support\Settings;

defined( 'ABSPATH' ) || exit;

final class GatewayRules {

	/** Preferred display order — express wallets first, card next, fallbacks last. */
	private const ORDER = array( 'stripe', 'harbor_pay', 'ppcp-gateway', 'bacs', 'cod' );

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter' ), 20 );
	}

	/**
	 * @param array<string,\WC_Payment_Gateway> $gateways
	 * @return array<string,\WC_Payment_Gateway>
	 */
	public function filter( array $gateways ): array {
		if ( is_admin() || ! WC()->cart ) {
			return $gateways;
		}

		$total = (float) WC()->cart->get_total( 'edit' );

		// Cash on delivery: high-value orders carry too much fraud/refusal risk.
		if ( isset( $gateways['cod'] ) && $total > $this->settings->float( 'cod_max_order_total' ) ) {
			unset( $gateways['cod'] );
		}

		// Bank transfer only for orders large enough to justify the slower flow.
		if ( isset( $gateways['bacs'] ) && $total < 500 ) {
			unset( $gateways['bacs'] );
		}

		uksort(
			$gateways,
			static function ( string $a, string $b ): int {
				$ia = array_search( $a, self::ORDER, true );
				$ib = array_search( $b, self::ORDER, true );
				return ( false === $ia ? 99 : $ia ) <=> ( false === $ib ? 99 : $ib );
			}
		);

		return $gateways;
	}
}
