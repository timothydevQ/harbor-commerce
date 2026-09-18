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
