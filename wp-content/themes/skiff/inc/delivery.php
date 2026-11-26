<?php
/**
 * Delivery (shared by the product page, cart, checkout and order confirmation).
 *
 * - Payment methods: product page line, Delivery & Returns text and cart chips follow the
 *   gateways enabled in WooCommerce → Settings → Payments (skiff_payment_method_names()).
 * - Customizer → "Skiff Delivery": delivery fees/times (display texts), payment line,
 *   Delivery & Returns text, the free-delivery threshold and the gift-wrapping fee.
 * - Real shipping rule: flat rates are free when the cart has skiff_free_delivery_threshold()
 *   items or more (woocommerce_package_rates). The rates themselves live in
 *   WooCommerce → Settings → Shipping: zone "Inside Chattogram" (Chattogram district) and zone
 *   "Rest of Bangladesh", one flat rate each (tools/setup-cart.php).
 * - Zones & ETA: which zone a district belongs to, the delivery estimate (skipping Fridays),
 *   saved on the order at checkout and shown in the admin order screen.
 * - Gift wrapping: a real cart fee, toggled per session (AJAX or the cart form), saved to the order.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ─────────────────────────── Customizer ─────────────────────────── */

/**
 * Defaults (design).
 *
 * @return array<string,string>
 */
function skiff_delivery_defaults() {
	return array(
		'inside_fee'   => '60',
		'inside_time'  => __( '1–2 days', 'skiff' ),
		'outside_fee'  => '120',
		'outside_time' => __( '3–5 days', 'skiff' ),
		'payment_text' => '', // Empty = built from the enabled payment methods (skiff_payment_line()).
		'returns_text' => __( 'Inside Chattogram orders arrive in {inside_time} ({inside_fee}), outside Chattogram in {outside_time} ({outside_fee}). Delivery is free when you buy any {free_at} items. {payment_methods} Unused items can be returned within 7 days.', 'skiff' ),
		'free_at'      => '3',
	);
}

/**
 * Customizer: "Skiff Delivery" section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function skiff_delivery_customize_register( $wp_customize ) {
	$defaults = skiff_delivery_defaults();
	$wp_customize->add_section(
		'skiff_delivery',
		array(
			'title'       => __( 'Skiff Delivery', 'skiff' ),
			'priority'    => 32,
			'description' => __( 'Delivery texts for product pages and the cart, and the free-delivery rule. The delivery charges themselves are set in WooCommerce → Settings → Shipping — keep the fees here in step with them.', 'skiff' ),
		)
	);
	$fields = array(
		'inside_fee'   => array( __( 'Inside Chattogram fee (৳)', 'skiff' ), 'number', 'absint' ),
		'inside_time'  => array( __( 'Inside Chattogram delivery time', 'skiff' ), 'text', 'sanitize_text_field' ),
		'outside_fee'  => array( __( 'Outside Chattogram fee (৳)', 'skiff' ), 'number', 'absint' ),
		'outside_time' => array( __( 'Outside Chattogram delivery time', 'skiff' ), 'text', 'sanitize_text_field' ),
		'payment_text' => array( __( 'Cash on Delivery line', 'skiff' ), 'text', 'sanitize_text_field' ),
		'returns_text' => array( __( 'Delivery & Returns tab text', 'skiff' ), 'textarea', 'sanitize_textarea_field' ),
		'free_at'      => array( __( 'Free delivery from (items in the cart)', 'skiff' ), 'number', 'absint' ),
	);
	$notes  = array(
		'payment_text' => __( 'Leave empty to list the payment methods enabled in WooCommerce → Settings → Payments automatically.', 'skiff' ),
		'returns_text' => __( 'Placeholders: {inside_time}, {inside_fee}, {outside_time}, {outside_fee}, {free_at}, {payment_methods} (the enabled payment methods).', 'skiff' ),
		'free_at'      => __( 'Delivery becomes free at this many items (0 turns free delivery off). Applies to the real shipping charge.', 'skiff' ),
	);
	foreach ( $fields as $key => $def ) {
		$wp_customize->add_setting(
			'skiff_delivery_' . $key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => $def[2],
			)
		);
		$wp_customize->add_control(
			'skiff_delivery_' . $key,
			array(
				'section'     => 'skiff_delivery',
				'label'       => $def[0],
				'type'        => $def[1],
				'description' => isset( $notes[ $key ] ) ? $notes[ $key ] : '',
			)
		);
	}
}
add_action( 'customize_register', 'skiff_delivery_customize_register' );

/**
 * Settings with display-ready fee labels and the returns text filled in.
 *
 * @return array<string,string>
 */
function skiff_delivery_settings() {
	$defaults = skiff_delivery_defaults();
	$s        = array();
	foreach ( $defaults as $key => $default ) {
		$s[ $key ] = (string) get_theme_mod( 'skiff_delivery_' . $key, $default );
	}
	$s['inside_fee_label']  = skiff_price_label( (float) $s['inside_fee'] );
	$s['outside_fee_label'] = skiff_price_label( (float) $s['outside_fee'] );
	$s['payment_text']      = '' !== trim( $s['payment_text'] ) ? $s['payment_text'] : skiff_payment_line();
	$s['returns_text']      = strtr(
		$s['returns_text'],
		array(
			'{inside_time}'  => $s['inside_time'],
			'{inside_fee}'   => $s['inside_fee_label'],
			'{outside_time}' => $s['outside_time'],
			'{outside_fee}'  => $s['outside_fee_label'],
			'{free_at}'         => number_format_i18n( skiff_free_delivery_threshold() ),
			'{payment_methods}' => skiff_payment_sentence(),
		)
	);
	return $s;
}

/* ─────────────────────────── Payment methods ─────────────────────────── */

/**
 * Short names of the payment methods enabled in WooCommerce → Settings → Payments, in their
 * checkout order: "Cash on Delivery", "bKash", "Nagad", "card" (via the checkout's gateway
 * mapping), otherwise the gateway's own title.
 *
 * @return array<string,string> Gateway id => name.
 */
function skiff_payment_method_names() {
	static $names = null;
	if ( null !== $names ) {
		return $names;
	}
	$names = array();
	if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
		return $names;
	}
	$short = array(
		'cod'   => __( 'Cash on Delivery', 'skiff' ),
		'bkash' => 'bKash',
		'nagad' => 'Nagad',
		'card'  => __( 'card', 'skiff' ),
	);
	foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
		if ( 'yes' !== $gateway->enabled ) {
			continue;
		}
		// Same id patterns as the checkout's payment cards (skiff_checkout_payment_design()).
		$type     = 'cod' === $id ? 'cod' : '';
		$patterns = (array) apply_filters(
			'skiff_checkout_payment_id_patterns',
			array(
				'bkash' => '/bkash/',
				'nagad' => '/nagad/',
				'card'  => '/sslcommerz|sslcz|card|stripe/',
			)
		);
		foreach ( $patterns as $key => $pattern ) {
			if ( ! $type && isset( $short[ $key ] ) && preg_match( $pattern, strtolower( $id ) ) ) {
				$type = $key;
			}
		}
		$names[ $id ] = $type ? $short[ $type ] : wp_strip_all_tags( $gateway->get_title() );
	}
	$names = array_unique( $names );
	return $names;
}

/**
 * Product page line under "Cash on Delivery": the other methods when there are any.
 *
 * @return string
 */
function skiff_payment_line() {
	$other = array_diff_key( skiff_payment_method_names(), array( 'cod' => true ) );
	if ( ! $other ) {
		return __( 'Pay in cash when your order arrives', 'skiff' );
	}
	/* translators: %s: list of payment methods, e.g. "bKash, Nagad or card". */
	return sprintf( __( 'Or pay with %s', 'skiff' ), skiff_list_with_or( array_values( $other ) ) );
}

/**
 * "Pay by Cash on Delivery." / "Pay by Cash on Delivery, bKash or card." for the Delivery & Returns tab.
 *
 * @return string
 */
function skiff_payment_sentence() {
	$names = array_values( skiff_payment_method_names() );
	if ( ! $names ) {
		return '';
	}
	/* translators: %s: list of payment methods. */
	return sprintf( __( 'Pay by %s.', 'skiff' ), skiff_list_with_or( $names ) );
}

/**
 * "a", "a or b", "a, b or c".
 *
 * @param string[] $items Items.
 * @return string
 */
function skiff_list_with_or( $items ) {
	$items = array_values( $items );
	if ( count( $items ) < 2 ) {
		return implode( '', $items );
	}
	$last = array_pop( $items );
	/* translators: 1: comma-separated items, 2: last item. */
	return sprintf( __( '%1$s or %2$s', 'skiff' ), implode( ', ', $items ), $last );
}

/* ─────────────────────────── Free delivery ─────────────────────────── */

/**
 * Items needed for free delivery (0 = never free). Used by the shipping rule and any UI.
 *
 * @return int
 */
function skiff_free_delivery_threshold() {
	$defaults = skiff_delivery_defaults();
	return (int) apply_filters( 'skiff_free_delivery_threshold', absint( get_theme_mod( 'skiff_delivery_free_at', $defaults['free_at'] ) ) );
}

/**
 * Whether an item count qualifies for free delivery.
 *
 * @param int|null $count Items (defaults to the cart's total quantity).
 * @return bool
 */
function skiff_qualifies_for_free_delivery( $count = null ) {
	$threshold = skiff_free_delivery_threshold();
	if ( null === $count ) {
		$count = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	}
	return $threshold > 0 && (int) $count >= $threshold;
}

/**
 * Flat-rate delivery is free once the package holds enough items.
 *
 * @param WC_Shipping_Rate[]  $rates   Rates keyed by rate ID.
 * @param array<string,mixed> $package Shipping package.
 * @return WC_Shipping_Rate[]
 */
function skiff_free_delivery_rates( $rates, $package ) {
	$count = 0;
	foreach ( (array) $package['contents'] as $item ) {
		$count += (int) $item['quantity'];
	}
	if ( ! skiff_qualifies_for_free_delivery( $count ) ) {
		return $rates;
	}
	foreach ( $rates as $rate ) {
		if ( 'flat_rate' === $rate->get_method_id() ) {
			$rate->set_cost( 0 );
			$rate->set_taxes( array_map( '__return_zero', (array) $rate->get_taxes() ) );
		}
	}
	return $rates;
}
add_filter( 'woocommerce_package_rates', 'skiff_free_delivery_rates', 20, 2 );

/* ─────────────────────────── Zones & delivery estimate ─────────────────────────── */

/**
 * BD state codes in the "Inside Chattogram" shipping zone. Keep in step with the zone's regions.
 *
 * @return string[]
 */
function skiff_inside_chattogram_states() {
	return (array) apply_filters( 'skiff_inside_chattogram_states', array( 'BD-10' ) );
}

/**
 * Zone key for a district.
 *
 * @param string $state BD state code.
 * @return string 'inside'|'outside'
 */
function skiff_delivery_zone_for_state( $state ) {
	return in_array( (string) $state, skiff_inside_chattogram_states(), true ) ? 'inside' : 'outside';
}

/**
 * The two delivery zones as the design shows them: label, delivery time text, days for the ETA.
 *
 * @return array<string,array{label:string,time:string,days:int}>
 */
function skiff_delivery_zones() {
	$s = skiff_delivery_settings();
	return array(
		'inside'  => array(
			'label' => __( 'Inside Chattogram', 'skiff' ),
			'time'  => $s['inside_time'],
			'days'  => (int) apply_filters( 'skiff_delivery_eta_days', 2, 'inside' ),
		),
		'outside' => array(
			'label' => __( 'Outside Chattogram', 'skiff' ),
			'time'  => $s['outside_time'],
			'days'  => (int) apply_filters( 'skiff_delivery_eta_days', 5, 'outside' ),
		),
	);
}

/**
 * Estimated delivery date: N days after $from (+2 Inside Chattogram, +5 outside), not counting Fridays.
 *
 * @param string                  $zone 'inside'|'outside'.
 * @param DateTimeImmutable|null  $from Start (default: now, site timezone).
 * @return DateTimeImmutable
 */
function skiff_delivery_eta( $zone, $from = null ) {
	$zones = skiff_delivery_zones();
	$days  = isset( $zones[ $zone ] ) ? max( 0, $zones[ $zone ]['days'] ) : 5;
	$date  = $from instanceof DateTimeImmutable ? $from : new DateTimeImmutable( 'now', wp_timezone() );
	$skip  = array_map( 'intval', (array) apply_filters( 'skiff_delivery_skip_weekdays', array( 5 ) ) ); // ISO-8601: 5 = Friday.

	for ( $added = 0; $added < $days; ) {
		$date = $date->modify( '+1 day' );
		if ( ! in_array( (int) $date->format( 'N' ), $skip, true ) ) {
			++$added;
		}
	}
	return $date;
}

/**
 * Save the zone, delivery time and estimate on the order when it is placed, so they don't drift
 * if the settings change later.
 *
 * @param WC_Order $order Order being created.
 */
function skiff_delivery_to_order( $order ) {
	if ( ! $order->get_items( 'shipping' ) ) {
		return;
	}
	$state = $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state();
	$zone  = skiff_delivery_zone_for_state( $state );
	$zones = skiff_delivery_zones();
	$order->update_meta_data( '_skiff_delivery_zone', $zone );
	$order->update_meta_data( '_skiff_delivery_time', $zones[ $zone ]['time'] );
	$order->update_meta_data( '_skiff_eta', skiff_delivery_eta( $zone )->format( 'Y-m-d' ) );
}
add_action( 'woocommerce_checkout_create_order', 'skiff_delivery_to_order' );
add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'skiff_delivery_to_order' );

/**
 * "Saturday, 24 October" for the order's saved estimate.
 *
 * @param WC_Order $order Order.
 * @return string Empty when the order has no estimate.
 */
function skiff_order_eta_label( $order ) {
	$eta  = (string) $order->get_meta( '_skiff_eta' );
	$date = $eta ? DateTimeImmutable::createFromFormat( '!Y-m-d', $eta, wp_timezone() ) : false;
	return $date ? wp_date( _x( 'l, j F', 'estimated delivery date format', 'skiff' ), $date->getTimestamp() ) : '';
}

/**
 * "Inside Chattogram · 1–2 days" for the order.
 *
 * @param WC_Order $order Order.
 * @return string
 */
function skiff_order_delivery_label( $order ) {
	$zone = (string) $order->get_meta( '_skiff_delivery_zone' );
	if ( '' === $zone ) {
		return (string) $order->get_shipping_method();
	}
	$zones = skiff_delivery_zones();
	$label = isset( $zones[ $zone ] ) ? $zones[ $zone ]['label'] : $order->get_shipping_method();
	$time  = (string) $order->get_meta( '_skiff_delivery_time' );
	return $time ? $label . ' · ' . $time : $label;
}

/**
 * Admin order screen: delivery zone and estimate under the shipping address.
 *
 * @param WC_Order $order Order.
 */
function skiff_delivery_admin_note( $order ) {
	$eta = skiff_order_eta_label( $order );
	if ( '' === $eta ) {
		return;
	}
	echo '<p><strong>' . esc_html__( 'Delivery:', 'skiff' ) . '</strong> ' . esc_html( skiff_order_delivery_label( $order ) ) . '<br>';
	echo '<strong>' . esc_html__( 'Estimated delivery:', 'skiff' ) . '</strong> ' . esc_html( $eta ) . '</p>';
}
add_action( 'woocommerce_admin_order_data_after_shipping_address', 'skiff_delivery_admin_note' );
