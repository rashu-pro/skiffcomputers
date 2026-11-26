<?php
/**
 * Order confirmation (thank-you) page, order number, emails and admin bits.
 *
 * - woocommerce/checkout/thankyou.php + template-parts/checkout/thankyou-*.php (design:
 *   designs/order-confirmation.html). The default order-details table is unhooked from
 *   woocommerce_thankyou; the hooks still fire so gateways can print their instructions.
 * - Data for the page: summary items/rows from the order (not the cart), delivery details,
 *   per-gateway payment note (filterable), Track Order link.
 * - Optional order-number prefix (off by default; filter skiff_order_number_prefix); admin order
 *   search and the order-tracking form accept "SK-123" / "#SK-123" either way.
 * - Emails: delivery and estimated delivery in the order meta block; the payment
 *   note before the customer's order table.
 *
 * Estimated delivery is computed and saved at checkout: inc/delivery.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ─────────────────────────── Order number ─────────────────────────── */

/**
 * Optional order-number prefix (thank-you page, emails, My Account, admin). Off by default:
 * Skiff keeps plain WooCommerce numbers so the POS sync and old orders match. Turn it on with
 * add_filter( 'skiff_order_number_prefix', fn() => 'SK-' ).
 *
 * @param string|int $number Order number.
 * @return string
 */
function skiff_order_number( $number ) {
	$prefix = (string) apply_filters( 'skiff_order_number_prefix', '' );
	if ( '' === $prefix ) {
		return (string) $number;
	}
	return 0 === strpos( (string) $number, $prefix ) ? (string) $number : $prefix . $number;
}
add_filter( 'woocommerce_order_number', 'skiff_order_number', 20 );

/**
 * "SK-123", "#SK-123", "sk123" → "123".
 *
 * @param string $term Search term / order number.
 * @return string Digits when the term is a prefixed order number, otherwise the term unchanged.
 */
function skiff_strip_order_number_prefix( $term ) {
	return preg_match( '/^\s*#?\s*SK-?\s*(\d+)\s*$/i', (string) $term, $m ) ? $m[1] : (string) $term;
}

/**
 * Admin order list (HPOS and legacy): let the search box find "SK-123".
 */
function skiff_admin_order_search_prefix() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list search.
	if ( empty( $_GET['s'] ) || ! is_string( $_GET['s'] ) ) {
		return;
	}
	if ( 'load-edit.php' === current_action() && ( empty( $_GET['post_type'] ) || 'shop_order' !== $_GET['post_type'] ) ) {
		return;
	}
	$term     = sanitize_text_field( wp_unslash( $_GET['s'] ) );
	$stripped = skiff_strip_order_number_prefix( $term );
	if ( $stripped !== $term ) {
		$_GET['s']     = $stripped;
		$_REQUEST['s'] = $stripped;
	}
	// phpcs:enable
}
add_action( 'load-woocommerce_page_wc-orders', 'skiff_admin_order_search_prefix' );
add_action( 'load-edit.php', 'skiff_admin_order_search_prefix' );

/**
 * [woocommerce_order_tracking]: accept the prefixed number.
 *
 * @param string $order_id Posted order id.
 * @return string
 */
function skiff_order_tracking_order_id( $order_id ) {
	return skiff_strip_order_number_prefix( $order_id );
}
add_filter( 'woocommerce_shortcode_order_tracking_order_id', 'skiff_order_tracking_order_id' );

/* ─────────────────────────── Thank-you page ─────────────────────────── */

/**
 * Our template prints the order summary; keep the hook for gateways but not the default table.
 */
function skiff_thankyou_unhook_defaults() {
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
		remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
	}
}
add_action( 'wp', 'skiff_thankyou_unhook_defaults', 20 );

/**
 * Whether order amounts display including tax (store setting).
 *
 * @return bool
 */
function skiff_order_display_incl_tax() {
	return 'incl' === get_option( 'woocommerce_tax_display_cart' );
}

/**
 * Order lines for the "Your Order" sidebar (same shape as skiff_checkout_cart_items()).
 *
 * @param WC_Order $order Order.
 * @return array<int,array>
 */
function skiff_order_summary_items( $order ) {
	$incl  = skiff_order_display_incl_tax();
	$items = array();
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( ! $item instanceof WC_Order_Item_Product || ! apply_filters( 'woocommerce_order_item_visible', true, $item ) ) {
			continue;
		}
		$product = $item->get_product();
		$qty     = max( 1, (int) $item->get_quantity() );
		$total   = (float) $order->get_line_subtotal( $item, $incl );
		$name    = $product ? skiff_cart_item_display_name( $product ) : $item->get_name();

		$meta = array();
		foreach ( $item->get_all_formatted_meta_data( '_' ) as $m ) {
			$meta[] = wp_strip_all_tags( $m->display_key ) . ': ' . trim( wp_strip_all_tags( $m->display_value ) );
		}

		$items[] = array(
			'key'   => (string) $item_id,
			'thumb' => $product ? $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) : wc_placeholder_img( 'woocommerce_thumbnail' ),
			'name'  => apply_filters( 'woocommerce_order_item_name', esc_html( $name ), $item, false ),
			'meta'  => implode( ' · ', $meta ),
			'qty'   => (int) $item->get_quantity(),
			'unit'  => skiff_money( $total / $qty ),
			'total' => skiff_money( $total ),
			'url'   => $product && $product->is_visible() ? $product->get_permalink() : '',
			'class' => 'order_item',
		);
	}
	return $items;
}

/**
 * Summary rows from the order: Subtotal, Discount, fees, Delivery (zone or Free), taxes.
 *
 * @param WC_Order $order Order.
 * @return array<int,array>
 */
function skiff_order_summary_rows( $order ) {
	$incl     = skiff_order_display_incl_tax();
	$subtotal = 0.0;
	foreach ( $order->get_items() as $item ) {
		$subtotal += (float) $order->get_line_subtotal( $item, $incl );
	}
	$rows = array(
		array(
			'label'  => __( 'Subtotal', 'skiff' ),
			'detail' => '',
			'value'  => skiff_money( $subtotal ),
			'class'  => 'cart-subtotal',
		),
	);

	$discount = (float) $order->get_total_discount( ! $incl );
	if ( $discount > 0 ) {
		$codes  = array_map( 'strtoupper', $order->get_coupon_codes() );
		$rows[] = array(
			/* translators: %s: coupon code(s). */
			'label'  => $codes ? sprintf( __( 'Discount (%s)', 'skiff' ), implode( ', ', $codes ) ) : __( 'Discount', 'skiff' ),
			'detail' => '',
			'value'  => '−' . skiff_money( $discount ),
			'class'  => 'cart-discount sk-sum-discount',
		);
	}

	foreach ( $order->get_fees() as $fee ) {
		$rows[] = array(
			'label'  => $fee->get_name(),
			'detail' => '',
			'value'  => skiff_money( (float) $fee->get_total() + ( $incl ? (float) $fee->get_total_tax() : 0 ) ),
			'class'  => 'fee',
		);
	}

	if ( $order->get_items( 'shipping' ) ) {
		$cost   = (float) $order->get_shipping_total() + ( $incl ? (float) $order->get_shipping_tax() : 0 );
		$rows[] = array(
			'label'  => __( 'Delivery', 'skiff' ),
			'detail' => $cost > 0 ? $order->get_shipping_method() : '',
			'value'  => $cost > 0 ? skiff_money( $cost ) : '<span class="sk-sum-free">' . esc_html__( 'Free', 'skiff' ) . '</span>',
			'class'  => 'shipping',
		);
	}

	if ( wc_tax_enabled() && ! $incl ) {
		foreach ( $order->get_tax_totals() as $code => $tax ) {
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

/**
 * District name for a BD state code.
 *
 * @param string $state State code.
 * @return string
 */
function skiff_district_name( $state ) {
	$states = WC()->countries->get_states( 'BD' );
	return isset( $states[ $state ] ) ? trim( $states[ $state ] ) : (string) $state;
}

/**
 * "Delivery details" key/values (design #oc-details).
 *
 * @param WC_Order $order      Order.
 * @param bool     $with_meta  Include "Order number" and "Placed on" (the account order view
 *                             shows them in its heading instead).
 * @return array<int,array{0:string,1:string}>
 */
function skiff_order_detail_rows( $order, $with_meta = true ) {
	$address = array_filter(
		array(
			$order->get_shipping_address_1() ? $order->get_shipping_address_1() : $order->get_billing_address_1(),
			$order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city(),
			skiff_district_name( $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state() ),
		)
	);
	$created = $order->get_date_created();

	$rows = array();
	if ( $with_meta ) {
		$rows[] = array( __( 'Order number', 'skiff' ), '#' . $order->get_order_number() );
		$rows[] = array( __( 'Placed on', 'skiff' ), $created ? wc_format_datetime( $created, 'j M Y' ) : '' );
	}
	$rows = array_merge(
		$rows,
		array(
			array( __( 'Name', 'skiff' ), $order->get_formatted_billing_full_name() ),
		)
	);
	// Phone is optional at checkout; email is required.
	if ( '' !== $order->get_billing_phone() ) {
		$rows[] = array( __( 'Phone', 'skiff' ), skiff_format_bd_phone( $order->get_billing_phone() ) );
	}
	if ( '' !== $order->get_billing_email() ) {
		$rows[] = array( __( 'Email', 'skiff' ), $order->get_billing_email() );
	}
	$rows[] = array( __( 'Delivery address', 'skiff' ), implode( ', ', $address ) );
	$rows[] = array( __( 'Payment', 'skiff' ), wp_strip_all_tags( $order->get_payment_method_title() ) );
	if ( $order->get_items( 'shipping' ) ) {
		$rows[] = array( __( 'Delivery', 'skiff' ), skiff_order_delivery_label( $order ) );
	}
	if ( $order->get_customer_note() ) {
		$rows[] = array( __( 'Note', 'skiff' ), $order->get_customer_note() );
	}

	return array_values(
		array_filter(
			(array) apply_filters( 'skiff_order_detail_rows', $rows, $order ),
			function ( $row ) {
				return '' !== trim( (string) $row[1] );
			}
		)
	);
}

/**
 * Payment note under the details (design wording), per gateway. Texts are filterable with
 * skiff_payment_note_texts (keys: gateway id or 'default'; %1$s = total, %2$s = method).
 *
 * @param WC_Order $order Order.
 * @return string Plain text ('' for free orders).
 */
function skiff_order_payment_note( $order ) {
	if ( (float) $order->get_total() <= 0 ) {
		return '';
	}
	$texts = (array) apply_filters(
		'skiff_payment_note_texts',
		array(
			/* translators: %1$s: order total. */
			'cod'     => __( 'Please keep %1$s ready in cash when your order arrives.', 'skiff' ),
			/* translators: 1: order total, 2: payment method. */
			'default' => __( 'Your payment of %1$s via %2$s is being confirmed.', 'skiff' ),
		),
		$order
	);
	$method = $order->get_payment_method();
	$tpl    = isset( $texts[ $method ] ) ? $texts[ $method ] : $texts['default'];
	$note   = sprintf( $tpl, skiff_price_label( (float) $order->get_total() ), wp_strip_all_tags( $order->get_payment_method_title() ) );
	return (string) apply_filters( 'skiff_order_payment_note', $note, $order );
}

/**
 * Published page holding [woocommerce_order_tracking], if any.
 *
 * @return int
 */
function skiff_order_tracking_page_id() {
	$id = wp_cache_get( 'skiff_tracking_page', 'skiff' );
	if ( false === $id ) {
		global $wpdb;
		$id = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[woocommerce\_order\_tracking%' ORDER BY ID ASC LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_set( 'skiff_tracking_page', $id, 'skiff', HOUR_IN_SECONDS );
	}
	return (int) apply_filters( 'skiff_order_tracking_page_id', $id );
}

/**
 * Track Order link: My Account › Orders › this order for its logged-in customer; the order
 * tracking page for guest orders; '' (button hidden) otherwise.
 *
 * @param WC_Order $order Order.
 * @return string
 */
function skiff_order_track_url( $order ) {
	$url = '';
	if ( $order->get_customer_id() ) {
		if ( get_current_user_id() === $order->get_customer_id() ) {
			$url = $order->get_view_order_url();
		}
	} else {
		$page = skiff_order_tracking_page_id();
		$url  = $page ? (string) get_permalink( $page ) : '';
	}
	return (string) apply_filters( 'skiff_order_track_url', $url, $order );
}

/* ─────────────────────────── Emails ─────────────────────────── */

/**
 * Delivery, estimated delivery and gift wrapping in the order meta block of every order email
 * (customer and admin). Name, phone, district/area and the note are in WooCommerce's own
 * address / order-details blocks.
 *
 * @param array<string,array> $fields        Fields.
 * @param bool                $sent_to_admin Admin email.
 * @param WC_Order            $order         Order.
 * @return array<string,array>
 */
function skiff_email_order_meta_fields( $fields, $sent_to_admin, $order ) {
	if ( ! $order instanceof WC_Order ) {
		return $fields;
	}
	$eta = skiff_order_eta_label( $order );
	if ( '' !== $eta ) {
		$fields['skiff_delivery'] = array(
			'label' => __( 'Delivery', 'skiff' ),
			'value' => skiff_order_delivery_label( $order ),
		);
		$fields['skiff_eta']      = array(
			'label' => __( 'Estimated delivery', 'skiff' ),
			'value' => $eta,
		);
	}
	return $fields;
}
add_filter( 'woocommerce_email_order_meta_fields', 'skiff_email_order_meta_fields', 10, 3 );

/**
 * Payment note above the order table in the customer's order emails.
 *
 * @param WC_Order      $order         Order.
 * @param bool          $sent_to_admin Admin email.
 * @param bool          $plain_text    Plain-text email.
 * @param WC_Email|null $email         Email.
 */
function skiff_email_payment_note( $order, $sent_to_admin, $plain_text = false, $email = null ) {
	if ( $sent_to_admin || ! $order instanceof WC_Order || ! $email || ! in_array( $email->id, array( 'customer_processing_order', 'customer_on_hold_order' ), true ) ) {
		return;
	}
	$note = skiff_order_payment_note( $order );
	if ( '' === $note ) {
		return;
	}
	if ( $plain_text ) {
		echo esc_html( $note ) . "\n\n";
	} else {
		echo '<p>' . esc_html( $note ) . '</p>';
	}
}
add_action( 'woocommerce_email_before_order_table', 'skiff_email_payment_note', 15, 4 );
