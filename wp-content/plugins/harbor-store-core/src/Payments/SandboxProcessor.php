<?php
/**
 * In-process sandbox processor, used in test mode when no API base URL is configured, so the
 * whole checkout works locally and in CI without network access or processor credentials.
 *
 * Outcomes follow the card's last four digits (the sandbox card field puts them in the token,
 * `tok_sandbox_<last4>_<time>`), using the familiar processor test numbers:
 *
 *   4242 4242 4242 4242  succeeds
 *   4000 0000 0000 0002  card_declined
 *   4000 0000 0000 9995  insufficient_funds
 *   4000 0000 0000 0069  expired_card
 *   4000 0000 0000 0127  incorrect_cvc
 *   anything else        succeeds
 *
 * It never contacts anyone and moves no money. The gateway refuses to use it outside test mode.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

final class SandboxProcessor implements PaymentProcessor {

	/** @var array<string,string> last four digits => error code */
	public const DECLINES = array(
		'0002' => 'card_declined',
		'9995' => 'insufficient_funds',
		'0069' => 'expired_card',
		'0127' => 'incorrect_cvc',
	);

	/**
	 * @param array<string,mixed> $params
	 * @return array<string,mixed>
	 * @throws PaymentException For the decline test cards.
	 */
	public function create_payment_intent( array $params, string $idempotency_key ): array {
		$last4 = preg_match( '/^tok_sandbox_(\d{4})_/', (string) ( $params['source'] ?? '' ), $m ) ? $m[1] : '';
		if ( isset( self::DECLINES[ $last4 ] ) ) {
			throw new PaymentException( 'Sandbox decline: ' . self::DECLINES[ $last4 ], self::DECLINES[ $last4 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception messages are not echoed.
		}
		return array(
			// Derived from the idempotency key, so a retried request returns the same intent.
			'id'       => 'pi_sandbox_' . substr( hash( 'sha256', $idempotency_key ), 0, 24 ),
			'status'   => 'succeeded',
			'amount'   => (int) ( $params['amount'] ?? 0 ),
			'currency' => (string) ( $params['currency'] ?? '' ),
			'livemode' => false,
		);
	}

	/** @return array<string,mixed> */
	public function retrieve_payment_intent( string $id ): array {
		return array(
			'id'       => $id,
			'status'   => 'succeeded',
			'livemode' => false,
		);
	}

	/** @return array<string,mixed> */
	public function refund( string $intent_id, int $amount_minor, string $reason, string $idempotency_key ): array {
		return array(
			'id'             => 're_sandbox_' . substr( hash( 'sha256', $idempotency_key ), 0, 24 ),
			'payment_intent' => $intent_id,
			'amount'         => $amount_minor,
			'status'         => 'succeeded',
		);
	}
}
