<?php
/**
 * HTTP client for the Harbor Pay processor API.
 *
 * Harbor Pay is a sandbox processor modelled on Stripe's PaymentIntents API so the full
 * gateway lifecycle (tokenised card → charge → 3-D Secure → webhook → refund) can be
 * demonstrated end to end. Swap api_base for any processor with the same shape.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

defined( 'ABSPATH' ) || exit;

final class PaymentApiClient implements PaymentProcessor {

	public function __construct(
		private string $api_base,
		private string $secret_key,
		private int $timeout = 20
	) {}

	/**
	 * @param array<string,mixed> $body
	 * @return array<string,mixed>
	 * @throws PaymentException On transport or API error.
	 */
	public function request( string $method, string $path, array $body = array(), string $idempotency_key = '' ): array {
		$headers = array(
			'Authorization' => 'Bearer ' . $this->secret_key,
			'Content-Type'  => 'application/json',
			'User-Agent'    => 'HarborStoreCore/' . HARBOR_CORE_VERSION . ' WooCommerce/' . ( defined( 'WC_VERSION' ) ? WC_VERSION : '?' ),
		);
		if ( '' !== $idempotency_key ) {
			// Safe retries: the processor returns the original result instead of charging twice.
			$headers['Idempotency-Key'] = $idempotency_key;
		}

		$response = wp_remote_request(
			rtrim( $this->api_base, '/' ) . '/' . ltrim( $path, '/' ),
			array(
				'method'  => $method,
				'headers' => $headers,
				'body'    => 'GET' === $method ? null : wp_json_encode( $body ),
				'timeout' => $this->timeout,
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new PaymentException( 'Payment provider unreachable: ' . $response->get_error_message(), 'network_error', true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception messages are not echoed.
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) ? $data : array();

		if ( $code >= 400 ) {
			$error = $data['error'] ?? array();
			// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- exception messages are not echoed.
			throw new PaymentException(
				(string) ( $error['message'] ?? 'Payment failed.' ),
				(string) ( $error['code'] ?? 'http_' . $code ),
				$code >= 500 || 429 === $code
			);
			// phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		return $data;
	}

	/**
	 * @param array<string,mixed> $params
	 * @return array<string,mixed>
	 */
	public function create_payment_intent( array $params, string $idempotency_key ): array {
		return $this->request( 'POST', 'payment_intents', $params, $idempotency_key );
	}

	/** @return array<string,mixed> */
	public function retrieve_payment_intent( string $id ): array {
		return $this->request( 'GET', 'payment_intents/' . rawurlencode( $id ) );
	}

	/** @return array<string,mixed> */
	public function refund( string $intent_id, int $amount_minor, string $reason, string $idempotency_key ): array {
		return $this->request(
			'POST',
			'refunds',
			array(
				'payment_intent' => $intent_id,
				'amount'         => $amount_minor,
				'reason'         => $reason,
			),
			$idempotency_key
		);
	}
}
