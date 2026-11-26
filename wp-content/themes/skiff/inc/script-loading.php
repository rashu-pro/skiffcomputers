<?php
/**
 * Script loading: take jQuery, jQuery Migrate and the theme's own scripts off the critical path
 * with `defer`.
 *
 * WordPress only honours `defer` when every enqueued dependent can be delayed too; if any
 * dependent is blocking (a plugin script, or one with inline "after" code) it quietly falls back
 * to a normal blocking tag. So this is safe for registered dependents on every page and only
 * pays off where the whole chain allows it. Deferring the theme scripts is also what lets
 * WooCommerce's own deferred cart-fragments / js-cookie actually load deferred.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mark jQuery and every `skiff-*` script as deferred. Runs late so modules that register
 * scripts on wp_enqueue_scripts are covered, and again before footer scripts print for any
 * enqueued during the page body.
 */
function skiff_defer_scripts() {
	if ( is_admin() ) {
		return;
	}
	$scripts = wp_scripts();
	foreach ( array_keys( $scripts->registered ) as $handle ) {
		if ( 0 === strpos( $handle, 'skiff-' ) ) {
			$scripts->add_data( $handle, 'strategy', 'defer' );
		}
	}
	foreach ( array( 'jquery-core', 'jquery-migrate' ) as $handle ) {
		$scripts->add_data( $handle, 'strategy', 'defer' );
	}
}
add_action( 'wp_enqueue_scripts', 'skiff_defer_scripts', 999 );
add_action( 'wp_print_footer_scripts', 'skiff_defer_scripts', 1 );

/**
 * Safety net for wc_enqueue_js(): WooCommerce prints that queue as a raw inline
 * `jQuery(function($){…})` block, which would run before a deferred jQuery. Wait for
 * DOMContentLoaded, which fires after deferred scripts have executed.
 *
 * @param string $js Inline script markup.
 * @return string
 */
function skiff_wrap_wc_queued_js( $js ) {
	return str_replace(
		array( 'jQuery(function($) {', "});\n</script>" ),
		array( "document.addEventListener('DOMContentLoaded',function(){jQuery(function($) {", "});});\n</script>" ),
		$js
	);
}
add_filter( 'woocommerce_queued_js', 'skiff_wrap_wc_queued_js' );
