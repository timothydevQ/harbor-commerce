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
		return 'harbor_login_' . substr( hash( 'sha256', strtolower( trim( $username ) ) . '|' . $ip ), 0, 32 );
	}

	public function is_locked( string $ip, string $username ): bool {
		$state = $this->store->get( $this->key( $ip, $username ) );
		return is_array( $state ) && ( $state['attempts'] ?? 0 ) >= $this->max_attempts;
	}

	/** Records a failure; returns remaining attempts before lockout. */
	public function record_failure( string $ip, string $username ): int {
		$key      = $this->key( $ip, $username );
		$state    = $this->store->get( $key );
		$attempts = ( is_array( $state ) ? (int) ( $state['attempts'] ?? 0 ) : 0 ) + 1;
		$this->store->set( $key, array( 'attempts' => $attempts ), $this->lockout_seconds );
		return max( 0, $this->max_attempts - $attempts );
	}

	public function clear( string $ip, string $username ): void {
		$this->store->delete( $this->key( $ip, $username ) );
	}
}
