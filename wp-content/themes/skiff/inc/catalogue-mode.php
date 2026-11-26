<?php
/**
 * Catalogue mode: hide prices and replace Add to Cart / Buy Now with "Contact Us".
 *
 * Off by default (Skiff sells online); switch on in Customizer → Skiff Catalogue Mode to bring prices and the
 * cart back. While on:
 * - Products aren't purchasable (no add to cart from any URL/AJAX) and their price HTML is empty.
 * - Product cards, the product page, the sticky mobile bar and live search show no price.
 * - The shop's price filter and price sorts are hidden; structured data drops the offer price.
 * - "Contact Us" opens the Contact page with the topic set to "A product question" and the
 *   message pre-filled with the product's name (CF7 default:get on those two fields).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether prices/checkout are hidden.
 *
 * @return bool
 */
function skiff_catalogue_mode() {
	return (bool) apply_filters( 'skiff_catalogue_mode', (bool) get_theme_mod( 'skiff_catalogue_mode', false ) );
}

/**
 * "Skiff Catalogue Mode" Customizer section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function skiff_catalogue_mode_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'skiff_catalogue_mode',
		array(
			'title'       => __( 'Skiff Catalogue Mode', 'skiff' ),
			'description' => __( 'Hide prices and replace Add to Cart / Buy Now with a Contact Us button.', 'skiff' ),
			'priority'    => 30,
		)
	);
	$wp_customize->add_setting(
		'skiff_catalogue_mode',
		array(
			'default'           => false,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'skiff_catalogue_mode',
		array(
			'label'   => __( 'Hide prices — show “Contact Us” instead of buying', 'skiff' ),
			'section' => 'skiff_catalogue_mode',
			'type'    => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'skiff_catalogue_mode_customize_register' );

/**
 * Contact page URL for a product enquiry (topic + message pre-filled on the form).
 *
 * @param WC_Product|null $product Product.
 * @return string
 */
function skiff_product_contact_url( $product = null ) {
	$url = skiff_find_page_url( array( 'contact-us', 'contact' ) );
	if ( '#' === $url || '' === $url ) {
		return home_url( '/contact/' );
	}
	if ( ! $product instanceof WC_Product ) {
		return $url;
	}
	return add_query_arg(
		array(
			'your-topic'   => rawurlencode( __( 'A product question', 'skiff' ) ),
			/* translators: %s: product name. */
			'your-message' => rawurlencode( sprintf( __( 'Hi! I’d like to know more about “%s”.', 'skiff' ), $product->get_name() ) ),
		),
		$url
	);
}

/**
 * Let the contact form's topic/message take their value from the URL (see above).
 *
 * @param array $tag Scanned CF7 form tag.
 * @return array
 */
function skiff_catalogue_mode_cf7_defaults( $tag ) {
	if ( isset( $tag['name'], $tag['options'] ) && in_array( $tag['name'], array( 'your-topic', 'your-message' ), true ) ) {
		$tag['options'][] = 'default:get';
	}
	return $tag;
}
add_filter( 'wpcf7_form_tag', 'skiff_catalogue_mode_cf7_defaults' );

/**
 * Turn off buying and price output while catalogue mode is on.
 */
function skiff_catalogue_mode_init() {
	if ( ! skiff_catalogue_mode() ) {
		return;
	}
	add_filter( 'woocommerce_is_purchasable', '__return_false', 99 );
	add_filter( 'woocommerce_variation_is_purchasable', '__return_false', 99 );
	add_filter( 'woocommerce_get_price_html', '__return_empty_string', 99 );
	add_filter( 'woocommerce_variation_price_html', '__return_empty_string', 99 );
	add_filter( 'woocommerce_variation_sale_price_html', '__return_empty_string', 99 );
	add_filter( 'woocommerce_structured_data_product', 'skiff_catalogue_mode_structured_data', 99 );
	add_filter( 'skiff_shop_sort_options', 'skiff_catalogue_mode_sort_options' );
}
add_action( 'init', 'skiff_catalogue_mode_init' );

/**
 * No offer (price) in the product's structured data.
 *
 * @param array $markup Product schema markup.
 * @return array
 */
function skiff_catalogue_mode_structured_data( $markup ) {
	unset( $markup['offers'] );
	return $markup;
}

/**
 * No price sorts in catalogue mode.
 *
 * @param array<string,string> $options Sort options.
 * @return array<string,string>
 */
function skiff_catalogue_mode_sort_options( $options ) {
	unset( $options['price'], $options['price-desc'] );
	return $options;
}
