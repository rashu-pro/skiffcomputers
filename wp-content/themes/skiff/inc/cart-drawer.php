<?php
/**
 * Mini cart drawer: cart count/total, mini-cart contents, WooCommerce cart fragments
 * and the AJAX "remove item" endpoint.
 *
 * Markup: template-parts/header/mini-cart.php and mini-cart-inner.php.
 * Behaviour: assets/js/cart-drawer.js.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Number of items in the cart.
 *
 * @return int
 */
function skiff_get_cart_count() {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/**
 * Cart count badge. $variant is part of the fragment selector, so each placement
 * (mobile header, desktop header, tab bar) is refreshed independently.
 *
 * @param string $variant m|d|tab.
 * @return string
 */
function skiff_get_cart_count_badge( $variant ) {
	$count   = skiff_get_cart_count();
	$classes = 'sk-badge sk-cart-count sk-cart-count--' . $variant;
	if ( 'tab' === $variant ) {
		$classes .= ' sk-badge--tab';
	}

	return sprintf(
		'<span class="%1$s" data-cart-count%2$s>%3$s</span>',
		esc_attr( $classes ),
		$count ? '' : ' hidden',
		esc_html( number_format_i18n( $count ) )
	);
}

/**
 * Cart subtotal text for the desktop header cart button.
 *
 * @return string
 */
function skiff_get_cart_total_html() {
	$total = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_subtotal() : '';
	return '<span class="sk-cart-total" data-cart-total>' . wp_kses_post( $total ? $total : '' ) . '</span>';
}

/**
 * Inner HTML of the mini cart panel (title, items, footer).
 *
 * @return string
 */
function skiff_get_mini_cart_inner_html() {
	ob_start();
	get_template_part( 'template-parts/header/mini-cart-inner' );
	return (string) ob_get_clean();
}

/**
 * Cart fragments: refreshed by WooCommerce after an AJAX add-to-cart.
 *
 * @param array<string,string> $fragments Selector => HTML.
 * @return array<string,string>
 */
function skiff_cart_fragments( $fragments ) {
	$fragments['span.sk-cart-count--m']   = skiff_get_cart_count_badge( 'm' );
	$fragments['span.sk-cart-count--d']   = skiff_get_cart_count_badge( 'd' );
	$fragments['span.sk-cart-count--tab'] = skiff_get_cart_count_badge( 'tab' );
	$fragments['span.sk-cart-count--float'] = skiff_get_cart_count_badge( 'float' );
	$fragments['span.sk-cart-total']      = skiff_get_cart_total_html();
	$fragments['div.sk-minicart__inner']  = '<div class="sk-minicart__inner">' . skiff_get_mini_cart_inner_html() . '</div>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'skiff_cart_fragments' );

/**
 * AJAX: remove a line from the cart and return refreshed fragments.
 * Registered as a wc-ajax endpoint (?wc-ajax=skiff_remove_item), which loads the cart/session for us.
 */
function skiff_ajax_remove_cart_item() {
	check_ajax_referer( 'skiff-cart', 'nonce' );

	$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';

	if ( '' === $key || ! WC()->cart || ! WC()->cart->remove_cart_item( $key ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not remove that item.', 'skiff' ) ), 400 );
	}

	wp_send_json_success(
		array(
			'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array() ),
			'cart_hash' => WC()->cart->get_cart_hash(),
		)
	);
}
add_action( 'wc_ajax_skiff_remove_item', 'skiff_ajax_remove_cart_item' );

/**
 * Data for assets/js/cart-drawer.js (window.skiffCart).
 *
 * @return array<string,mixed>
 */
function skiff_get_cart_script_data() {
	return array(
		'ajaxUrl'    => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'skiff_remove_item' ) : admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'skiff-cart' ),
		'isCartPage' => function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ),
		'i18n'       => array(
			'removeError' => __( 'Could not remove that item. Please try again.', 'skiff' ),
		),
	);
}
