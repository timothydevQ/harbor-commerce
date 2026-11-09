<?php
/**
 * Site header: logo, primary navigation, search, account and cart.
 * Overrides Hello Elementor's template-parts/header.php.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

$harbor_has_woo = class_exists( 'WooCommerce' );
?>
<header class="harbor-header" data-harbor-header>
	<div class="harbor-container harbor-header__inner">
		<button type="button" class="harbor-header__icon harbor-header__menu-toggle" aria-controls="harbor-nav" aria-expanded="false" data-harbor-nav-toggle>
			<?php echo harbor_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'harbor-elementor' ); ?></span>
		</button>

		<a class="harbor-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<svg class="harbor-logo__mark" width="28" height="28" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
				<path fill="currentColor" d="M16 3 9 13h4l-6 8h6v5h6v-5h6l-6-8h4L16 3Z"/>
				<path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" d="M3 29c2.2 0 2.2-1.6 4.4-1.6S9.6 29 11.8 29s2.2-1.6 4.4-1.6 2.2 1.6 4.4 1.6 2.2-1.6 4.4-1.6S27.2 29 29 29"/>
			</svg>
			<span class="harbor-logo__text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		</a>

		<nav id="harbor-nav" class="harbor-nav" aria-label="<?php esc_attr_e( 'Main', 'harbor-elementor' ); ?>" data-harbor-nav>
			<div class="harbor-nav__head">
				<span class="harbor-nav__title"><?php esc_html_e( 'Menu', 'harbor-elementor' ); ?></span>
				<button type="button" class="harbor-header__icon" data-harbor-nav-close>
					<?php echo harbor_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Close menu', 'harbor-elementor' ); ?></span>
				</button>
			</div>
			<?php
			if ( has_nav_menu( 'harbor-primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'harbor-primary',
						'container'      => false,
						'menu_class'     => 'harbor-nav__list',
						'depth'          => 1,
					)
				);
			} elseif ( $harbor_has_woo ) {
				// Fallback until a menu is assigned: shop + top-level product categories.
				echo '<ul class="harbor-nav__list">';
				printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_page_permalink( 'shop' ) ), esc_html__( 'Shop All', 'harbor-elementor' ) );
				$harbor_cats = get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'parent'     => 0,
						'hide_empty' => true,
						'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
					)
				);
				foreach ( is_array( $harbor_cats ) ? $harbor_cats : array() as $harbor_cat ) {
					printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $harbor_cat ) ), esc_html( $harbor_cat->name ) );
				}
				echo '</ul>';
			}
			?>
		</nav>

		<div class="harbor-header__actions">
			<?php if ( $harbor_has_woo ) : ?>
				<button type="button" class="harbor-header__icon" aria-controls="harbor-search" aria-expanded="false" data-harbor-search-toggle>
					<?php echo harbor_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Search', 'harbor-elementor' ); ?></span>
				</button>
				<a class="harbor-header__icon harbor-header__account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
					<?php echo harbor_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Account', 'harbor-elementor' ); ?></span>
				</a>
				<?php echo harbor_cart_count_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( $harbor_has_woo ) : ?>
		<div id="harbor-search" class="harbor-search" hidden data-harbor-search>
			<div class="harbor-container">
				<form role="search" method="get" class="harbor-search__form" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-endpoint="<?php echo esc_url( rest_url( 'wc/store/v1/products' ) ); ?>">
					<label class="screen-reader-text" for="harbor-search-field"><?php esc_html_e( 'Search products', 'harbor-elementor' ); ?></label>
					<?php echo harbor_icon( 'search', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
					<input type="search" id="harbor-search-field" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search packs, tents, camp kitchen…', 'harbor-elementor' ); ?>" autocomplete="off">
					<input type="hidden" name="post_type" value="product">
					<button type="submit" class="harbor-button"><?php esc_html_e( 'Search', 'harbor-elementor' ); ?></button>
				</form>
			</div>
		</div>
	<?php endif; ?>
</header>
<div class="harbor-nav-overlay" hidden data-harbor-nav-overlay></div>
