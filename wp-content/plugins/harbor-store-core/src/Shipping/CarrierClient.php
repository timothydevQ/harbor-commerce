<?php
/**
 * Live carrier rate API client with caching and circuit breaking.
 *
 * Talks to a rate-shopping API (Shippo/EasyPost/ShipStation-style JSON). If the API is
 * slow or down, checkout must not break: failures trip a short circuit breaker and the
 * shipping method falls back to the local RateCalculator table.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Shipping;

defined( 'ABSPATH' ) || exit;

final class CarrierClient {

	private const BREAKER_KEY = 'harbor_carrier_breaker';

	public function __construct(
		private string $api_url,
		private string $api_key,
		private int $timeout = 4,       // Shipping quotes run during checkout AJAX — keep this tight.
		private int $cache_ttl = 1800
	) {}

	public function is_configured(): bool {
		return '' !== $this->api_url && '' !== $this->api_key;
	}

	/**
	 * @param array<string,string>                                                   $destination country,state,postcode,city
	 * @param list<array{weight:float,length:float,width:float,height:float,qty:int}> $items
	 * @return array<string,array{cost:float,transit_days:int,carrier:string}>|null Null when unavailable.
	 */
	public function rates( array $destination, array $items ): ?array {
		if ( ! $this->is_configured() || get_transient( self::BREAKER_KEY ) ) {
			return null;
		}

		$cache_key = 'harbor_rates_' . md5( wp_json_encode( array( $destination, $items ) ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_remote_post(
			$this->api_url,
			array(
				'timeout' => $this->timeout,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'origin'      => array(
							'country'  => WC()->countries->get_base_country(),
							'state'    => WC()->countries->get_base_state(),
							'postcode' => WC()->countries->get_base_postcode(),
						),
						'destination' => $destination,
						'parcels'     => $items,
						'units'       => array( 'weight' => 'lb', 'dimension' => 'in' ),
					)
				),
