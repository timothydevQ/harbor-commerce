<?php
/**
 * Receives signed processor webhooks at /wc-api/harbor_pay and reconciles orders.
 *
 * Idempotent: each event id is recorded on the order so redeliveries are no-ops.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

defined( 'ABSPATH' ) || exit;

final class WebhookController {

	public function register(): void {
		add_action( 'woocommerce_api_harbor_pay', array( $this, 'handle' ) );
	}

	public function handle(): void {
		$payload = (string) file_get_contents( 'php://input' );
		$header  = isset( $_SERVER['HTTP_HARBOR_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HARBOR_SIGNATURE'] ) ) : '';
		$secret  = defined( 'HARBOR_PAY_SECRET' ) ? (string) HARBOR_PAY_SECRET : '';

		if ( '' === $secret || ! ( new WebhookSignature( $secret ) )->verify( $payload, $header ) ) {
			wc_get_logger()->warning( 'Rejected webhook with invalid signature.', array( 'source' => 'harbor-pay' ) );
			status_header( 400 );
			exit;
		}

		$event = json_decode( $payload, true );
		if ( ! is_array( $event ) || empty( $event['id'] ) || empty( $event['type'] ) ) {
			status_header( 400 );
			exit;
		}

		$object = $event['data']['object'] ?? array();
		$order  = $this->find_order( $object );
		if ( ! $order ) {
			// Acknowledge so the processor stops retrying events for orders we don't own.
			status_header( 200 );
			exit;
		}

		$seen = (array) $order->get_meta( '_harbor_pay_events' );
		if ( in_array( $event['id'], $seen, true ) ) {
			status_header( 200 );
