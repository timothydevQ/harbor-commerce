<?php
/**
 * Mobile sticky add-to-cart bar. Shown by JS when the main form leaves the viewport.
 * For variable products it scrolls back to the variation picker instead of guessing.
 *
 * @package HarborElementor
 * @var array{product:WC_Product} $args
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
?>
<div class="harbor-sticky-atc" data-harbor-sticky-atc hidden>
	<div class="harbor-sticky-atc__info">
		<span class="harbor-sticky-atc__name"><?php echo esc_html( $product->get_name() ); ?></span>
		<span class="harbor-sticky-atc__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
	</div>
	<?php if ( $product->is_type( 'simple' ) ) : ?>
		<button type="button" class="button alt" data-harbor-sticky-submit>
			<?php esc_html_e( 'Add to cart', 'harbor-elementor' ); ?>
		</button>
	<?php else : ?>
		<button type="button" class="button alt" data-harbor-sticky-scroll>
			<?php esc_html_e( 'Choose options', 'harbor-elementor' ); ?>
		</button>
	<?php endif; ?>
</div>
