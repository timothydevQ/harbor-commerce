<?php
/**
 * Small template helpers: inline SVG icons and site imagery.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns an inline SVG icon (24×24 viewBox, stroke-based, inherits currentColor).
 *
 * @param string $name  Icon name.
 * @param int    $size  Rendered size in px.
 */
function harbor_icon( string $name, int $size = 22 ): string {
	$paths = array(
		'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
		'bag'     => '<path d="M5 8h14l-1 13H6L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		'menu'    => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
		'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'truck'   => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
		'return'  => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
		'shield'  => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
		'leaf'    => '<path d="M5 19c0-8 6-14 15-14 0 9-6 15-14 15"/><path d="M5 19 13 11"/>',
		'tool'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5Z"/>',
		'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'chevron' => '<path d="m9 6 6 6-6 6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="harbor-icon harbor-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $name ),
		$size,
		$paths[ $name ] // Static markup defined above.
	);
}

/**
 * Attachment ID of a site image imported by the catalog seeder (hero, story band, about).
 *
 * @param string $key Image key, e.g. 'hero-mountain-lake'.
 */
function harbor_site_image_id( string $key ): int {
	$images = (array) get_option( 'harbor_site_images', array() );
	return (int) ( $images[ $key ] ?? 0 );
}

/**
 * Prints a site image as a responsive <img>, or nothing if it has not been imported.
 *
 * @param string $key   Image key.
 * @param string $size  Registered image size.
 * @param array  $attr  Extra attributes for wp_get_attachment_image().
 */
function harbor_site_image( string $key, string $size = 'full', array $attr = array() ): void {
	$id = harbor_site_image_id( $key );
	if ( $id ) {
		echo wp_get_attachment_image( $id, $size, false, $attr );
	}
}

/**
 * URL of a page by slug, falling back to the home URL if it does not exist.
 *
 * @param string $slug Page slug.
 */
function harbor_page_url( string $slug ): string {
	$page = get_page_by_path( $slug );
	return $page ? (string) get_permalink( $page ) : home_url( '/' );
}
