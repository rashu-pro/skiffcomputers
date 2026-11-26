<?php
/**
 * Cart page (classic [woocommerce_cart]): woocommerce/cart/*.php + template-parts/cart/*.
 *
 * - Removes Storefront's page title, breadcrumb, sidebar and notice placement on the cart,
 *   plus WooCommerce's cross-sells/default totals/empty notice that our parts replace.
 * - Swaps WooCommerce's cart.js for assets/js/cart.js (same server endpoints, our markup).
 * - Helpers: money format, line data, coupon line, delivery row, add-ons, payment chips.
 *
 * Delivery rules and gift wrapping: inc/delivery.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart page chrome: full-width layout, our own title/notices.
 */
function skiff_cart_unhook_defaults() {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	remove_action( 'storefront_page', 'storefront_page_header', 10 );
	remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	remove_action( 'storefront_content_top', 'storefront_shop_messages', 15 ); // Printed above the cart by woocommerce_before_cart instead.
	remove_action( 'storefront_sidebar', 'storefront_get_sidebar', 10 );

	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display', 10 ); // "You may also need" replaces it.
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', 10 ); // Printed in the summary column.
	remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
	remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
	add_action( 'woocommerce_proceed_to_checkout', 'skiff_cart_proceed_button', 20 );
}
add_action( 'wp', 'skiff_cart_unhook_defaults', 20 );

/**
 * Body class for the full-width cart layout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_cart_body_class( $classes ) {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		$classes[] = 'sk-cart-page';
		$classes   = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_cart_body_class' );

/**
 * WooCommerce's cart.js expects its own table markup; assets/js/cart.js drives ours.
 */
function skiff_cart_dequeue_wc_cart_js() {
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		wp_dequeue_script( 'wc-cart' );
	}
}
add_action( 'wp_enqueue_scripts', 'skiff_cart_dequeue_wc_cart_js', 30 );

/**
 * AJAX quantity changes send skiff_quiet=1: skip the "Cart updated." / "removed. Undo?"
 * success notices the design doesn't show (errors still come through).
 *
 * @param string $message Notice text.
 * @return string
 */
function skiff_cart_quiet_success( $message ) {
	return ! empty( $_REQUEST['skiff_quiet'] ) ? '' : $message; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only suppresses a notice.
}
add_filter( 'woocommerce_add_success', 'skiff_cart_quiet_success' );

/* ─────────────────────────── Formatting ─────────────────────────── */

/**
 * Price as the design shows it on the cart: currency symbol, no decimals.
 * Amounts come from WooCommerce; only the formatting differs.
 *
 * @param float $amount Amount.
 * @return string HTML from wc_price().
 */
function skiff_money( $amount ) {
	return wc_price( (float) $amount, array( 'decimals' => (int) apply_filters( 'skiff_cart_price_decimals', 0 ) ) );
}

/**
 * Total quantity in the cart.
 *
 * @return int
 */
function skiff_cart_item_count() {
	return WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/* ─────────────────────────── Lines ─────────────────────────── */

/**
 * Display price of one unit / the line, honouring the store's tax display setting.
 *
 * @param WC_Product $product Product.
 * @param int        $qty     Quantity.
 * @return float
 */
function skiff_cart_display_price( $product, $qty = 1 ) {
	$args = array( 'qty' => $qty );
	return (float) ( WC()->cart->display_prices_including_tax() ? wc_get_price_including_tax( $product, $args ) : wc_get_price_excluding_tax( $product, $args ) );
}

/**
 * Line name: for variations the parent's name (the design lists the colour on its own line).
 *
 * @param WC_Product $product Product or variation in the cart.
 * @return string
 */
function skiff_cart_item_display_name( $product ) {
	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		if ( $parent ) {
			return $parent->get_name();
		}
	}
	return $product->get_name();
}

/**
 * Variation/meta line, e.g. "Colour: Lilac Mist". Lists every chosen variation attribute
 * (WooCommerce leaves out the ones it folds into the variation title), then other item data.
 *
 * @param array<string,mixed> $cart_item Cart item.
 * @return string Plain text.
 */
function skiff_cart_item_meta_text( $cart_item ) {
	$parts = array();
	if ( ! empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) {
		foreach ( $cart_item['variation'] as $name => $value ) {
			$attribute = str_replace( 'attribute_', '', $name );
			if ( taxonomy_exists( $attribute ) ) {
				$term  = get_term_by( 'slug', $value, $attribute );
				$value = $term && ! is_wp_error( $term ) ? $term->name : $value;
			}
			if ( '' !== (string) $value ) {
				$parts[] = wc_attribute_label( $attribute, $cart_item['data'] ) . ': ' . $value;
			}
		}
	}
	// Plugin/custom item data (WooCommerce excludes attributes that are already in the title).
	$data = wc_get_formatted_cart_item_data( $cart_item, true );
	if ( $data ) {
		foreach ( preg_split( '/\s*\n\s*/', trim( wp_strip_all_tags( $data ) ) ) as $line ) {
			if ( '' !== $line && ! in_array( $line, $parts, true ) ) {
				$parts[] = $line;
			}
		}
	}
	return implode( ' · ', $parts );
}

/* ─────────────────────────── Summary ─────────────────────────── */

/**
 * The "applied" line for a coupon: "AURA10 applied — 10% off your bag".
 *
 * @param WC_Coupon $coupon Coupon.
 * @return string Plain text.
 */
function skiff_coupon_applied_text( $coupon ) {
	$code = strtoupper( $coupon->get_code() );
	if ( $coupon->is_type( 'percent' ) ) {
		$off = wc_format_localized_decimal( (float) $coupon->get_amount() ) . '%';
	} else {
		$off = skiff_price_label( (float) WC()->cart->get_coupon_discount_amount( $coupon->get_code(), WC()->cart->display_cart_ex_tax ) );
	}
	/* translators: 1: coupon code, 2: discount, e.g. "10%" or "৳100". */
	return sprintf( __( '%1$s applied — %2$s off your cart', 'skiff' ), $code, $off );
}

/**
 * Delivery row for the summary: chosen rate label + cost ("Free" when 0). Before the customer
 * has an address WooCommerce rates the store's base location, so this shows the first rate
 * ("Inside Chattogram") as the estimate.
 *
 * @return array{label:string,detail:string,value:string}|null Null when no shipping is needed.
 */
function skiff_cart_delivery_row() {
	if ( ! WC()->cart->needs_shipping() ) {
		return null;
	}
	$packages = WC()->shipping()->get_packages();
	$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
	$label    = '';
	$cost     = null;

	foreach ( $packages as $i => $package ) {
		$rates = isset( $package['rates'] ) ? $package['rates'] : array();
		if ( ! $rates ) {
			continue;
		}
		$rate_id = isset( $chosen[ $i ] ) && isset( $rates[ $chosen[ $i ] ] ) ? $chosen[ $i ] : array_key_first( $rates );
		$rate    = $rates[ $rate_id ];
		$label   = $rate->get_label();
		$cost    = (float) $cost + (float) $rate->get_cost() + ( WC()->cart->display_prices_including_tax() ? array_sum( (array) $rate->get_taxes() ) : 0 );
	}

	if ( null === $cost ) {
		return array(
			'label'  => __( 'Delivery', 'skiff' ),
			'detail' => '',
			'value'  => esc_html__( 'Calculated at checkout', 'skiff' ),
		);
	}
	return array(
		'label'  => __( 'Delivery', 'skiff' ),
		'detail' => $label,
		'value'  => $cost > 0 ? skiff_money( $cost ) : esc_html__( 'Free', 'skiff' ),
	);
}

/**
 * Proceed to Checkout button (replaces WooCommerce's on woocommerce_proceed_to_checkout).
 */
function skiff_cart_proceed_button() {
	?>
	<a class="checkout-button sk-btn sk-btn--dark sk-btn--block" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">
		<?php esc_html_e( 'Proceed to Checkout', 'skiff' ); ?>
		<?php echo skiff_icon( 'arrow_forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</a>
	<?php
}

/**
 * Payment chips under the summary: only the methods enabled in WooCommerce → Settings → Payments
 * (design chips: bKash, Nagad, VISA, Mastercard, COD). Filterable.
 *
 * @return string[]
 */
function skiff_cart_payment_chips() {
	$chips = array();
	foreach ( array_keys( skiff_payment_method_names() ) as $id ) {
		$design = function_exists( 'skiff_checkout_payment_design' ) ? skiff_checkout_payment_design( $id ) : null;
		if ( 'cod' === $id ) {
			$chips[] = 'COD';
		} elseif ( $design && 'VISA · MC' === $design['chip'] ) {
			$chips[] = 'VISA';
			$chips[] = 'Mastercard';
		} elseif ( $design ) {
			$chips[] = $design['chip'];
		}
	}
	return (array) apply_filters( 'skiff_cart_payment_chips', array_values( array_unique( $chips ) ) );
}

/* ─────────────────────────── Add-ons & empty state ─────────────────────────── */

/**
 * "You may also need": up to 8 in-stock products under ৳1,000 that aren't in the cart.
 * Candidates (simple, in stock, priced under the threshold) are cached briefly, with the same
 * invalidation as the homepage queries; items already in the cart are dropped per request.
 *
 * @return WC_Product[]
 */
function skiff_cart_addons() {
	$max   = (float) apply_filters( 'skiff_cart_addon_max_price', 1000 );
	$limit = (int) apply_filters( 'skiff_cart_addon_limit', 8 );
	$ids   = skiff_home_cached_ids(
		'cart-addons|' . $max,
		function () use ( $max ) {
			$products = wc_get_products(
				skiff_home_query_args(
					array(
						'limit'        => 100,
						'stock_status' => 'instock',
						'type'         => array( 'simple' ),
						'return'       => 'objects',
						'orderby'      => array(
							'menu_order' => 'ASC',
							'title'      => 'ASC',
						),
					)
				)
			);
			$ids      = array();
			foreach ( $products as $product ) {
				$price = (float) $product->get_price();
				if ( $price > 0 && $price < $max && $product->is_purchasable() ) {
					$ids[] = $product->get_id();
				}
			}
			return $ids;
		}
	);

	$in_cart = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		$in_cart[] = (int) $item['product_id'];
	}
	$ids = array_slice( array_values( array_diff( $ids, $in_cart ) ), 0, $limit );
	return skiff_home_products( $ids );
}

/**
 * Empty-cart suggestion chips (design).
 *
 * @return array<int,array{label:string,url:string}>
 */
function skiff_cart_empty_chips() {
	return (array) apply_filters(
		'skiff_cart_empty_chips',
		array(
			array(
				'label' => __( 'Mouse', 'skiff' ),
				'url'   => skiff_category_url( 'mouse' ),
			),
			array(
				'label' => __( 'Keyboard', 'skiff' ),
				'url'   => skiff_category_url( 'keyboard' ),
			),
			array(
				'label' => __( 'Headphone', 'skiff' ),
				'url'   => skiff_category_url( 'headphone' ),
			),
			array(
				'label' => __( 'Offers', 'skiff' ),
				'url'   => skiff_get_offers_url(),
			),
		)
	);
}

/**
 * Data for assets/js/cart.js (window.skiffCartPage).
 *
 * @return array<string,mixed>
 */
function skiff_cart_page_script_data() {
	return array(
		'cartUrl'           => wc_get_cart_url(),
		'applyCouponUrl'    => WC_AJAX::get_endpoint( 'apply_coupon' ),
		'removeCouponUrl'   => WC_AJAX::get_endpoint( 'remove_coupon' ),
		'nonce'             => wp_create_nonce( 'skiff-cart-page' ),
		'applyCouponNonce'  => wp_create_nonce( 'apply-coupon' ),
		'removeCouponNonce' => wp_create_nonce( 'remove-coupon' ),
		'i18n'              => array(
			'error' => __( 'Something went wrong. Please try again.', 'skiff' ),
		),
	);
}
