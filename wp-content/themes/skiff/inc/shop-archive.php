<?php
/**
 * Shop / product archive data layer (shop page, product categories & tags, product search).
 *
 * Everything is URL-driven on WooCommerce's single main query:
 *   min_price / max_price  WooCommerce price filter
 *   orderby                popularity|date|price|price-desc|rating (+ store default)
 *   on_sale=1              on-sale products (inc/shop-filters.php)
 *   in_stock=1             in-stock products (inc/shop-filters.php)
 *   filter_<attr>=a,b      attribute values, OR'd per attribute (inc/shop-attribute-filters.php)
 *   s + post_type=product  product search
 * On the plain shop page, ?on_sale=1, ?orderby=date and ?orderby=popularity act as the
 * Flash Deals, New Arrivals and Best Sellers collections (titles via woocommerce_page_title).
 *
 * Also removes Storefront/WooCommerce's own archive chrome (breadcrumb, header, sorting,
 * result count, pagination, sidebar wrapper) because woocommerce/archive-product.php and
 * template-parts/shop/* render the design's versions instead.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Products per archive page.
 */
const SKIFF_SHOP_PER_PAGE = 12;

/**
 * Whether this request is a product listing: shop, product category/tag, or product search.
 *
 * @return bool
 */
function skiff_is_shop_archive() {
	if ( ! function_exists( 'is_shop' ) ) {
		return false;
	}
	return is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) );
}

/**
 * 12 products per page.
 *
 * @return int
 */
function skiff_shop_per_page() {
	return (int) apply_filters( 'skiff_shop_per_page', SKIFF_SHOP_PER_PAGE );
}
add_filter( 'loop_shop_per_page', 'skiff_shop_per_page', 30 );

/**
 * Body class: lets the listing break out of Storefront's .col-full like the homepage.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_shop_body_class( $classes ) {
	if ( skiff_is_shop_archive() ) {
		$classes[] = 'sk-shop-page';
		$classes   = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_shop_body_class' );

/**
 * Unhook the default archive output that template-parts/shop/* replaces.
 */
function skiff_shop_unhook_defaults() {
	if ( ! skiff_is_shop_archive() ) {
		return;
	}
	// Storefront layout wrapper (#primary/.site-main) and its breadcrumb.
	remove_action( 'woocommerce_before_main_content', 'storefront_before_content', 10 );
	remove_action( 'woocommerce_after_main_content', 'storefront_after_content', 10 );
	remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	// WooCommerce archive header (title + description).
	remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', 10 );
	// Sorting, result count and pagination (Storefront's placement, before and after the loop).
	foreach ( array( 'woocommerce_before_shop_loop', 'woocommerce_after_shop_loop' ) as $hook ) {
		remove_action( $hook, 'storefront_sorting_wrapper', 9 );
		remove_action( $hook, 'woocommerce_catalog_ordering', 10 );
		remove_action( $hook, 'woocommerce_result_count', 20 );
		remove_action( $hook, 'storefront_woocommerce_pagination', 30 );
		remove_action( $hook, 'woocommerce_pagination', 30 );
		remove_action( $hook, 'storefront_sorting_wrapper_close', 31 );
	}
	// Our own empty states.
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
}
add_action( 'wp', 'skiff_shop_unhook_defaults', 20 );

/* ─────────────────────────── Request params ─────────────────────────── */

/**
 * Sort options: orderby value => label. The store's default sort (Settings) is added first
 * as "Featured" when it isn't one of the design's options.
 *
 * @return array<string,string>
 */
function skiff_shop_sort_options() {
	$options = array(
		'popularity' => __( 'Popularity', 'skiff' ),
		'date'       => __( 'Newest', 'skiff' ),
		'price'      => __( 'Price: low to high', 'skiff' ),
		'price-desc' => __( 'Price: high to low', 'skiff' ),
		'rating'     => __( 'Top rated', 'skiff' ),
	);
	if ( ! wc_review_ratings_enabled() ) {
		unset( $options['rating'] );
	}
	$default = skiff_shop_default_orderby();
	if ( ! isset( $options[ $default ] ) ) {
		$options = array( $default => __( 'Featured', 'skiff' ) ) + $options;
	}
	return (array) apply_filters( 'skiff_shop_sort_options', $options );
}

/**
 * The store's default catalog sort.
 *
 * @return string
 */
function skiff_shop_default_orderby() {
	return (string) apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) );
}

/**
 * Sanitized listing params from the URL. Missing/invalid values are null.
 *
 * @return array{min_price:?int,max_price:?int,orderby:?string,on_sale:bool,in_stock:bool,s:string}
 */
function skiff_shop_params() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only listing filters.
	$num = static function ( $key ) {
		if ( ! isset( $_GET[ $key ] ) || '' === $_GET[ $key ] ) {
			return null;
		}
		$value = wc_clean( wp_unslash( $_GET[ $key ] ) );
		return is_numeric( $value ) ? max( 0, (int) floor( (float) $value ) ) : null;
	};
	$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
	$params  = array(
		'min_price' => $num( 'min_price' ),
		'max_price' => $num( 'max_price' ),
		'orderby'   => isset( skiff_shop_sort_options()[ $orderby ] ) ? $orderby : null,
		'on_sale'   => skiff_is_on_sale_filter(),
		'in_stock'  => skiff_is_in_stock_filter(),
		's'         => is_search() ? get_search_query( false ) : '',
	);
	// phpcs:enable
	// The slider's end stops mean "no limit" (a no-JS form submit sends both).
	if ( 0 === $params['min_price'] ) {
		$params['min_price'] = null;
	}
	if ( null !== $params['max_price'] && $params['max_price'] >= skiff_shop_max_price() ) {
		$params['max_price'] = null;
	}
	return $params;
}

/**
 * URL of the current listing without any params (category/tag link, shop, or search).
 *
 * @return string
 */
function skiff_shop_base_url() {
	if ( is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );
		if ( ! is_wp_error( $link ) ) {
			return $link;
		}
	}
	if ( is_search() ) {
		return add_query_arg(
			array(
				's'         => rawurlencode( get_search_query( false ) ),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
	}
	return wc_get_page_permalink( 'shop' );
}

/**
 * Build a listing URL: $base (defaults to the current listing) + the current params,
 * with $set merged in and $unset removed. Always page 1.
 *
 * @param array<string,mixed> $set   Params to set (null removes).
 * @param string[]            $unset Param keys to drop.
 * @param string              $base  Base URL.
 * @return string
 */
function skiff_listing_url( array $set = array(), array $unset = array(), $base = '' ) {
	$params = skiff_shop_params();
	$query  = array(
		'min_price' => $params['min_price'],
		'max_price' => $params['max_price'],
		'orderby'   => $params['orderby'],
		'on_sale'   => $params['on_sale'] ? '1' : null,
		'in_stock'  => $params['in_stock'] ? '1' : null,
	);
	// Attribute filters (inc/shop-attribute-filters.php): filter_brand=hp,dell.
	foreach ( skiff_shop_chosen_attrs() as $taxonomy => $slugs ) {
		$query[ skiff_attr_filter_param( $taxonomy ) ] = implode( ',', $slugs );
	}
	foreach ( $set as $key => $value ) {
		$query[ $key ] = $value;
	}
	foreach ( $unset as $key ) {
		$query[ $key ] = null;
	}
	$query = array_filter(
		$query,
		static function ( $v ) {
			return null !== $v && '' !== $v;
		}
	);
	return add_query_arg( $query, $base ? $base : skiff_shop_base_url() );
}

/* ─────────────────────────── Mode: title, intro, breadcrumb ─────────────────────────── */

/**
 * Listing mode with its title, intro and breadcrumb trail.
 *
 * @return array{mode:string,title:string,intro:string,crumbs:array<int,array{label:string,url:string}>}
 */
function skiff_shop_get_mode() {
	static $mode = null;
	if ( null !== $mode ) {
		return $mode;
	}

	$crumbs = array();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
	$explicit_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';

	if ( is_search() ) {
		$total = (int) $GLOBALS['wp_query']->found_posts;
		$mode  = array(
			'mode'  => 'search',
			/* translators: %s: search term. */
			'title' => sprintf( __( 'Results for “%s”', 'skiff' ), get_search_query( false ) ),
			/* translators: %s: number of products. */
			'intro' => sprintf( _n( '%s find matching your search.', '%s finds matching your search.', $total, 'skiff' ), number_format_i18n( $total ) ),
			'crumb' => __( 'Search', 'skiff' ),
		);
	} elseif ( is_product_taxonomy() ) {
		$term = get_queried_object();
		foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, $term->taxonomy );
			$link     = $ancestor ? get_term_link( $ancestor ) : '';
			if ( $ancestor && ! is_wp_error( $link ) ) {
				$crumbs[] = array(
					'label' => $ancestor->name,
					'url'   => $link,
				);
			}
		}
		$mode = array(
			'mode'  => is_product_category() ? 'category' : 'tag',
			'title' => $term->name,
			'intro' => wp_strip_all_tags( term_description( $term ) ),
			'crumb' => $term->name,
		);
	} elseif ( skiff_is_on_sale_filter() ) {
		$mode = array(
			'mode'  => 'deals',
			'title' => __( 'Flash Deals', 'skiff' ),
			'intro' => __( 'Limited-time prices — while stock lasts.', 'skiff' ),
			'crumb' => __( 'Flash Deals', 'skiff' ),
		);
	} elseif ( 'date' === $explicit_orderby ) {
		$mode = array(
			'mode'  => 'new',
			'title' => __( 'New Arrivals', 'skiff' ),
			'intro' => __( 'Fresh finds, just landed in the shop.', 'skiff' ),
			'crumb' => __( 'New Arrivals', 'skiff' ),
		);
	} elseif ( 'popularity' === $explicit_orderby ) {
		$mode = array(
			'mode'  => 'best',
			'title' => __( 'Best Sellers', 'skiff' ),
			'intro' => __( 'The pieces our customers keep coming back for.', 'skiff' ),
			'crumb' => __( 'Best Sellers', 'skiff' ),
		);
	} else {
		$mode = array(
			'mode'  => 'all',
			'title' => __( 'All Products', 'skiff' ),
			'intro' => __( 'Every product in the Skiff Computers shop.', 'skiff' ),
			'crumb' => __( 'All Products', 'skiff' ),
		);
	}

	$crumbs[]       = array(
		'label' => $mode['crumb'],
		'url'   => '',
	);
	$mode['crumbs'] = $crumbs;
	unset( $mode['crumb'] );

	$mode = (array) apply_filters( 'skiff_shop_mode', $mode );
	return $mode;
}

/**
 * Browser tab title follows the listing title.
 *
 * @param array<string,string> $parts Title parts.
 * @return array<string,string>
 */
function skiff_shop_document_title( $parts ) {
	if ( skiff_is_shop_archive() ) {
		$parts['title'] = skiff_shop_get_mode()['title'];
	}
	return $parts;
}
add_filter( 'document_title_parts', 'skiff_shop_document_title' );

/* ─────────────────────────── Filters sidebar ─────────────────────────── */

/**
 * Highest product price, rounded up to the next 100 (slider max). Cached until products change.
 *
 * @return int
 */
function skiff_shop_max_price() {
	$key = 'skiff_shop_max_price_' . skiff_home_cache_generation();
	$max = get_transient( $key );
	if ( false === $max ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached aggregate over WooCommerce's price lookup table.
		$raw = (float) $wpdb->get_var(
			"SELECT MAX( lookup.max_price ) FROM {$wpdb->wc_product_meta_lookup} lookup
			INNER JOIN {$wpdb->posts} p ON p.ID = lookup.product_id
			WHERE p.post_type = 'product' AND p.post_status = 'publish'"
		);
		$max = max( 100, (int) ( ceil( $raw / 100 ) * 100 ) );
		set_transient( $key, $max, DAY_IN_SECONDS );
	}
	return (int) apply_filters( 'skiff_shop_max_price', (int) $max );
}

/**
 * Category options for the filter: top-level product categories with counts.
 * The current category links back to the unfiltered shop (unchecks it); price and sort are kept.
 *
 * @return array<int,array{name:string,count:int,url:string,on:bool}>
 */
function skiff_shop_category_options() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$options = array();
	foreach ( $terms as $term ) {
		$on   = skiff_is_current_category( $term );
		$link = $on ? wc_get_page_permalink( 'shop' ) : get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		$options[] = array(
			'name'  => $term->name,
			'count' => (int) $term->count,
			'url'   => skiff_listing_url( array(), array(), $link ), // Search terms stay behind; price/sort/on-sale carry over.
			'on'    => $on,
		);
	}
	return $options;
}

/**
 * Subcategory chips under the title of a product category page: the current category's direct
 * children that have products (themselves or further down), in menu order. Empty elsewhere and
 * on categories without children.
 *
 * @return array<int,array{name:string,url:string}>
 */
function skiff_shop_subcategories() {
	if ( ! is_product_category() ) {
		return array();
	}
	$current = get_queried_object();
	if ( ! $current instanceof WP_Term ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => (int) $current->term_id,
			'hide_empty' => true, // Keeps children whose products sit in a sub-subcategory.
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$items = array();
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$items[] = array(
				'name' => $term->name,
				'url'  => $link,
			);
		}
	}
	return (array) apply_filters( 'skiff_shop_subcategories', $items, $current );
}

/**
 * Price presets from the design: label, min, max (null = open-ended).
 *
 * @return array<int,array{label:string,url:string,on:bool}>
 */
function skiff_shop_price_presets() {
	$params  = skiff_shop_params();
	$ranges  = array(
		array(
			/* translators: %s: price. */
			sprintf( __( 'Under %s', 'skiff' ), skiff_price_label( 1000 ) ),
			null,
			1000,
		),
		array( skiff_price_label( 1000 ) . '–' . skiff_price_label( 5000 ), 1000, 5000 ),
		array( skiff_price_label( 5000 ) . '+', 5000, null ),
	);
	$presets = array();
	foreach ( (array) apply_filters( 'skiff_shop_price_presets', $ranges ) as $r ) {
		$presets[] = array(
			'label' => $r[0],
			'url'   => skiff_listing_url(
				array(
					'min_price' => $r[1],
					'max_price' => $r[2],
				)
			),
			'on'    => $params['min_price'] === $r[1] && $params['max_price'] === $r[2],
		);
	}
	return $presets;
}

/**
 * Whole-number price label in the store's currency format (e.g. ৳300).
 *
 * @param float $amount Amount.
 * @return string Plain text.
 */
function skiff_price_label( $amount ) {
	return html_entity_decode( wp_strip_all_tags( wc_price( $amount, array( 'decimals' => 0 ) ) ), ENT_QUOTES, 'UTF-8' );
}

/* ─────────────────────────── Shop bar ─────────────────────────── */

/**
 * Active filter chips: label + URL that removes just that filter.
 *
 * @return array<int,array{label:string,url:string}>
 */
function skiff_shop_active_chips() {
	$params = skiff_shop_params();
	$chips  = array();

	if ( null !== $params['min_price'] || null !== $params['max_price'] ) {
		$min     = null !== $params['min_price'] ? $params['min_price'] : 0;
		$max     = null !== $params['max_price'] ? $params['max_price'] : skiff_shop_max_price();
		$chips[] = array(
			'label' => skiff_price_label( $min ) . ' – ' . skiff_price_label( $max ),
			'url'   => skiff_listing_url( array(), array( 'min_price', 'max_price' ) ),
		);
	}
	if ( $params['on_sale'] ) {
		$chips[] = array(
			'label' => __( 'On sale', 'skiff' ),
			'url'   => skiff_listing_url( array(), array( 'on_sale' ) ),
		);
	}
	if ( $params['in_stock'] ) {
		$chips[] = array(
			'label' => __( 'In stock', 'skiff' ),
			'url'   => skiff_listing_url( array(), array( 'in_stock' ) ),
		);
	}
	// One chip per chosen attribute value ("HP"); × removes just that value.
	foreach ( skiff_shop_chosen_attrs() as $taxonomy => $slugs ) {
		foreach ( $slugs as $slug ) {
			$term    = get_term_by( 'slug', $slug, $taxonomy );
			$chips[] = array(
				'label' => $term ? $term->name : $slug,
				'url'   => skiff_attr_filter_url( $taxonomy, array_values( array_diff( $slugs, array( $slug ) ) ) ),
			);
		}
	}
	return (array) apply_filters( 'skiff_shop_active_chips', $chips );
}

/**
 * URL with every filter removed (sort and search are kept).
 *
 * @return string
 */
function skiff_shop_clear_url() {
	$unset = array( 'min_price', 'max_price', 'on_sale', 'in_stock' );
	foreach ( array_keys( skiff_shop_chosen_attrs() ) as $taxonomy ) {
		$unset[] = skiff_attr_filter_param( $taxonomy );
	}
	return skiff_listing_url( array(), $unset );
}

/**
 * Current sort key (URL value or store default).
 *
 * @return string
 */
function skiff_shop_current_orderby() {
	$params = skiff_shop_params();
	return $params['orderby'] ? $params['orderby'] : skiff_shop_default_orderby();
}

/**
 * Sort menu items: label, URL, current. The store default links without ?orderby.
 *
 * @return array<int,array{label:string,url:string,on:bool}>
 */
function skiff_shop_sort_items() {
	$current = skiff_shop_current_orderby();
	$default = skiff_shop_default_orderby();
	$items   = array();
	foreach ( skiff_shop_sort_options() as $key => $label ) {
		$items[] = array(
			'label' => $label,
			'url'   => $key === $default ? skiff_listing_url( array(), array( 'orderby' ) ) : skiff_listing_url( array( 'orderby' => $key ) ),
			'on'    => $key === $current,
		);
	}
	return $items;
}

/* ─────────────────────────── Paging & results ─────────────────────────── */

/**
 * Paging numbers for the current listing (from WooCommerce's loop props / main query).
 *
 * @return array{total:int,per_page:int,current:int,pages:int,first:int,last:int}
 */
function skiff_shop_paging() {
	global $wp_query;
	$total    = (int) $wp_query->found_posts;
	$per_page = max( 1, (int) $wp_query->get( 'posts_per_page' ) );
	$current  = max( 1, (int) get_query_var( 'paged' ) );
	$shown    = count( $wp_query->posts );
	$first    = $shown ? ( $current - 1 ) * $per_page + 1 : 0;
	return array(
		'total'    => $total,
		'per_page' => $per_page,
		'current'  => $current,
		'pages'    => (int) $wp_query->max_num_pages,
		'first'    => $first,
		'last'     => $shown ? $first + $shown - 1 : 0,
	);
}

/**
 * "Showing 12 of 34" / "Showing 13–24 of 34".
 *
 * @param int $first First item number shown.
 * @param int $last  Last item number shown.
 * @param int $total Total results.
 * @return string
 */
function skiff_shop_showing_text( $first, $last, $total ) {
	if ( $first <= 1 ) {
		/* translators: 1: number shown, 2: total results. */
		return sprintf( __( 'Showing %1$s of %2$s', 'skiff' ), number_format_i18n( $last ), number_format_i18n( $total ) );
	}
	/* translators: 1: first item number, 2: last item number, 3: total results. */
	return sprintf( __( 'Showing %1$s–%2$s of %3$s', 'skiff' ), number_format_i18n( $first ), number_format_i18n( $last ), number_format_i18n( $total ) );
}

/**
 * Whether any filter (not sort/search) is active.
 *
 * @return bool
 */
function skiff_shop_has_filters() {
	$params = skiff_shop_params();
	return null !== $params['min_price'] || null !== $params['max_price'] || $params['on_sale'] || $params['in_stock'] || (bool) skiff_shop_chosen_attrs();
}

/**
 * Which empty state applies: '' (results), 'filtered' (filters exclude everything),
 * or 'none' (search/category/shop has no products at all).
 *
 * @return string
 */
function skiff_shop_empty_state() {
	if ( have_posts() ) {
		return '';
	}
	return skiff_shop_has_filters() ? 'filtered' : 'none';
}

/**
 * "Popular right now" for the no-results state: top 4 by total_sales.
 *
 * @return WC_Product[]
 */
function skiff_shop_popular_products() {
	return array_slice( skiff_home_get_best_sellers(), 0, 4 );
}

/**
 * Suggestion chips for the no-results state (design copy).
 *
 * @return array<int,array{label:string,url:string}>
 */
function skiff_shop_suggestions() {
	$items = array();
	foreach ( array( 'mouse' => __( 'Mouse', 'skiff' ), 'keyboard' => __( 'Keyboard', 'skiff' ), 'headphone' => __( 'Headphone', 'skiff' ), 'monitor' => __( 'Monitor', 'skiff' ) ) as $slug => $label ) {
		$items[] = array(
			'label' => $label,
			'url'   => skiff_category_url( $slug ),
		);
	}
	return (array) apply_filters( 'skiff_shop_suggestions', $items );
}
