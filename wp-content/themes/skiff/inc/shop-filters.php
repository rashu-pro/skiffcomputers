<?php
/**
 * Extra shop/archive filters used by homepage links.
 *
 * ?on_sale=1 limits the shop and product archives to on-sale products (Flash Deals "View all",
 * header "Offers", sidebar "On sale"); ?in_stock=1 hides out-of-stock products (sidebar
 * "In stock").
 * (?min_price=, ?max_price= and ?orderby= are handled by WooCommerce itself.)
 * Also sets the archive title for every listing mode.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request asks for on-sale products only.
 *
 * @return bool
 */
function skiff_is_on_sale_filter() {
	return isset( $_GET['on_sale'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['on_sale'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
}

/**
 * Restrict the main product query to on-sale products.
 *
 * @param WC_Query|WP_Query $q Main product query (woocommerce_product_query passes WP_Query first).
 */
function skiff_on_sale_product_query( $q ) {
	if ( ! skiff_is_on_sale_filter() ) {
		return;
	}
	$ids     = wc_get_product_ids_on_sale();
	$current = (array) $q->get( 'post__in' );
	$ids     = $current ? array_intersect( $current, $ids ) : $ids;
	$q->set( 'post__in', array_merge( array( 0 ), array_map( 'intval', $ids ) ) );
}
add_action( 'woocommerce_product_query', 'skiff_on_sale_product_query' );

/**
 * Whether the current request asks for in-stock products only.
 *
 * @return bool
 */
function skiff_is_in_stock_filter() {
	return isset( $_GET['in_stock'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['in_stock'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
}

/**
 * Restrict the main product query to in-stock products (WooCommerce's own outofstock
 * visibility term, the same one "Hide out of stock items" uses).
 *
 * @param WC_Query|WP_Query $q Main product query.
 */
function skiff_in_stock_product_query( $q ) {
	if ( ! skiff_is_in_stock_filter() ) {
		return;
	}
	$terms = wc_get_product_visibility_term_ids();
	if ( empty( $terms['outofstock'] ) ) {
		return;
	}
	$tax   = (array) $q->get( 'tax_query' );
	$tax[] = array(
		'taxonomy' => 'product_visibility',
		'field'    => 'term_taxonomy_id',
		'terms'    => array( $terms['outofstock'] ),
		'operator' => 'NOT IN',
	);
	$q->set( 'tax_query', $tax );
}
add_action( 'woocommerce_product_query', 'skiff_in_stock_product_query' );

/**
 * Archive title per listing mode (Flash Deals, New Arrivals, Best Sellers, All Products,
 * "Results for …"); see skiff_shop_get_mode() in inc/shop-archive.php.
 *
 * @param string $title Page title.
 * @return string
 */
function skiff_on_sale_page_title( $title ) {
	return function_exists( 'skiff_is_shop_archive' ) && skiff_is_shop_archive() ? skiff_shop_get_mode()['title'] : $title;
}
add_filter( 'woocommerce_page_title', 'skiff_on_sale_page_title' );
