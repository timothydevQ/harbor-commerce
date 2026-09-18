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
