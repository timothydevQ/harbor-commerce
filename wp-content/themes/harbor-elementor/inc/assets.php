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
		$manifest = is_readable( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : array();
	}
	if ( isset( $manifest[ $entry ] ) ) {
		// Filename is content-hashed, so the version query string is unnecessary.
		return array( 'url' => HARBOR_THEME_URI . '/dist/' . $manifest[ $entry ], 'version' => null );
	}
	// JS uses ES module imports and must be bundled first (`npm run build`); CSS can load unbuilt.
	if ( str_ends_with( $entry, '.js' ) ) {
		return null;
	}
	$src = HARBOR_THEME_DIR . '/src/' . $entry;
	return is_readable( $src ) ? array( 'url' => HARBOR_THEME_URI . '/src/' . $entry, 'version' => (string) filemtime( $src ) ) : null;
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		// Parent theme stylesheet (Hello Elementor is tiny, ~3 KB).
