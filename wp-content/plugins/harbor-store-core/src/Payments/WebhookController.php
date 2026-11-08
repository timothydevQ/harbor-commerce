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
			exit;
		}

		switch ( $event['type'] ) {
			case 'payment_intent.succeeded':
				if ( ! $order->is_paid() ) {
					$order->payment_complete( (string) ( $object['id'] ?? '' ) );
					$order->add_order_note( 'Payment confirmed by Harbor Pay webhook.' );
				}
				break;

			case 'payment_intent.payment_failed':
				if ( ! $order->is_paid() ) {
					$order->update_status( 'failed', 'Harbor Pay reported the payment failed: ' . sanitize_text_field( (string) ( $object['last_payment_error']['message'] ?? 'unknown' ) ) );
				}
				break;

			case 'charge.refunded':
				$order->add_order_note( 'Refund confirmed by Harbor Pay.' );
				break;

			case 'charge.dispute.created':
				$order->update_status( 'on-hold', 'Chargeback opened — respond in the Harbor Pay dashboard.' );
				do_action( 'harbor_dispute_opened', $order, $object );
				break;
		}

		$seen[] = (string) $event['id'];
		$order->update_meta_data( '_harbor_pay_events', array_slice( $seen, -50 ) );
		$order->save();

		status_header( 200 );
		exit;
	}

	/** @param array<string,mixed> $payload */
	private function find_order( array $payload ): ?\WC_Order {
		$order_id  = (int) ( $payload['metadata']['order_id'] ?? 0 );
		$order_key = (string) ( $payload['metadata']['order_key'] ?? '' );
		$order     = $order_id ? wc_get_order( $order_id ) : null;
		// Cross-check the order key so a forged order_id can't touch another order.
		if ( $order instanceof \WC_Order && hash_equals( $order->get_order_key(), $order_key ) ) {
			return $order;
		}
		return null;
	}
}
