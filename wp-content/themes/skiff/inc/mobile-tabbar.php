<?php
/**
 * Mobile bottom tab bar: which tab is active, and when the bar is shown.
 *
 * Markup: template-parts/header/tab-bar.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the tab bar is shown on this request. The design hides it on checkout and product pages.
 *
 * @return bool
 */
function skiff_show_tabbar() {
	$show = true;

	if ( function_exists( 'is_checkout' ) ) {
		$is_confirmation = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );
		if ( ( is_checkout() && ! $is_confirmation ) || is_product() ) {
			$show = false;
		}
	}

	return (bool) apply_filters( 'skiff_show_tabbar', $show );
}

/**
 * Key of the tab matching the current page: home|categories|cart|account|'' (none).
 *
 * @return string
 */
function skiff_get_active_tab() {
	$active = '';

	if ( is_front_page() ) {
		$active = 'home';
	} elseif ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() ) ) {
		$active = 'categories';
	} elseif ( function_exists( 'is_cart' ) && is_cart() ) {
		$active = 'cart';
	} elseif ( ( function_exists( 'is_account_page' ) && is_account_page() ) || ( function_exists( 'skiff_is_auth_page' ) && skiff_is_auth_page() ) ) {
		$active = 'account';
	}

	return (string) apply_filters( 'skiff_active_tab', $active );
}

/**
 * Body classes: has-tabbar reserves space for the fixed bar on mobile.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_tabbar_body_class( $classes ) {
	$classes[] = skiff_show_tabbar() ? 'has-tabbar' : 'no-tabbar';
	return $classes;
}
add_filter( 'body_class', 'skiff_tabbar_body_class' );
