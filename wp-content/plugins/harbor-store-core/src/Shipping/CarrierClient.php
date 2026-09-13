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
