<?php
/**
 * Elementor widget: Product Hero — a landing-page hero bound to a real WooCommerce product
 * (live price, stock, AJAX add-to-cart), so campaign pages never drift from the catalog.
 *
 * @package HarborElementor
 */

namespace Harbor\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Product_Hero extends Widget_Base {

	public function get_name(): string {
		return 'harbor-product-hero';
	}

	public function get_title(): string {
		return __( 'Product Hero', 'harbor-elementor' );
	}

	public function get_icon(): string {
		return 'eicon-product-images';
	}

	public function get_categories(): array {
		return array( 'harbor' );
	}

	public function get_script_depends(): array {
		return array( 'wc-add-to-cart' );
	}

	/** @return array<int,string> */
	private function product_options(): array {
		$ids = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 200,
				'return'  => 'ids',
				'orderby' => 'title',
				'order'   => 'ASC',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$out[ $id ] = get_the_title( $id );
		}
		return $out;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Product', 'harbor-elementor' ) ) );
		$this->add_control(
			'product_id',
			array(
				'label'   => __( 'Product', 'harbor-elementor' ),
				'type'    => Controls_Manager::SELECT2,
				'options' => $this->product_options(),
			)
		);
		$this->add_control(
			'eyebrow',
			array(
				'label'   => __( 'Eyebrow', 'harbor-elementor' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'New this season', 'harbor-elementor' ),
			)
		);
		$this->add_control(
			'headline',
			array(
				'label'       => __( 'Headline override', 'harbor-elementor' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Leave empty to use the product name.', 'harbor-elementor' ),
			)
		);
		$this->add_control(
			'bullets',
			array(
				'label'   => __( 'Key benefits (one per line)', 'harbor-elementor' ),
				'type'    => Controls_Manager::TEXTAREA,
				'default' => "Weatherproof shell\nLifetime warranty\nFits a 16\" laptop",
			)
		);
		$this->add_control(
			'image_side',
			array(
				'label'   => __( 'Image side', 'harbor-elementor' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => array(
					'left'  => array(
						'title' => __( 'Left', 'harbor-elementor' ),
						'icon'  => 'eicon-h-align-left',
					),
					'right' => array(
						'title' => __( 'Right', 'harbor-elementor' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'default' => 'right',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$s       = $this->get_settings_for_display();
		$product = ! empty( $s['product_id'] ) ? wc_get_product( (int) $s['product_id'] ) : null;
		if ( ! $product ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Choose a product.', 'harbor-elementor' ) . '</p>';
			}
			return;
		}
		$bullets = array_filter( array_map( 'trim', explode( "\n", (string) $s['bullets'] ) ) );
		?>
		<section class="harbor-hero harbor-hero--img-<?php echo esc_attr( $s['image_side'] ); ?>">
			<div class="harbor-hero__media">
				<?php
				echo wp_kses_post(
					$product->get_image(
						'woocommerce_single',
						array(
							'loading'       => 'eager',
							'fetchpriority' => 'high',
						)
					)
				);
				?>
			</div>
			<div class="harbor-hero__body">
				<?php if ( $s['eyebrow'] ) : ?>
					<p class="harbor-hero__eyebrow"><?php echo esc_html( $s['eyebrow'] ); ?></p>
				<?php endif; ?>
				<h2 class="harbor-hero__title"><?php echo esc_html( $s['headline'] ? $s['headline'] : $product->get_name() ); ?></h2>
				<?php if ( $product->get_review_count() ) : ?>
					<?php echo wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php endif; ?>
				<p class="harbor-hero__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>
				<?php if ( $bullets ) : ?>
					<ul class="harbor-hero__bullets">
						<?php foreach ( $bullets as $b ) : ?>
							<li><?php echo esc_html( $b ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) : ?>
					<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
						data-quantity="1"
						data-product_id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
						data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
						data-price="<?php echo esc_attr( (string) wc_get_price_to_display( $product ) ); ?>"
						aria-label="<?php echo esc_attr( $product->add_to_cart_description() ); ?>"
						class="button alt add_to_cart_button ajax_add_to_cart"
						rel="nofollow"><?php echo esc_html( $product->add_to_cart_text() ); ?></a>
				<?php else : ?>
					<a class="button alt" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php esc_html_e( 'Shop now', 'harbor-elementor' ); ?></a>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}
}
