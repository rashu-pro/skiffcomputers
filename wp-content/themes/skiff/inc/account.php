<?php
/**
 * My Account (classic [woocommerce_my_account]), styled after the site's patterns (there is no
 * prototype): page head, sidebar of drawer-style links (chips on mobile), white boxes, the
 * checkout's fields/inputs/buttons and the confirmation's summary + key/values.
 *
 * - Templates: woocommerce/myaccount/{my-account,navigation,dashboard,orders,view-order,
 *   form-login}.php + template-parts/account/*. Addresses, account details and the lost/reset
 *   password screens keep WooCommerce's templates (wrapped and styled from here).
 * - Page chrome: Storefront's title/breadcrumb/sidebar/notice placement off; selectWoo off.
 * - Menu: icons, "Downloads" hidden (physical goods only; filter skiff_account_show_downloads).
 * - Orders: status chips, order cards (thumbnails, total, ETA, actions), order view built from the
 *   thank-you parts (inc/order-confirmation.php).
 * - Address: "Delivery address" wording, +88 phone prefix and the BD phone check/normalising.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ─────────────────────────── Page chrome ─────────────────────────── */

/**
 * Account pages: full-width with our own head.
 */
function skiff_account_unhook_defaults() {
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}
	remove_action( 'storefront_page', 'storefront_page_header', 10 );
	remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	remove_action( 'storefront_content_top', 'storefront_shop_messages', 15 ); // WooCommerce prints them in the account content / forms.
	remove_action( 'storefront_sidebar', 'storefront_get_sidebar', 10 );

	// The order view prints the thank-you summary parts instead of the default table.
	remove_action( 'woocommerce_view_order', 'woocommerce_order_details_table', 10 );
}
add_action( 'wp', 'skiff_account_unhook_defaults', 20 );

/**
 * Body classes for the full-width account layout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_account_body_class( $classes ) {
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		$classes[] = 'sk-account-page';
		$classes   = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_account_body_class' );

/**
 * Native selects (District), as on the checkout.
 */
function skiff_account_dequeue_select2() {
	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
	}
}
add_action( 'wp_enqueue_scripts', 'skiff_account_dequeue_select2', 30 );

/**
 * Logged-out screens (lost / reset password) get the same centred layout as the sign-in page.
 */
function skiff_account_auth_open() {
	get_template_part( 'template-parts/account/auth-open' );
}
/**
 * Close skiff_account_auth_open().
 */
function skiff_account_auth_close() {
	echo '</div></div></section><div class="sk-page-end"></div></div>';
}
add_action( 'woocommerce_before_lost_password_form', 'skiff_account_auth_open', 1 );
add_action( 'woocommerce_after_lost_password_form', 'skiff_account_auth_close', 99 );
add_action( 'woocommerce_before_reset_password_form', 'skiff_account_auth_open', 1 );
add_action( 'woocommerce_after_reset_password_form', 'skiff_account_auth_close', 99 );
add_action( 'woocommerce_before_lost_password_confirmation_message', 'skiff_account_auth_open', 1 );
add_action( 'woocommerce_after_lost_password_confirmation_message', 'skiff_account_auth_close', 99 );

/**
 * Heading for the logged-out screens.
 *
 * @return array{title:string,text:string}
 */
function skiff_account_auth_heading() {
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$reset = ! empty( $_GET['show-reset-form'] ) || ! empty( $_GET['reset-link-sent'] );
		return array(
			'title' => $reset && ! empty( $_GET['reset-link-sent'] ) ? __( 'Check your inbox', 'skiff' ) : ( $reset ? __( 'Choose a new password', 'skiff' ) : __( 'Forgot your password?', 'skiff' ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'text'  => '',
		);
	}
	if ( function_exists( 'skiff_is_auth_page' ) && skiff_is_auth_page() && 'register' === skiff_auth_current_view() ) {
		return array(
			'title' => __( 'Create your account', 'skiff' ),
			'text'  => __( 'Check out faster, keep your delivery address handy and track every order in one place.', 'skiff' ),
		);
	}
	return array(
		'title' => __( 'Welcome back', 'skiff' ),
		'text'  => __( 'Sign in to follow your orders, keep your address handy and check out faster.', 'skiff' ),
	);
}

/**
 * Lost-password intro without repeating the heading.
 *
 * @return string
 */
function skiff_account_lost_password_message() {
	return esc_html__( 'Enter your email or username and we’ll send you a link to choose a new password.', 'skiff' );
}
add_filter( 'woocommerce_lost_password_message', 'skiff_account_lost_password_message' );

/* ─────────────────────────── Menu ─────────────────────────── */

/**
 * Menu items: "Downloads" hidden (the shop sells physical finds), "Address" wording.
 *
 * @param array<string,string> $items Endpoint => label.
 * @return array<string,string>
 */
function skiff_account_menu_items( $items ) {
	if ( ! apply_filters( 'skiff_account_show_downloads', false ) ) {
		unset( $items['downloads'] );
	}
	$labels = array(
		'dashboard'    => __( 'Manage account', 'skiff' ),
		'edit-account' => __( 'My profile', 'skiff' ),
		'edit-address' => __( 'Address book', 'skiff' ),
		'orders'       => __( 'My orders', 'skiff' ),
	);
	foreach ( $labels as $endpoint => $label ) {
		if ( isset( $items[ $endpoint ] ) ) {
			$items[ $endpoint ] = $label;
		}
	}
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'skiff_account_menu_items', 20 );

/**
 * The account menu as groups: a parent link with its sub-links (Manage account › My profile,
 * Address book). Items not listed as children stay top-level, in WooCommerce's order.
 *
 * @param array<string,string> $items Endpoint => label (wc_get_account_menu_items()).
 * @return array<string,array{label:string,children:array<string,string>}>
 */
function skiff_account_menu_tree( $items ) {
	$groups   = (array) apply_filters(
		'skiff_account_menu_children',
		array(
			'dashboard' => array( 'edit-account', 'edit-address' ),
		)
	);
	$child_of = array();
	foreach ( $groups as $parent => $kids ) {
		if ( isset( $items[ $parent ] ) ) {
			foreach ( (array) $kids as $kid ) {
				$child_of[ $kid ] = $parent;
			}
		}
	}

	$tree = array();
	foreach ( $items as $endpoint => $label ) {
		if ( ! isset( $child_of[ $endpoint ] ) ) {
			$tree[ $endpoint ] = array(
				'label'    => $label,
				'children' => array(),
			);
		}
	}
	foreach ( $child_of as $kid => $parent ) {
		if ( isset( $items[ $kid ], $tree[ $parent ] ) ) {
			$tree[ $parent ]['children'][ $kid ] = $items[ $kid ];
		}
	}
	return $tree;
}

/**
 * Whether the signed-in customer's email is verified (our Register-page check and WooCommerce's
 * own customer email verification, which our link also sets).
 *
 * @param int $user_id User.
 * @return bool
 */
function skiff_account_email_verified( $user_id ) {
	if ( function_exists( 'skiff_user_is_unverified' ) && skiff_user_is_unverified( $user_id ) ) {
		return false;
	}
	$class = 'Automattic\\WooCommerce\\Internal\\CustomerEmailVerification\\EmailVerificationService';
	if ( function_exists( 'wc_get_container' ) && class_exists( $class ) ) {
		try {
			return (bool) wc_get_container()->get( $class )->is_verified( (int) $user_id );
		} catch ( Throwable $e ) {
			return false;
		}
	}
	return false;
}

/**
 * Data for the dashboard's Personal profile and Address book cards.
 *
 * @param WP_User $user Customer.
 * @return array{name:string,email:string,phone:string,address:string}
 */
function skiff_account_dashboard_profile( $user ) {
	$customer = new WC_Customer( $user->ID );
	$name     = trim( $user->first_name . ' ' . $user->last_name );
	$phone    = $customer->get_billing_phone();

	return array(
		'name'    => '' !== $name ? $name : $user->display_name,
		'email'   => $user->user_email,
		'phone'   => '' !== $phone && function_exists( 'skiff_format_bd_phone' ) ? skiff_format_bd_phone( $phone ) : $phone,
		'address' => '' !== $customer->get_billing_address_1() ? (string) wc_get_account_formatted_address( 'billing', $user->ID ) : '',
	);
}

/**
 * Material Symbols icon per account endpoint.
 *
 * @param string $endpoint Endpoint key.
 * @return string Icon name.
 */
function skiff_account_menu_icon( $endpoint ) {
	$icons = (array) apply_filters(
		'skiff_account_menu_icons',
		array(
			'dashboard'       => 'manage_accounts',
			'orders'          => 'package_2',
			'downloads'       => 'download',
			'edit-address'    => 'location_on',
			'payment-methods' => 'credit_card',
			'edit-account'    => 'person',
			'customer-logout' => 'logout',
		)
	);
	return isset( $icons[ $endpoint ] ) ? $icons[ $endpoint ] : 'chevron_right';
}

/**
 * Heading above the account content for the current endpoint ('' on the dashboard and order view,
 * which have their own).
 *
 * @return string
 */
function skiff_account_content_title() {
	$endpoint = WC()->query->get_current_endpoint();
	if ( ! $endpoint || in_array( $endpoint, array( 'dashboard', 'view-order' ), true ) ) {
		return '';
	}
	$items = wc_get_account_menu_items();
	if ( isset( $items[ $endpoint ] ) ) {
		return $items[ $endpoint ];
	}
	return (string) WC()->query->get_endpoint_title( $endpoint );
}

/* ─────────────────────────── Orders ─────────────────────────── */

/**
 * Status chip HTML.
 *
 * @param WC_Order $order Order.
 * @return string
 */
function skiff_order_status_chip( $order ) {
	$status = $order->get_status();
	return '<span class="sk-status sk-status--' . esc_attr( sanitize_html_class( $status ) ) . '">' . esc_html( wc_get_order_status_name( $status ) ) . '</span>';
}

/**
 * Data for one order card.
 *
 * @param WC_Order $order Order.
 * @return array<string,mixed>
 */
function skiff_account_order_card_data( $order ) {
	$thumbs = array();
	$count  = 0;
	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}
		$count  += (int) $item->get_quantity();
		$product = $item->get_product();
		if ( count( $thumbs ) < 4 ) {
			$thumbs[] = $product ? $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) : wc_placeholder_img( 'woocommerce_thumbnail' );
		}
	}
	$count -= (int) $order->get_item_count_refunded();
	$lines  = count( $order->get_items() );
	$eta    = $order->has_status( array( 'pending', 'on-hold', 'processing' ) ) ? skiff_order_eta_label( $order ) : '';

	return array(
		'url'     => $order->get_view_order_url(),
		'number'  => $order->get_order_number(),
		'date'    => $order->get_date_created() ? wc_format_datetime( $order->get_date_created(), 'j M Y' ) : '',
		'iso'     => $order->get_date_created() ? $order->get_date_created()->date( 'c' ) : '',
		'status'  => skiff_order_status_chip( $order ),
		'thumbs'  => $thumbs,
		'more'    => max( 0, $lines - count( $thumbs ) ),
		'count'   => max( 0, $count ),
		'total'   => skiff_money( $order->get_total() ),
		'eta'     => $eta,
		'actions' => wc_get_account_orders_actions( $order ),
	);
}

/**
 * The customer's latest orders (for the dashboard).
 *
 * @param int $limit How many.
 * @return WC_Order[]
 */
function skiff_account_recent_orders( $limit = 3 ) {
	return wc_get_orders(
		apply_filters(
			'woocommerce_my_account_my_orders_query',
			array(
				'customer' => get_current_user_id(),
				'limit'    => $limit,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		)
	);
}

/**
 * Number of orders the customer has placed.
 *
 * @return int
 */
function skiff_account_order_count() {
	return (int) wc_get_customer_order_count( get_current_user_id() );
}

/* ─────────────────────────── Address ─────────────────────────── */

/**
 * The billing address is the delivery address (the store ships to billing only).
 *
 * @param array<string,string> $addresses Address type => title.
 * @return array<string,string>
 */
function skiff_account_address_titles( $addresses ) {
	if ( isset( $addresses['billing'] ) && wc_ship_to_billing_address_only() ) {
		$addresses['billing'] = __( 'Delivery address', 'skiff' );
	}
	return $addresses;
}
add_filter( 'woocommerce_my_account_get_addresses', 'skiff_account_address_titles' );

/**
 * Edit-address form title.
 *
 * @param string $title        Title.
 * @param string $load_address Address type.
 * @return string
 */
function skiff_account_edit_address_title( $title, $load_address ) {
	return 'billing' === $load_address && wc_ship_to_billing_address_only() ? __( 'Delivery address', 'skiff' ) : $title;
}
add_filter( 'woocommerce_my_account_edit_address_title', 'skiff_account_edit_address_title', 10, 2 );

/**
 * Address list intro.
 *
 * @return string
 */
function skiff_account_address_description() {
	return esc_html__( 'We’ll fill this in for you at checkout. You can still change it on any order.', 'skiff' );
}
add_filter( 'woocommerce_my_account_my_address_description', 'skiff_account_address_description' );

/**
 * Account address form: the checkout's +88 prefix on the phone.
 *
 * @param string              $field Field HTML.
 * @param string              $key   Field key.
 * @param array<string,mixed> $args  Field args.
 * @return string
 */
function skiff_account_phone_prefix( $field, $key, $args ) {
	if ( 'billing_phone' === $key && function_exists( 'is_account_page' ) && is_account_page() ) {
		$field = preg_replace( '/(<input[^>]+>)/', '<span class="sk-phone"><span class="sk-phone__pre" aria-hidden="true">+88</span>$1</span>', $field, 1 );
	}
	return $field;
}
add_filter( 'woocommerce_form_field_tel', 'skiff_account_phone_prefix', 10, 3 );

/**
 * Account address form: BD mobile check and the same 01XXXXXXXXX format as checkout.
 *
 * @param array<string,array> $address      Fields (with values).
 * @param string              $load_address Address type.
 * @return array<string,array>
 */
function skiff_account_address_fields( $address, $load_address ) {
	if ( isset( $address[ $load_address . '_phone' ] ) ) {
		$address[ $load_address . '_phone' ]['validate']    = array();
		$address[ $load_address . '_phone' ]['placeholder'] = __( '01712 345 678', 'skiff' );
	}
	if ( isset( $address[ $load_address . '_country' ] ) ) {
		$address[ $load_address . '_country' ]['class'][] = 'sk-field--hidden';
	}
	if ( isset( $address[ $load_address . '_address_1' ] ) ) {
		$address[ $load_address . '_address_1' ]['class'][] = 'sk-field--full';
	}
	return $address;
}
add_filter( 'woocommerce_address_to_edit', 'skiff_account_address_fields', 10, 2 );

/**
 * Normalise / validate the phone when the address form is saved.
 *
 * Runs after WooCommerce has copied the posted values onto the customer, before it saves.
 *
 * @param int         $user_id      User.
 * @param string      $load_address Address type.
 * @param array       $address      Fields.
 * @param WC_Customer $customer     Customer being saved.
 */
function skiff_account_validate_phone( $user_id, $load_address, $address = array(), $customer = null ) {
	$key = $load_address . '_phone';
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- woocommerce-edit_address nonce verified by WooCommerce before this action.
	$raw = isset( $_POST[ $key ] ) ? wc_clean( wp_unslash( $_POST[ $key ] ) ) : '';
	if ( '' === $raw ) {
		return;
	}
	$normalised = skiff_normalize_bd_phone( $raw );
	if ( '' === $normalised ) {
		$messages = skiff_checkout_field_messages();
		wc_add_notice( esc_html( $messages['billing_phone'] ), 'error', array( 'id' => $key ) );
		return;
	}
	if ( $customer instanceof WC_Customer && is_callable( array( $customer, "set_{$key}" ) ) ) {
		$customer->{"set_{$key}"}( $normalised );
	}
}
add_action( 'woocommerce_after_save_address_validation', 'skiff_account_validate_phone', 5, 4 );
