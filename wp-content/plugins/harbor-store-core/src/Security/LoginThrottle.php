<?php
/**
 * Brute-force login throttling keyed by IP + username (pure logic, unit tested).
 * Storage is injected so WordPress uses transients/object cache and tests use memory.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Security;

final class LoginThrottle {

	public function __construct(
		private KeyValueStore $store,
		private int $max_attempts = 5,
		private int $lockout_seconds = 900
	) {}

	private function key( string $ip, string $username ): string {
		// Hash so raw IPs/usernames are never stored as option names.
