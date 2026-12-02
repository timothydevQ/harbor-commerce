<?php
/**
 * Asset loading — built, fingerprinted files from dist/ via the esbuild manifest.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve a built asset. CSS falls back to the unbuilt source so the theme is styled
 * before `npm run build`.
 *
 * @return array{url:string,version:?string}|null
 */
function harbor_asset( string $entry ): ?array {
	static $manifest = null;
	if ( null === $manifest ) {
		$file     = HARBOR_THEME_DIR . '/dist/manifest.json';
		$manifest = is_readable( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
	}
	if ( isset( $manifest[ $entry ] ) ) {
		// Filename is content-hashed, so the version query string is unnecessary.
		return array(
			'url'     => HARBOR_THEME_URI . '/dist/' . $manifest[ $entry ],
			'version' => null,
		);
	}
	// JS uses ES module imports and must be bundled first (`npm run build`); CSS can load unbuilt.
	if ( str_ends_with( $entry, '.js' ) ) {
		return null;
	}
	$src = HARBOR_THEME_DIR . '/src/' . $entry;
	return is_readable( $src ) ? array(
		'url'     => HARBOR_THEME_URI . '/src/' . $entry,
		'version' => (string) filemtime( $src ),
	) : null;
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		// Parent theme stylesheet (Hello Elementor is tiny, ~3 KB).
		wp_enqueue_style( 'hello-elementor', get_template_directory_uri() . '/style.css', array(), wp_get_theme( 'hello-elementor' )->get( 'Version' ) );

		$css = harbor_asset( 'css/main.css' );
		if ( $css ) {
			wp_enqueue_style( 'harbor-theme', $css['url'], array( 'hello-elementor' ), $css['version'] );
		}

		$js = harbor_asset( 'js/main.js' );
		if ( $js ) {
			wp_enqueue_script(
				'harbor-theme',
				$js['url'],
				array(),
				$js['version'],
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			wp_localize_script(
				'harbor-theme',
				'HarborTheme',
				array(
					'isProduct' => function_exists( 'is_product' ) && is_product(),
				)
			);
		}
	},
	20
);

// Self-hosted, preloaded variable font — no Google Fonts round-trip, no FOIT.
add_action(
	'wp_head',
	static function (): void {
		$font = HARBOR_THEME_URI . '/assets/fonts/inter-var.woff2';
		if ( is_readable( HARBOR_THEME_DIR . '/assets/fonts/inter-var.woff2' ) ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $font ) );
		}
	},
	1
);

// Elementor: stop loading Google Fonts and Font Awesome globally — use self-hosted fonts and inline SVG icons.
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );
add_action(
	'elementor/frontend/after_register_styles',
	static function (): void {
		foreach ( array( 'font-awesome', 'elementor-icons-fa-solid', 'elementor-icons-fa-regular', 'elementor-icons-fa-brands' ) as $handle ) {
			wp_deregister_style( $handle );
		}
	},
	20
);
