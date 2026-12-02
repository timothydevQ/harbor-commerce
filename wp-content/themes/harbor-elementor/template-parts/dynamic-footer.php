<?php
/**
 * Hello Elementor renders template-parts/dynamic-footer.php (instead of footer.php) while its
 * header/footer experiment is active. Use the theme's own footer in both cases.
 *
 * @package HarborElementor
 */

defined( 'ABSPATH' ) || exit;

get_template_part( 'template-parts/footer' );
