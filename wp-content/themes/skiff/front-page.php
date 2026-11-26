<?php
/**
 * Static front page: always the Skiff Homepage (template-pages/template-home.php), whatever page
 * template the chosen front page has — so old Woodmart / Elementor content on that page is never
 * shown. With "Your latest posts" as the front page, the normal blog index is used.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'page' === get_option( 'show_on_front' ) ) {
	require get_stylesheet_directory() . '/template-pages/template-home.php';
} else {
	require get_template_directory() . '/index.php';
}
