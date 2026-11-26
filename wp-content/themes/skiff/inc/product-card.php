<?php
/**
 * Product card: price/badge helpers and the render function for
 * template-parts/product/card.php (used on the homepage; reusable on shop/category pages).
 *
 * Behaviour ("Added" state): assets/js/product-card.js.
 * Add to Cart uses WooCommerce's own AJAX handler (wc-add-to-cart) and cart fragments.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a product gets the "New" ribbon: published within the last N days (filterable).
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function skiff_product_is_new( $product ) {
	$days    = (int) apply_filters( 'skiff_new_badge_days', 30, $product );
	$created = $product->get_date_created();
	return $days > 0 && $created && $created->getTimestamp() >= time() - $days * DAY_IN_SECONDS;
}

/**
 * Card price data, in display prices (tax setting respected).
 * Variable products use their cheapest variation and are prefixed "From" when prices differ.
 *
 * @param WC_Product $product Product.
 * @return array{now:float,old:float,discount:int,save:float,from:bool}
 */
function skiff_product_card_prices( $product ) {
	if ( skiff_catalogue_mode() ) {
		return array(
			'now'      => 0.0,
			'old'      => 0.0,
			'discount' => 0,
			'save'     => 0.0,
			'from'     => false,
		);
	}
	if ( $product->is_type( 'variable' ) ) {
		$now  = (float) $product->get_variation_price( 'min', true );
		$old  = (float) $product->get_variation_regular_price( 'min', true );
		$from = $now !== (float) $product->get_variation_price( 'max', true );
	} else {
		$now  = (float) wc_get_price_to_display( $product );
		$old  = (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) );
		$from = false;
	}

	$on_sale = $product->is_on_sale() && $old > $now && $now > 0;
	return array(
		'now'      => $now,
		'old'      => $on_sale ? $old : 0.0,
		'discount' => $on_sale ? (int) round( ( 1 - $now / $old ) * 100 ) : 0,
		'save'     => $on_sale ? $old - $now : 0.0,
		'from'     => $from,
	);
}

/**
 * Card call-to-action: AJAX add-to-cart for simple purchasable in-stock products,
 * otherwise a link to the product page.
 *
 * @param WC_Product $product Product.
 * @return array{ajax:bool,url:string,label:string,icon:string}
 */
function skiff_product_card_cta( $product ) {
	if ( ! $product->is_in_stock() ) {
		return array(
			'ajax'  => false,
			'url'   => $product->get_permalink(),
			'label' => __( 'Out of stock', 'skiff' ),
			'icon'  => 'block',
		);
	}
	if ( skiff_catalogue_mode() ) {
		return array(
			'ajax'  => false,
			'url'   => skiff_product_contact_url( $product ),
			'label' => __( 'Contact Us', 'skiff' ),
			'icon'  => 'chat',
		);
	}
	if ( $product->is_type( 'simple' ) && $product->is_purchasable() ) {
		return array(
			'ajax'  => true,
			'url'   => $product->add_to_cart_url(),
			'label' => __( 'Buy Now', 'skiff' ),
			'icon'  => 'shopping_cart',
		);
	}
	return array(
		'ajax'  => false,
		'url'   => $product->get_permalink(),
		'label' => $product->is_type( 'variable' ) ? __( 'Select options', 'skiff' ) : __( 'View product', 'skiff' ),
		'icon'  => 'tune',
	);
}

/**
 * Render one product card.
 *
 * @param WC_Product $product Product.
 */
function skiff_product_card( $product ) {
	if ( $product instanceof WC_Product ) {
		get_template_part( 'template-parts/product/card', null, array( 'product' => $product ) );
	}
}

/**
 * Key features for cards and the product page: the list items of the short description (Skiff
 * writes them as a bullet list), else its non-empty lines. Tags stripped.
 *
 * @param WC_Product $product Product.
 * @param int        $limit   Max items (0 = all).
 * @return string[]
 */
function skiff_product_key_features( $product, $limit = 0 ) {
	$html  = (string) $product->get_short_description();
	$items = array();
	if ( '' !== trim( $html ) ) {
		if ( preg_match_all( '#<li[^>]*>(.*?)</li>#is', $html, $m ) ) {
			$items = $m[1];
		} else {
			$items = preg_split( '#<br\s*/?>|</p>|\r\n|\n#i', $html );
		}
	}
	$items = array_values(
		array_filter(
			array_map(
				function ( $item ) {
					return trim( html_entity_decode( wp_strip_all_tags( $item ), ENT_QUOTES, 'UTF-8' ) );
				},
				(array) $items
			),
			function ( $item ) {
				return '' !== $item && 0 !== strcasecmp( $item, 'key features' );
			}
		)
	);
	$items = (array) apply_filters( 'skiff_product_key_features', $items, $product );
	return $limit ? array_slice( $items, 0, $limit ) : $items;
}

/**
 * Card scripts: WooCommerce AJAX add-to-cart plus the "Added" behaviour.
 * Call from any template that prints cards (enqueued in storefront_child_enqueue_styles()).
 */
function skiff_enqueue_product_card_assets() {
	if ( wp_script_is( 'skiff-product-card', 'enqueued' ) ) {
		return;
	}
	$file = get_stylesheet_directory() . '/assets/js/product-card.js';

	wp_enqueue_script( 'wc-add-to-cart' );
	wp_enqueue_script(
		'skiff-product-card',
		get_stylesheet_directory_uri() . '/assets/js/product-card.js',
		array( 'skiff-header', 'jquery' ),
		filemtime( $file ),
		array( 'in_footer' => true )
	);
	wp_localize_script(
		'skiff-product-card',
		'skiffCard',
		array(
			'i18n' => array(
				'added'     => __( 'Added', 'skiff' ),
				'addToCart' => __( 'Buy Now', 'skiff' ),
			),
		)
	);
}
