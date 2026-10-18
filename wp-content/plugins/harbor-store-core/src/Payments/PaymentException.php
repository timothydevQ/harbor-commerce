<?php
/**
 * Processor error with a machine code and retryability flag.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

final class PaymentException extends \RuntimeException {

	public function __construct(
		string $message,
		public readonly string $error_code = 'unknown',
		public readonly bool $retryable = false
	) {
		parent::__construct( $message );
	}

	/** Customer-safe message — never leak raw processor errors to the checkout. */
	public function customer_message(): string {
		return match ( $this->error_code ) {
			'card_declined'      => 'Your card was declined. Please try another card or payment method.',
			'insufficient_funds' => 'Your card has insufficient funds. Please try another card.',
			'expired_card'       => 'Your card has expired. Please use a different card.',
			'incorrect_cvc'      => 'The security code is incorrect. Please check and try again.',
			'network_error'      => 'We couldn\'t reach the payment provider. You have not been charged — please try again.',
			default              => 'We couldn\'t process your payment. You have not been charged — please try again or use another method.',
		};
	}
}
