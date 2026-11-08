<?php

namespace Harbor\Tests\Unit;

use Harbor\StoreCore\Support\MailSender;
use PHPUnit\Framework\TestCase;

final class MailSenderTest extends TestCase {

	/** Stand-in for WordPress's is_email(): requires a dot in the domain, like the real one. */
	public static function valid( string $email ): bool {
		return (bool) preg_match( '/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i', $email );
	}

	public function test_keeps_a_valid_default(): void {
		$this->assertSame( 'wordpress@shop.example.com', MailSender::pick( 'wordpress@shop.example.com', array( 'store@x.com' ), array( self::class, 'valid' ) ) );
	}

	public function test_replaces_dotless_localhost_address(): void {
		$this->assertSame( 'store@x.com', MailSender::pick( 'wordpress@localhost', array( '', 'store@x.com', 'admin@x.com' ), array( self::class, 'valid' ) ) );
	}

	public function test_skips_invalid_candidates(): void {
		$this->assertSame( 'admin@x.com', MailSender::pick( 'wordpress@localhost', array( 'not-an-email', 'admin@x.com' ), array( self::class, 'valid' ) ) );
	}

	public function test_returns_current_when_nothing_is_valid(): void {
		$this->assertSame( 'wordpress@localhost', MailSender::pick( 'wordpress@localhost', array( '' ), array( self::class, 'valid' ) ) );
	}
}
