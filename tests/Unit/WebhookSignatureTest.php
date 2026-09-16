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
