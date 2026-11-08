<?php

namespace Harbor\Tests\Unit;

use Harbor\StoreCore\Payments\PaymentException;
use Harbor\StoreCore\Payments\SandboxProcessor;
use PHPUnit\Framework\TestCase;

final class SandboxProcessorTest extends TestCase {

	private function charge( string $last4, string $idempotency = 'wc_1_abc' ): array {
		return ( new SandboxProcessor() )->create_payment_intent(
			array(
				'amount'   => 8900,
				'currency' => 'usd',
				'source'   => 'tok_sandbox_' . $last4 . '_1764633600000',
			),
			$idempotency
		);
	}

	public function test_success_card_succeeds(): void {
		$intent = $this->charge( '4242' );
		$this->assertSame( 'succeeded', $intent['status'] );
		$this->assertSame( 8900, $intent['amount'] );
		$this->assertStringStartsWith( 'pi_sandbox_', $intent['id'] );
		$this->assertFalse( $intent['livemode'] );
	}

	public function test_same_idempotency_key_returns_same_intent(): void {
		$this->assertSame( $this->charge( '4242' )['id'], $this->charge( '4242' )['id'] );
		$this->assertNotSame( $this->charge( '4242' )['id'], $this->charge( '4242', 'wc_2_def' )['id'] );
	}

	/** @dataProvider declines */
	public function test_decline_cards_throw_with_code( string $last4, string $code ): void {
		try {
			$this->charge( $last4 );
			$this->fail( 'expected a decline' );
		} catch ( PaymentException $e ) {
			$this->assertSame( $code, $e->error_code );
			$this->assertFalse( $e->retryable );
		}
	}

	public static function declines(): array {
		return array(
			'declined'     => array( '0002', 'card_declined' ),
			'insufficient' => array( '9995', 'insufficient_funds' ),
			'expired'      => array( '0069', 'expired_card' ),
			'cvc'          => array( '0127', 'incorrect_cvc' ),
		);
	}

	public function test_refund_echoes_amount(): void {
		$refund = ( new SandboxProcessor() )->refund( 'pi_sandbox_x', 500, 'requested_by_customer', 'refund_1' );
		$this->assertSame( 500, $refund['amount'] );
		$this->assertSame( 'pi_sandbox_x', $refund['payment_intent'] );
	}
}
