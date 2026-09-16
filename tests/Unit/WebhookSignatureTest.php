<?php

namespace Harbor\Tests\Unit;

use Harbor\StoreCore\Payments\WebhookSignature;
use PHPUnit\Framework\TestCase;

final class WebhookSignatureTest extends TestCase {

	private const SECRET  = 'whsec_test_123';
	private const PAYLOAD = '{"id":"evt_1","type":"payment_intent.succeeded"}';
	private const NOW     = 1764633600;

	public function test_valid_signature_passes(): void {
		$sig    = new WebhookSignature( self::SECRET );
		$header = $sig->sign( self::PAYLOAD, self::NOW );
		$this->assertTrue( $sig->verify( self::PAYLOAD, $header, self::NOW + 10 ) );
	}

	public function test_tampered_payload_fails(): void {
		$sig    = new WebhookSignature( self::SECRET );
		$header = $sig->sign( self::PAYLOAD, self::NOW );
		$this->assertFalse( $sig->verify( str_replace( 'evt_1', 'evt_2', self::PAYLOAD ), $header, self::NOW ) );
	}

	public function test_wrong_secret_fails(): void {
		$header = ( new WebhookSignature( 'other' ) )->sign( self::PAYLOAD, self::NOW );
		$this->assertFalse( ( new WebhookSignature( self::SECRET ) )->verify( self::PAYLOAD, $header, self::NOW ) );
	}

	public function test_replay_outside_tolerance_fails(): void {
		$sig    = new WebhookSignature( self::SECRET, 300 );
		$header = $sig->sign( self::PAYLOAD, self::NOW );
		$this->assertFalse( $sig->verify( self::PAYLOAD, $header, self::NOW + 301 ) );
	}

	public function test_secret_rotation_accepts_any_matching_v1(): void {
		$sig  = new WebhookSignature( self::SECRET );
		$good = substr( $sig->sign( self::PAYLOAD, self::NOW ), strlen( 't=' . self::NOW . ',' ) );
		$this->assertTrue( $sig->verify( self::PAYLOAD, 't=' . self::NOW . ',v1=deadbeef,' . $good, self::NOW ) );
	}

	public function test_malformed_headers_fail(): void {
		$sig = new WebhookSignature( self::SECRET );
		foreach ( array( '', 'garbage', 't=abc,v1=00', 'v1=00', 't=' . self::NOW ) as $header ) {
			$this->assertFalse( $sig->verify( self::PAYLOAD, $header, self::NOW ), "header: {$header}" );
		}
	}

	public function test_empty_secret_rejected(): void {
		$this->expectException( \InvalidArgumentException::class );
		new WebhookSignature( '' );
	}
}
