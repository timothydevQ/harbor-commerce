<?php
/**
 * Harbor Pay — a complete custom WooCommerce payment gateway.
 *
 * Demonstrates: settings API, tokenised card fields (no raw PAN touches the server — PCI SAQ A-EP),
 * idempotent charges, 3-D Secure redirect handling, refunds from wp-admin, order notes,
 * HPOS-safe order meta, and asynchronous confirmation via signed webhooks.
 *
 * @package Harbor\StoreCore
 */

namespace Harbor\StoreCore\Payments;

defined( 'ABSPATH' ) || exit;

class HarborPayGateway extends \WC_Payment_Gateway {

	public const ID          = 'harbor_pay';
	public const META_INTENT = '_harbor_pay_intent_id';

	private bool $testmode;
	private string $api_base;

	public function __construct() {
		$this->id                 = self::ID;
		$this->method_title       = __( 'Harbor Pay', 'harbor-store-core' );
		$this->method_description = __( 'Card payments via the Harbor Pay processor with 3-D Secure and webhooks.', 'harbor-store-core' );
		$this->has_fields         = true;
		$this->supports           = array( 'products', 'refunds' );
		$this->icon               = HARBOR_CORE_URL . 'assets/css/cards.svg';

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = (string) $this->get_option( 'title' );
		$this->description = (string) $this->get_option( 'description' );
		$this->enabled     = (string) $this->get_option( 'enabled' );
		$this->testmode    = 'yes' === $this->get_option( 'testmode' );
		$this->api_base    = (string) $this->get_option( 'api_base' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'         => array(
				'title'   => __( 'Enable', 'harbor-store-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable Harbor Pay', 'harbor-store-core' ),
				'default' => 'no',
			),
			'title'           => array(
				'title'   => __( 'Title', 'harbor-store-core' ),
				'type'    => 'text',
				'default' => __( 'Credit or debit card', 'harbor-store-core' ),
			),
			'description'     => array(
				'title'   => __( 'Description', 'harbor-store-core' ),
				'type'    => 'textarea',
				'default' => __( 'Pay securely by card. Your details are encrypted and never stored on our servers.', 'harbor-store-core' ),
			),
			'testmode'        => array(
				'title'   => __( 'Test mode', 'harbor-store-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'Use sandbox keys', 'harbor-store-core' ),
				'default' => 'yes',
			),
			'api_base'        => array(
				'title'       => __( 'API base URL', 'harbor-store-core' ),
				'type'        => 'text',
				'default'     => '',
				'description' => __( 'Your processor\'s API endpoint. Leave empty in test mode to use the built-in sandbox, which needs no network access and moves no money.', 'harbor-store-core' ),
			),
			'test_secret_key' => array(
				'title' => __( 'Test secret key', 'harbor-store-core' ),
				'type'  => 'password',
			),
			'live_secret_key' => array(
				'title' => __( 'Live secret key', 'harbor-store-core' ),
				'type'  => 'password',
			),
			'publishable_key' => array(
				'title' => __( 'Publishable key', 'harbor-store-core' ),
				'type'  => 'text',
			),
		);
	}

	/** Test mode with no API base URL charges against the built-in sandbox (never in live mode). */
	public function uses_local_sandbox(): bool {
		return $this->testmode && '' === trim( $this->api_base );
	}

	private function client(): PaymentProcessor {
		if ( $this->uses_local_sandbox() ) {
			return new SandboxProcessor();
		}
		$key = (string) $this->get_option( $this->testmode ? 'test_secret_key' : 'live_secret_key' );
		return new PaymentApiClient( $this->api_base, $key );
	}

	public function is_available(): bool {
		if ( ! parent::is_available() ) {
			return false;
		}
		// Never offer live card payments over plain HTTP.
		return $this->testmode || is_ssl();
	}

	public function enqueue_scripts(): void {
		if ( ! is_checkout() || 'yes' !== $this->enabled ) {
			return;
		}
		wp_enqueue_script(
			'harbor-pay',
			HARBOR_CORE_URL . 'assets/js/harbor-pay.js',
			array( 'jquery', 'wc-checkout' ),
			HARBOR_CORE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'harbor-pay',
			'HarborPay',
			array(
				'publishableKey' => (string) $this->get_option( 'publishable_key' ),
				'testmode'       => $this->testmode,
				'i18n'           => array(
					'cardRequired' => __( 'Please enter your card details.', 'harbor-store-core' ),
				),
			)
		);
	}

	public function payment_fields(): void {
		if ( $this->description ) {
			echo wp_kses_post( wpautop( $this->description ) );
		}
		if ( $this->testmode ) {
			echo '<p class="harbor-pay-test">' . esc_html__( 'TEST MODE — use card 4242 4242 4242 4242 to pay, or 4000 0000 0000 0002 to see a decline. No real charge is made.', 'harbor-store-core' ) . '</p>';
		}
		// The processor's hosted field iframe mounts here; it returns a single-use token into the hidden input.
		echo '<div id="harbor-pay-card" class="harbor-pay-card" aria-label="' . esc_attr__( 'Card details', 'harbor-store-core' ) . '"></div>';
		echo '<input type="hidden" name="harbor_pay_token" id="harbor_pay_token" value="">';
	}

	public function validate_fields(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce.
		$token = isset( $_POST['harbor_pay_token'] ) ? sanitize_text_field( wp_unslash( $_POST['harbor_pay_token'] ) ) : '';
		if ( ! preg_match( '/^tok_[A-Za-z0-9_]{8,}$/', $token ) ) {
			wc_add_notice( __( 'Please enter your card details.', 'harbor-store-core' ), 'error' );
			return false;
		}
		return true;
	}

	/**
	 * @param int $order_id
	 * @return array{result:string,redirect?:string}
	 */
	public function process_payment( $order_id ): array {
		$order = wc_get_order( $order_id );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$token = sanitize_text_field( wp_unslash( $_POST['harbor_pay_token'] ?? '' ) );

		// Idempotency key is stable per order+token: a double-click or network retry can't double charge.
		$idempotency = 'wc_' . $order->get_id() . '_' . substr( hash( 'sha256', $token . $order->get_order_key() ), 0, 24 );

		try {
			$intent = $this->client()->create_payment_intent(
				array(
					'amount'        => Money::to_minor_units( (float) $order->get_total(), $order->get_currency() ),
					'currency'      => strtolower( $order->get_currency() ),
					'source'        => $token,
					'confirm'       => true,
					'description'   => sprintf( '%s order #%s', get_bloginfo( 'name' ), $order->get_order_number() ),
					'receipt_email' => $order->get_billing_email(),
					'return_url'    => $this->get_return_url( $order ),
					'metadata'      => array(
						'order_id'  => $order->get_id(),
						'order_key' => $order->get_order_key(),
						'site'      => home_url(),
					),
				),
				$idempotency
			);
		} catch ( PaymentException $e ) {
			$order->add_order_note( sprintf( 'Harbor Pay error (%s): %s', $e->error_code, $e->getMessage() ) );
			wc_add_notice( $e->customer_message(), 'error' );
			do_action( 'harbor_payment_failed', $order, $e );
			return array( 'result' => 'failure' );
		}

		$order->update_meta_data( self::META_INTENT, (string) $intent['id'] );
		$order->save();

		switch ( $intent['status'] ?? '' ) {
			case 'succeeded':
				$order->payment_complete( (string) $intent['id'] );
				$order->add_order_note( sprintf( 'Harbor Pay charge succeeded (%s).', $intent['id'] ) );
				WC()->cart->empty_cart();
				return array(
					'result'   => 'success',
					'redirect' => $this->get_return_url( $order ),
				);

			case 'requires_action':
				// 3-D Secure / SCA: send the customer to the issuer; the webhook completes the order.
				$order->update_status( 'pending', __( 'Awaiting 3-D Secure authentication.', 'harbor-store-core' ) );
				return array(
					'result'   => 'success',
					'redirect' => esc_url_raw( (string) ( $intent['next_action']['redirect_url'] ?? $this->get_return_url( $order ) ) ),
				);

			case 'processing':
				$order->update_status( 'on-hold', __( 'Payment processing — awaiting webhook confirmation.', 'harbor-store-core' ) );
				WC()->cart->empty_cart();
				return array(
					'result'   => 'success',
					'redirect' => $this->get_return_url( $order ),
				);

			default:
				wc_add_notice( __( 'Your payment could not be completed. You have not been charged.', 'harbor-store-core' ), 'error' );
				return array( 'result' => 'failure' );
		}
	}

	/**
	 * @param int        $order_id
	 * @param float|null $amount
	 * @param string     $reason
	 * @return bool|\WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		$order  = wc_get_order( $order_id );
		$intent = $order ? (string) $order->get_meta( self::META_INTENT ) : '';
		if ( ! $order || '' === $intent ) {
			return new \WP_Error( 'harbor_refund', __( 'No Harbor Pay transaction found for this order.', 'harbor-store-core' ) );
		}
		$amount = null === $amount ? (float) $order->get_remaining_refund_amount() : (float) $amount;

		try {
			$refund = $this->client()->refund(
				$intent,
				Money::to_minor_units( $amount, $order->get_currency() ),
				( $reason ? $reason : 'requested_by_customer' ),
				'refund_' . $order->get_id() . '_' . count( $order->get_refunds() ) . '_' . md5( (string) $amount )
			);
		} catch ( PaymentException $e ) {
			return new \WP_Error( 'harbor_refund', $e->getMessage() );
		}

		$order->add_order_note( sprintf( 'Refunded %s via Harbor Pay (%s).', wc_price( $amount, array( 'currency' => $order->get_currency() ) ), $refund['id'] ?? '' ) );
		return true;
	}
}
