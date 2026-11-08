<?php

namespace Harbor\Tests\Unit;

use Harbor\StoreCore\Payments\Money;
use Harbor\Tests\Support\MemoryStore;
use Harbor\StoreCore\Security\LoginThrottle;
use Harbor\StoreCore\Security\SecurityHeaders;
use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase {

	public function test_login_locks_after_max_attempts(): void {
		$t = new LoginThrottle( new MemoryStore(), 3, 900 );
		$this->assertSame( 2, $t->record_failure( '1.2.3.4', 'alice' ) );
		$this->assertSame( 1, $t->record_failure( '1.2.3.4', 'alice' ) );
		$this->assertFalse( $t->is_locked( '1.2.3.4', 'alice' ) );
		$this->assertSame( 0, $t->record_failure( '1.2.3.4', 'alice' ) );
		$this->assertTrue( $t->is_locked( '1.2.3.4', 'alice' ) );
	}

	public function test_lock_is_per_ip_and_username(): void {
		$t = new LoginThrottle( new MemoryStore(), 1, 900 );
		$t->record_failure( '1.2.3.4', 'alice' );
		$this->assertTrue( $t->is_locked( '1.2.3.4', 'ALICE ' ) ); // normalised
		$this->assertFalse( $t->is_locked( '5.6.7.8', 'alice' ) );
		$this->assertFalse( $t->is_locked( '1.2.3.4', 'bob' ) );
	}

	public function test_success_clears_counter(): void {
		$store = new MemoryStore();
		$t     = new LoginThrottle( $store, 2, 900 );
		$t->record_failure( '1.2.3.4', 'alice' );
		$t->clear( '1.2.3.4', 'alice' );
		$this->assertSame( array(), $store->data );
	}

	public function test_store_keys_do_not_leak_ip_or_username(): void {
		$store = new MemoryStore();
		( new LoginThrottle( $store ) )->record_failure( '10.0.0.1', 'alice' );
		$key = array_key_first( $store->data );
		$this->assertStringNotContainsString( 'alice', $key );
		$this->assertStringNotContainsString( '10.0.0.1', $key );
		$this->assertLessThanOrEqual( 172, strlen( $key ) ); // transient name limit
	}

	public function test_headers_report_only_csp_by_default(): void {
		$h = ( new SecurityHeaders() )->headers( true, false, false );
		$this->assertArrayHasKey( 'Content-Security-Policy-Report-Only', $h );
		$this->assertArrayNotHasKey( 'Content-Security-Policy', $h );
		// Ignored by browsers in Report-Only (and logged as a console error), so omitted there.
		$this->assertStringNotContainsString( 'upgrade-insecure-requests', $h['Content-Security-Policy-Report-Only'] );
		$this->assertSame( 'nosniff', $h['X-Content-Type-Options'] );
		$this->assertStringContainsString( 'max-age=31536000', $h['Strict-Transport-Security'] );
	}

	public function test_enforced_csp_allows_payment_providers(): void {
		$h = ( new SecurityHeaders( false ) )->headers( true, false, false );
		$csp = $h['Content-Security-Policy'];
		$this->assertStringContainsString( 'https://js.stripe.com', $csp );
		$this->assertStringContainsString( 'https://www.paypal.com', $csp );
		$this->assertStringContainsString( "object-src 'none'", $csp );
		$this->assertStringContainsString( "frame-ancestors 'self'", $csp );
		$this->assertStringContainsString( 'upgrade-insecure-requests', $csp );
	}

	public function test_no_hsts_over_http_and_no_csp_in_admin(): void {
		$h = ( new SecurityHeaders() )->headers( false, true, false );
		$this->assertArrayNotHasKey( 'Strict-Transport-Security', $h );
		$this->assertArrayNotHasKey( 'Content-Security-Policy-Report-Only', $h );
	}

	public function test_sensitive_pages_are_no_store(): void {
		$h = ( new SecurityHeaders() )->headers( true, false, true );
		$this->assertStringContainsString( 'no-store', $h['Cache-Control'] );
	}

	public function test_money_minor_units(): void {
		$this->assertSame( 1999, Money::to_minor_units( 19.99, 'USD' ) );
		$this->assertSame( 1015, Money::to_minor_units( 10.15, 'usd' ) ); // float 10.15*100 = 1014.999…
		$this->assertSame( 1500, Money::to_minor_units( 1500, 'JPY' ) );
	}
}
