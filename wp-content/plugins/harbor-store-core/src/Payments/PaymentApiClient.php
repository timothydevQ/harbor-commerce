<?php
/**
 * HTTP client for the Harbor Pay processor API.
 *
 * Harbor Pay is a sandbox processor modelled on Stripe's PaymentIntents API so the full
 * gateway lifecycle (tokenised card → charge → 3-D Secure → webhook → refund) can be
 * demonstrated end to end. Swap api_base for any processor with the same shape.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

defined( 'ABSPATH' ) || exit;

final class PaymentApiClient {

	public function __construct(
		private string $api_base,
		private string $secret_key,
		private int $timeout = 20
	) {}

	/**
	 * @param array<string,mixed> $body
	 * @return array<string,mixed>
	 * @throws PaymentException On transport or API error.
	 */
	public function request( string $method, string $path, array $body = array(), string $idempotency_key = '' ): array {
		$headers = array(
			'Authorization' => 'Bearer ' . $this->secret_key,
			'Content-Type'  => 'application/json',
