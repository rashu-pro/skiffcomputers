<?php
/**
 * Live product search for the header search forms (assets/js/live-search.js).
 *
 * - wc-ajax=skiff_search (GET q, nonce): up to 6 visible products whose title or SKU matches
 *   (WooCommerce's product search), titles starting with the term first, plus up to 3 matching
 *   categories, the total match count and the full-results URL.
 * - Results are cached per term and dropped whenever products change (the homepage cache
 *   generation, inc/home.php).
 * - Prices come from WooCommerce (skiff_product_card_prices()), formatted as plain text.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimum characters before searching.
 *
 * @return int
 */
function skiff_live_search_min_chars() {
	return max( 1, (int) apply_filters( 'skiff_live_search_min_chars', 2 ) );
}

/**
 * Full search results URL (the normal product search page).
 *
 * @param string $term Search term.
 * @return string
 */
function skiff_live_search_results_url( $term ) {
	return add_query_arg(
		array(
			's'         => rawurlencode( $term ),
			'post_type' => 'product',
		),
		home_url( '/' )
	);
}

/**
 * Matching products and categories for a term.
 *
 * @param string $term Normalised search term.
 * @return array{products:array<int,array>,categories:array<int,array>,total:int,url:string}
 */
function skiff_live_search_results( $term ) {
	$limit = (int) apply_filters( 'skiff_live_search_limit', 6 );
	$key   = 'skiff_ls_' . md5( $term . '|' . $limit . '|' . skiff_home_cache_generation() . '|' . (int) skiff_catalogue_mode() );
	$data  = get_transient( $key );
	if ( false !== $data ) {
		return $data;
	}

	// Titles, content, excerpts and SKUs of published products (variations map to their parent).
	$store = WC_Data_Store::load( 'product' );
	$ids   = array_unique( array_map( 'intval', (array) $store->search_products( $term, '', false, false, 60 ) ) );

	$needle  = mb_strtolower( $term );
	$matches = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product || $product->is_type( 'variation' ) || ! $product->is_visible() || 'hidden' === $product->get_catalog_visibility() || 'catalog' === $product->get_catalog_visibility() ) {
			continue;
		}
		$name = mb_strtolower( $product->get_name() );
		$pos  = mb_strpos( $name, $needle );
		// Rank: title starts with the term, a word starts with it, title contains it, other fields.
		if ( 0 === $pos ) {
			$rank = 0;
		} elseif ( false !== $pos && preg_match( '/(^|\s)' . preg_quote( $needle, '/' ) . '/u', $name ) ) {
			$rank = 1;
		} elseif ( false !== $pos ) {
			$rank = 2;
		} else {
			$rank = 3;
		}
		$matches[] = array( $rank, $name, $product );
	}
	usort(
		$matches,
		function ( $a, $b ) {
			return $a[0] === $b[0] ? strcmp( $a[1], $b[1] ) : $a[0] - $b[0];
		}
	);

	$products = array();
	foreach ( array_slice( $matches, 0, $limit ) as $match ) {
		$product  = $match[2];
		$prices   = skiff_product_card_prices( $product );
		$image_id = $product->get_image_id();
		$terms    = get_the_terms( $product->get_id(), 'product_cat' );
		$category = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';

		$products[] = array(
			'id'       => $product->get_id(),
			'name'     => wp_strip_all_tags( $product->get_name() ),
			'url'      => $product->get_permalink(),
			'img'      => $image_id ? (string) wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' ),
			'category' => wp_strip_all_tags( $category ),
			/* translators: %s: lowest price of a variable product. */
			'price'    => $prices['now'] > 0 ? ( $prices['from'] ? sprintf( __( 'From %s', 'skiff' ), skiff_price_label( $prices['now'] ) ) : skiff_price_label( $prices['now'] ) ) : '',
			'old'      => $prices['old'] > 0 ? skiff_price_label( $prices['old'] ) : '',
			'inStock'  => $product->is_in_stock(),
		);
	}

	$categories = array();
	$terms      = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'name__like' => $term,
			'hide_empty' => true,
			'number'     => (int) apply_filters( 'skiff_live_search_category_limit', 3 ),
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $cat ) {
			if ( 'uncategorized' === $cat->slug ) {
				continue;
			}
			$link = get_term_link( $cat );
			if ( ! is_wp_error( $link ) ) {
				$categories[] = array(
					'name' => wp_strip_all_tags( $cat->name ),
					'url'  => $link,
				);
			}
		}
	}

	$data = array(
		'products'   => $products,
		'categories' => $categories,
		'total'      => count( $matches ),
		'url'        => skiff_live_search_results_url( $term ),
	);
	set_transient( $key, $data, (int) apply_filters( 'skiff_live_search_cache_ttl', 10 * MINUTE_IN_SECONDS ) );
	return $data;
}

/**
 * wc-ajax=skiff_search: JSON results for the header dropdown.
 */
function skiff_ajax_live_search() {
	check_ajax_referer( 'skiff-search', 'nonce' );

	$term = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$term = trim( preg_replace( '/\s+/u', ' ', mb_substr( $term, 0, 60 ) ) );

	if ( mb_strlen( $term ) < skiff_live_search_min_chars() ) {
		wp_send_json_success(
			array(
				'products'   => array(),
				'categories' => array(),
				'total'      => 0,
				'url'        => skiff_live_search_results_url( $term ),
			)
		);
	}
	wp_send_json_success( skiff_live_search_results( $term ) );
}
add_action( 'wc_ajax_skiff_search', 'skiff_ajax_live_search' );

/**
 * Data for assets/js/live-search.js (window.skiffSearch).
 *
 * @return array<string,mixed>
 */
function skiff_live_search_script_data() {
	return array(
		'url'         => WC_AJAX::get_endpoint( 'skiff_search' ),
		'nonce'       => wp_create_nonce( 'skiff-search' ),
		'minChars'    => skiff_live_search_min_chars(),
		'suggestions' => skiff_shop_suggestions(),
		'i18n'        => array(
			'searching'   => __( 'Searching…', 'skiff' ),
			'products'    => __( 'Products', 'skiff' ),
			'categories'  => __( 'Categories', 'skiff' ),
			/* translators: %s: search term. */
			'noResults'   => __( 'No finds for “%s”', 'skiff' ),
			'tryInstead'  => __( 'Try one of these instead', 'skiff' ),
			/* translators: 1: number of results, 2: search term. */
			'seeAll'      => __( 'See all %1$s results for “%2$s”', 'skiff' ),
			/* translators: %s: search term. */
			'seeAllOne'   => __( 'See results for “%s”', 'skiff' ),
			'outOfStock'  => __( 'Out of stock', 'skiff' ),
			/* translators: %s: number of results. */
			'announce'    => __( '%s results available. Use the up and down arrows to browse.', 'skiff' ),
			'error'       => __( 'Search is taking a break. Press Enter to see all results.', 'skiff' ),
		),
	);
}
