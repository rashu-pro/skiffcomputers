<?php
/**
 * Checkout page (classic [woocommerce_checkout]): woocommerce/checkout/{form-checkout,review-order,
 * payment,payment-method}.php + template-parts/checkout/*, matched to designs/checkout.html.
 *
 * - Page chrome: Storefront's title/breadcrumb/sidebar/notice placement off on checkout and
 *   order-received; no coupon form (coupons are applied in the cart); no selectWoo on the
 *   district select (native select, as designed).
 * - Sections: 1 Contact + 2 Delivery address print on woocommerce_checkout_billing, 3 Payment
 *   from the form template, 4 Gift wrapping + note on woocommerce_checkout_shipping (ship to the
 *   billing address only, so there is no shipping form).
 * - Delivery cards (#sk-zones): read-only view of the real chosen shipping rate, refreshed as an
 *   update_order_review fragment. The fee follows the district (shipping zones), never a click.
 * - Payment cards: real gateways with the design's descriptions/chips/button labels when the id
 *   matches (cod, bkash, nagad, card/SSLCommerz); gateway fields render inside the chosen card.
 * - Order summary data for review-order.php, the terms line (Terms page + Customizer "Returns
 *   policy page"), and window.skiffCheckout for assets/js/checkout.js.
 *
 * Fields: inc/checkout-fields.php. Zones/ETA/gift wrapping: inc/delivery.php.
 * Thank-you page: inc/order-confirmation.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The checkout form itself (not order-received / order-pay).
 *
 * @return bool
 */
function skiff_is_checkout_form() {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url();
}

/* ─────────────────────────── Page chrome ─────────────────────────── */

/**
 * Checkout + order-received: full-width page with our own head; WooCommerce output we replace.
 */
function skiff_checkout_unhook_defaults() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	remove_action( 'storefront_page', 'storefront_page_header', 10 );
	remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	remove_action( 'storefront_content_top', 'storefront_shop_messages', 15 ); // Printed by woocommerce_before_checkout_form instead.
	remove_action( 'storefront_sidebar', 'storefront_get_sidebar', 10 );

	// Coupons are applied in the cart; checkout only shows the result.
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

	// Payment prints in section 3 (form-checkout.php), not inside #order_review.
	remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );

	// Sections 1–2 and 4 replace form-billing.php / form-shipping.php on the same hooks.
	remove_action( 'woocommerce_checkout_billing', array( WC()->checkout(), 'checkout_form_billing' ) );
	remove_action( 'woocommerce_checkout_shipping', array( WC()->checkout(), 'checkout_form_shipping' ) );
	add_action( 'woocommerce_checkout_billing', 'skiff_checkout_details_sections' );
	add_action( 'woocommerce_checkout_shipping', 'skiff_checkout_extras_section' );

}
add_action( 'wp', 'skiff_checkout_unhook_defaults', 20 );

/**
 * The design's terms line replaces WooCommerce's privacy text / terms box; the hook itself still
 * fires for plugins. Runs on the hook so it also applies to the update_order_review fragment.
 */
function skiff_checkout_unhook_terms_content() {
	remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_checkout_privacy_policy_text', 20 );
	remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30 );
}
add_action( 'woocommerce_checkout_terms_and_conditions', 'skiff_checkout_unhook_terms_content', 1 );

/**
 * Body classes for the full-width checkout / confirmation layout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_checkout_body_class( $classes ) {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		$classes[] = 'sk-checkout-page';
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			$classes[] = 'sk-order-received';
		}
		$classes = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_checkout_body_class' );

/**
 * The district is a native select styled like the design, not selectWoo.
 */
function skiff_checkout_dequeue_select2() {
	if ( skiff_is_checkout_form() ) {
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
	}
}
add_action( 'wp_enqueue_scripts', 'skiff_checkout_dequeue_select2', 30 );

/* ─────────────────────────── Sections ─────────────────────────── */

/**
 * Checkout fields of one design section, in priority order.
 *
 * @param string $section 'contact'|'address'.
 * @return array<string,array>
 */
function skiff_checkout_section_fields( $section ) {
	$out = array();
	foreach ( WC()->checkout()->get_checkout_fields( 'billing' ) as $key => $field ) {
		if ( ( isset( $field['skiff_section'] ) ? $field['skiff_section'] : 'address' ) === $section ) {
			$out[ $key ] = $field;
		}
	}
	return $out;
}

/**
 * Sections 1 (Contact) and 2 (Delivery address + delivery cards), on woocommerce_checkout_billing.
 */
function skiff_checkout_details_sections() {
	get_template_part( 'template-parts/checkout/details', null, array( 'checkout' => WC()->checkout() ) );
}

/**
 * Section 4 (gift wrapping + gift note / delivery instructions), on woocommerce_checkout_shipping.
 */
function skiff_checkout_extras_section() {
	get_template_part( 'template-parts/checkout/extras', null, array( 'checkout' => WC()->checkout() ) );
}

/* ─────────────────────────── Delivery cards ─────────────────────────── */

/**
 * A rate's cost as displayed (with tax when prices display including tax).
 *
 * @param WC_Shipping_Rate $rate Rate.
 * @return float
 */
function skiff_rate_display_cost( $rate ) {
	$cost = (float) $rate->get_cost();
	if ( WC()->cart && WC()->cart->display_prices_including_tax() ) {
		$cost += array_sum( (array) $rate->get_taxes() );
	}
	return $cost;
}

/**
 * Real delivery cost for a zone other than the customer's, for the dimmed card: the package
 * re-rated for a district in that zone (same methods, same free-delivery rule), without touching
 * the session.
 *
 * @param string              $zone    'inside'|'outside'.
 * @param array<string,mixed> $package The cart's shipping package.
 * @return float|null Null when no rate applies.
 */
function skiff_checkout_zone_cost( $zone, $package ) {
	if ( ! $package ) {
		return null;
	}
	$inside = skiff_inside_chattogram_states();
	if ( 'inside' === $zone ) {
		$state = reset( $inside );
	} else {
		$others = array_diff( array_keys( (array) WC()->countries->get_states( 'BD' ) ), $inside );
		$state  = reset( $others );
	}
	if ( ! $state ) {
		return null;
	}
	unset( $package['rates'] );
	$package['destination']['country'] = 'BD';
	$package['destination']['state']   = $state;

	$rates = array();
	foreach ( WC_Shipping_Zones::get_zone_matching_package( $package )->get_shipping_methods( true ) as $method ) {
		$rates += (array) $method->get_rates_for_package( $package );
	}
	$rates = skiff_free_delivery_rates( $rates, $package );
	return $rates ? skiff_rate_display_cost( reset( $rates ) ) : null;
}

/**
 * The two delivery cards: the customer's zone (by district) with the real chosen rate, and the
 * other zone dimmed. Also the chosen rate ids, posted as shipping_method[] so WooCommerce's
 * own validation/session flow is unchanged.
 *
 * @return array{cards:array<string,array>,inputs:array<int,string>,available:bool}|null Null when nothing ships.
 */
function skiff_checkout_zone_cards() {
	if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) {
		return null;
	}
	$packages = WC()->shipping()->get_packages();
	$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
	$current  = skiff_delivery_zone_for_state( WC()->customer->get_shipping_state() );
	$inputs   = array();
	$cost     = null;

	foreach ( $packages as $i => $package ) {
		$rates = isset( $package['rates'] ) ? $package['rates'] : array();
		if ( ! $rates ) {
			continue;
		}
		$rate_id      = isset( $chosen[ $i ] ) && isset( $rates[ $chosen[ $i ] ] ) ? $chosen[ $i ] : array_key_first( $rates );
		$inputs[ $i ] = $rate_id;
		$cost         = (float) $cost + skiff_rate_display_cost( $rates[ $rate_id ] );
	}

	$first = $packages ? reset( $packages ) : null;
	$cards = array();
	foreach ( skiff_delivery_zones() as $key => $zone ) {
		$on    = $key === $current;
		$value = $on ? $cost : skiff_checkout_zone_cost( $key, $first );
		$cards[ $key ] = array(
			'label' => $zone['label'],
			'time'  => $zone['time'],
			'on'    => $on,
			'value' => null === $value ? '' : ( $value > 0 ? skiff_money( $value ) : esc_html__( 'Free', 'skiff' ) ),
		);
	}

	return array(
		'cards'     => $cards,
		'inputs'    => $inputs,
		'available' => null !== $cost,
	);
}

/**
 * Delivery cards HTML (also the #sk-zones fragment).
 *
 * @return string
 */
function skiff_checkout_zones_html() {
	ob_start();
	get_template_part( 'template-parts/checkout/zones', null, array( 'zones' => skiff_checkout_zone_cards() ) );
	return ob_get_clean();
}

/**
 * Refresh the delivery cards with every update_order_review.
 *
 * @param array<string,string> $fragments Fragments keyed by selector.
 * @return array<string,string>
 */
function skiff_checkout_fragments( $fragments ) {
	$fragments['#sk-zones'] = skiff_checkout_zones_html();
	return $fragments;
}
add_filter( 'woocommerce_update_order_review_fragments', 'skiff_checkout_fragments' );

/* ─────────────────────────── Payment ─────────────────────────── */

/**
 * The design's text for known gateway types (PAYS in designs/assets/js/main.js).
 * `button` is the Place Order label for that method (%s = order total).
 *
 * @return array<string,array{desc:string,chip:string,button:string}>
 */
function skiff_checkout_payment_designs() {
	return (array) apply_filters(
		'skiff_checkout_payment_designs',
		array(
			'cod'   => array(
				'desc'   => __( 'Pay in cash when your order arrives', 'skiff' ),
				'chip'   => 'COD',
				/* translators: %s: order total. */
				'button' => __( 'Place Order · %s', 'skiff' ),
			),
			'bkash' => array(
				'desc'   => __( 'You’ll approve the payment in the bKash app', 'skiff' ),
				'chip'   => 'bKash',
				/* translators: %s: order total. */
				'button' => __( 'Pay with bKash · %s', 'skiff' ),
			),
			'nagad' => array(
				'desc'   => __( 'You’ll approve the payment in the Nagad app', 'skiff' ),
				'chip'   => 'Nagad',
				/* translators: %s: order total. */
				'button' => __( 'Pay with Nagad · %s', 'skiff' ),
			),
			'card'  => array(
				'desc'   => __( 'Visa or Mastercard — secured by SSL', 'skiff' ),
				'chip'   => 'VISA · MC',
				/* translators: %s: order total. */
				'button' => __( 'Pay %s', 'skiff' ),
			),
		)
	);
}

/**
 * Design entry for a gateway id: exact match, then bKash/Nagad/card plugins by id.
 *
 * @param string $gateway_id Gateway id.
 * @return array{desc:string,chip:string,button:string}|null
 */
function skiff_checkout_payment_design( $gateway_id ) {
	$designs = skiff_checkout_payment_designs();
	$id      = strtolower( (string) $gateway_id );
	$type    = isset( $designs[ $id ] ) ? $id : '';
	if ( ! $type ) {
		$patterns = (array) apply_filters(
			'skiff_checkout_payment_id_patterns',
			array(
				'bkash' => '/bkash/',
				'nagad' => '/nagad/',
				'card'  => '/sslcommerz|sslcz|card|stripe/',
			)
		);
		foreach ( $patterns as $key => $pattern ) {
			if ( preg_match( $pattern, $id ) ) {
				$type = $key;
				break;
			}
		}
	}
	return $type && isset( $designs[ $type ] ) ? $designs[ $type ] : null;
}

/**
 * Order total as plain text for button labels ("৳1,240").
 *
 * @return string
 */
function skiff_checkout_total_label() {
	return WC()->cart ? trim( skiff_price_label( (float) WC()->cart->get_total( 'edit' ) ), " \u{00A0}" ) : '';
}

/* ─────────────────────────── Order summary ─────────────────────────── */

/**
 * Cart lines for the checkout summary.
 *
 * @return array<int,array{key:string,thumb:string,name:string,meta:string,qty:int,unit:string,total:string,url:string,class:string}>
 */
function skiff_checkout_cart_items() {
	$items = array();
	foreach ( WC()->cart->get_cart() as $key => $cart_item ) {
		$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $key );
		if ( ! $_product instanceof WC_Product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $key ) ) {
			continue;
		}
		$qty     = (int) $cart_item['quantity'];
		$items[] = array(
			'key'   => $key,
			'thumb' => apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ), $cart_item, $key ),
			'name'  => apply_filters( 'woocommerce_cart_item_name', skiff_cart_item_display_name( $_product ), $cart_item, $key ),
			'meta'  => skiff_cart_item_meta_text( $cart_item ),
			'qty'   => $qty,
			'unit'  => skiff_money( skiff_cart_display_price( $_product ) ),
			'total' => apply_filters( 'woocommerce_cart_item_subtotal', skiff_money( skiff_cart_display_price( $_product, $qty ) ), $cart_item, $key ),
			'url'   => '',
			'class' => apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $key ),
		);
	}
	return $items;
}

/**
 * Summary rows for the checkout, in the design's order: Subtotal, Discount, fees (Gift wrapping),
 * Delivery, taxes. Amounts from WC()->cart.
 *
 * @return array<int,array{label:string,detail:string,value:string,class:string,shipping?:bool}>
 */
function skiff_checkout_cart_rows() {
	$cart   = WC()->cart;
	$ex_tax = $cart->display_cart_ex_tax;
	$rows   = array(
		array(
			'label'  => __( 'Subtotal', 'skiff' ),
			'detail' => '',
			'value'  => skiff_money( $cart->get_displayed_subtotal() ),
			'class'  => 'cart-subtotal',
		),
	);
	foreach ( $cart->get_coupons() as $code => $coupon ) {
		$rows[] = array(
			/* translators: %s: coupon code. */
			'label'  => sprintf( __( 'Discount (%s)', 'skiff' ), strtoupper( $code ) ),
			'detail' => '',
			'value'  => '−' . skiff_money( $cart->get_coupon_discount_amount( $code, $ex_tax ) ),
			'class'  => 'cart-discount sk-sum-discount coupon-' . sanitize_title( $code ),
		);
	}
	foreach ( $cart->get_fees() as $fee ) {
		$rows[] = array(
			'label'  => $fee->name,
			'detail' => '',
			'value'  => skiff_money( $ex_tax ? $fee->total : $fee->total + $fee->tax ),
			'class'  => 'fee',
		);
	}
	$delivery = $cart->needs_shipping() && $cart->show_shipping() ? skiff_cart_delivery_row() : null;
	if ( $delivery ) {
		$free = esc_html__( 'Free', 'skiff' ) === $delivery['value'];
		$rows[] = array(
			'label'    => $delivery['label'],
			'detail'   => $free ? '' : $delivery['detail'],
			'value'    => $free
				/* translators: %s: number of items. */
				? '<span class="sk-sum-free">' . esc_html( sprintf( _n( 'Free · %s item', 'Free · %s items', skiff_cart_item_count(), 'skiff' ), number_format_i18n( skiff_cart_item_count() ) ) ) . '</span>'
				: $delivery['value'],
			'class'    => 'shipping',
			'shipping' => true,
		);
	}
	if ( wc_tax_enabled() && $ex_tax ) {
		foreach ( $cart->get_tax_totals() as $code => $tax ) {
			$rows[] = array(
				'label'  => $tax->label,
				'detail' => '',
				'value'  => skiff_money( $tax->amount ),
				'class'  => 'tax-rate tax-rate-' . sanitize_title( $code ),
			);
		}
	}
	return $rows;
}

/* ─────────────────────────── Terms line ─────────────────────────── */

/**
 * Customizer → Skiff Delivery → "Returns policy page".
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function skiff_checkout_customize_register( $wp_customize ) {
	$wp_customize->add_setting(
		'skiff_returns_page_id',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'skiff_returns_page_id',
		array(
			'section'     => 'skiff_delivery',
			'label'       => __( 'Returns policy page', 'skiff' ),
			'description' => __( 'Linked from the checkout terms line. The Terms page is set in WooCommerce → Settings → Advanced.', 'skiff' ),
			'type'        => 'dropdown-pages',
		)
	);
}
add_action( 'customize_register', 'skiff_checkout_customize_register', 20 );

/**
 * Terms / Returns links for the terms line ('' when the page isn't set).
 *
 * @return array{terms:string,returns:string}
 */
function skiff_checkout_policy_urls() {
	$terms   = wc_terms_and_conditions_page_id();
	$returns = absint( get_theme_mod( 'skiff_returns_page_id', 0 ) );
	return array(
		'terms'   => $terms && 'publish' === get_post_status( $terms ) ? (string) get_permalink( $terms ) : '',
		'returns' => $returns && 'publish' === get_post_status( $returns ) ? (string) get_permalink( $returns ) : '',
	);
}

/* ─────────────────────────── Script data ─────────────────────────── */

/**
 * Data for assets/js/checkout.js (window.skiffCheckout).
 *
 * @return array<string,mixed>
 */
function skiff_checkout_script_data() {
	$messages = skiff_checkout_field_messages();
	return array(
		'areas'       => skiff_checkout_areas(),
		'areaOther'   => SKIFF_AREA_OTHER,
		'otherLabel'  => __( 'Other (type it)', 'skiff' ),
		'nonce'       => wp_create_nonce( 'skiff-cart-page' ), // Same handler and nonce as the cart.
		'i18n'        => array(
			'name'    => $messages['billing_first_name'],
			'phone'   => $messages['billing_phone'],
			'email'   => $messages['billing_email'],
			'state'   => $messages['billing_state'],
			'city'    => $messages['billing_city'],
			'address' => $messages['billing_address_1'],
			'check'   => __( 'Please check the highlighted fields', 'skiff' ),
			'error'   => __( 'Something went wrong. Please try again.', 'skiff' ),
		),
	);
}
