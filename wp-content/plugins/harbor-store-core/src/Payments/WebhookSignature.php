<?php
/**
 * HMAC-SHA256 webhook signature verification (pure, unit tested).
 *
 * Header format (Stripe-style): "t=1733000000,v1=<hex hmac>[,v1=<rotated secret hmac>]".
 * Signed payload is "{timestamp}.{raw_body}". A timestamp tolerance blocks replay attacks,
 * and hash_equals() avoids timing side-channels.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

final class WebhookSignature {

	public function __construct(
		private string $secret,
		private int $tolerance_seconds = 300
	) {
		if ( '' === $secret ) {
			throw new \InvalidArgumentException( 'Webhook secret must not be empty.' );
		}
	}

	public function sign( string $payload, int $timestamp ): string {
		return 't=' . $timestamp . ',v1=' . hash_hmac( 'sha256', $timestamp . '.' . $payload, $this->secret );
	}

	public function verify( string $payload, string $header, ?int $now = null ): bool {
		$now       = $now ?? time();
