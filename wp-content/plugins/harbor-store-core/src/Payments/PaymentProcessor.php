<?php
/**
 * What the Harbor Pay gateway needs from a card processor.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

interface PaymentProcessor {

	/**
	 * @param array<string,mixed> $params
	 * @return array<string,mixed>
	 * @throws PaymentException On a decline or transport error.
	 */
	public function create_payment_intent( array $params, string $idempotency_key ): array;

	/** @return array<string,mixed> */
	public function retrieve_payment_intent( string $id ): array;

	/** @return array<string,mixed> */
	public function refund( string $intent_id, int $amount_minor, string $reason, string $idempotency_key ): array;
}
