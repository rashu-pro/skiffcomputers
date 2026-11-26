<?php
/**
 * Sign in / Create account pages (template-pages/template-auth.php, "Skiff Auth Page").
 *
 * - Pages: "Login" (/login/) and "Register" (/register/), created once on first admin load and
 *   remembered in the skiff_auth_pages option (so they can be renamed / re-slugged freely).
 * - The forms are WooCommerce's own (same field names + nonces), so WC_Form_Handler signs in /
 *   registers, shows the errors and sends the welcome email. No custom login code.
 * - Redirects: signed-out /my-account/… → /login/?redirect_to=… (lost / reset password excluded);
 *   signed-in /login/ + /register/ → /my-account/; /register/ → /login/ when registration is off;
 *   after sign-in → redirect_to (same site only) or /my-account/; after registration → the
 *   "account is ready" screen (/register/?welcome=1), which forwards to /my-account/.
 * - Chrome: account layout body classes, no breadcrumb; noindex; not cached (LiteSpeed / DONOTCACHEPAGE).
 *
 * Templates: template-pages/template-auth.php, template-parts/account/{login,register}-form.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ─────────────────────────── Pages ─────────────────────────── */

/**
 * Page template file for the auth pages.
 */
const SKIFF_AUTH_TEMPLATE = 'template-pages/template-auth.php';

/**
 * ID of the Login or Register page (0 when missing / not published).
 *
 * @param string $view login|register.
 * @return int
 */
function skiff_auth_page_id( $view ) {
	$pages = (array) get_option( 'skiff_auth_pages', array() );
	$id    = isset( $pages[ $view ] ) ? (int) $pages[ $view ] : 0;
	$id    = (int) apply_filters( 'skiff_auth_page_id', $id, $view );
	return ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) ? $id : 0;
}

/**
 * Whether the current request is an auth page (any page using the template).
 *
 * @return bool
 */
function skiff_is_auth_page() {
	return is_page_template( SKIFF_AUTH_TEMPLATE );
}

/**
 * Which form the current auth page shows: 'register' on the Register page, otherwise 'login'.
 *
 * @return string
 */
function skiff_auth_current_view() {
	$register = skiff_auth_page_id( 'register' );
	return ( $register && is_page( $register ) ) ? 'register' : 'login';
}

/**
 * Whether customers can create an account (WooCommerce → Settings → Accounts).
 *
 * @return bool
 */
function skiff_auth_registration_enabled() {
	return 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
}

/**
 * Login page URL, optionally sending the customer to $redirect afterwards. Falls back to My Account.
 *
 * @param string $redirect Where to go after signing in ('' = My Account).
 * @return string
 */
function skiff_get_login_url( $redirect = '' ) {
	$id  = skiff_auth_page_id( 'login' );
	$url = $id ? get_permalink( $id ) : ( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url() );
	if ( $id && '' !== $redirect ) {
		$url = add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url );
	}
	return (string) $url;
}

/**
 * Register page URL ('' when registration is off or the page is missing).
 *
 * @return string
 */
function skiff_get_register_url() {
	$id = skiff_auth_page_id( 'register' );
	return ( $id && skiff_auth_registration_enabled() ) ? (string) get_permalink( $id ) : '';
}

/**
 * Creates (or adopts) the Login / Register pages once, for an admin who can publish pages.
 */
function skiff_auth_ensure_pages() {
	if ( ! current_user_can( 'publish_pages' ) || wp_doing_ajax() ) {
		return;
	}
	$pages = (array) get_option( 'skiff_auth_pages', array() );
	$wants = array(
		'login'    => __( 'Login', 'skiff' ),
		'register' => __( 'Register', 'skiff' ),
	);
	$dirty = false;

	foreach ( $wants as $view => $title ) {
		$id = isset( $pages[ $view ] ) ? (int) $pages[ $view ] : 0;
		if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			continue;
		}
		$existing = get_page_by_path( $view );
		if ( $existing instanceof WP_Post ) {
			$id = (int) $existing->ID;
			update_post_meta( $id, '_wp_page_template', SKIFF_AUTH_TEMPLATE );
		} else {
			$id = (int) wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => $title,
					'post_name'      => $view,
					'post_content'   => '',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
					'page_template'  => SKIFF_AUTH_TEMPLATE,
				)
			);
		}
		if ( $id ) {
			$pages[ $view ] = $id;
			$dirty          = true;
		}
	}

	if ( $dirty ) {
		update_option( 'skiff_auth_pages', $pages, false );
	}
}
add_action( 'admin_init', 'skiff_auth_ensure_pages' );

/* ─────────────────────────── Redirects ─────────────────────────── */

/**
 * Whether a URL points at the Login or Register page.
 *
 * @param string $url URL.
 * @return bool
 */
function skiff_auth_is_auth_url( $url ) {
	$path = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	foreach ( array( 'login', 'register' ) as $view ) {
		$id = skiff_auth_page_id( $view );
		if ( $id && untrailingslashit( (string) wp_parse_url( get_permalink( $id ), PHP_URL_PATH ) ) === $path ) {
			return true;
		}
	}
	return false;
}

/**
 * The validated ?redirect_to= on the Login page ('' when missing, off-site or another auth page).
 *
 * @return string
 */
function skiff_auth_redirect_target() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only, validated below.
	$raw = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
	$url = '' !== $raw ? wp_validate_redirect( $raw, '' ) : '';
	return ( '' === $url || skiff_auth_is_auth_url( $url ) ) ? '' : $url;
}

/**
 * The URL of the current request.
 *
 * @return string
 */
function skiff_auth_current_url() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	return '' === $host ? home_url( '/' ) : set_url_scheme( 'http://' . $host . $uri );
}

/**
 * Page-level redirects between My Account and the auth pages.
 */
function skiff_auth_redirects() {
	if ( ! function_exists( 'wc_get_page_permalink' ) ) {
		return;
	}
	$account = wc_get_page_permalink( 'myaccount' );

	if ( skiff_is_auth_page() ) {
		if ( is_user_logged_in() && ! skiff_auth_is_welcome() ) {
			wp_safe_redirect( $account );
			exit;
		}
		if ( 'register' === skiff_auth_current_view() && ! skiff_auth_registration_enabled() ) {
			wp_safe_redirect( skiff_get_login_url() );
			exit;
		}
		return;
	}

	if ( is_user_logged_in() || ! is_account_page() || is_wc_endpoint_url( 'lost-password' ) || ! skiff_auth_page_id( 'login' ) ) {
		return;
	}

	// Signed out on My Account (or one of its endpoints): sign in first, then come back.
	$current = skiff_auth_current_url();
	$target  = remove_query_arg( array( 'password-reset' ), $current );
	$is_base = untrailingslashit( (string) wp_parse_url( $target, PHP_URL_PATH ) ) === untrailingslashit( (string) wp_parse_url( $account, PHP_URL_PATH ) )
		&& '' === (string) wp_parse_url( $target, PHP_URL_QUERY );
	$login   = skiff_get_login_url( $is_base ? '' : $target );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	if ( ! empty( $_GET['password-reset'] ) ) {
		$login = add_query_arg( 'password-reset', 'true', $login );
	}
	wp_safe_redirect( $login );
	exit;
}
add_action( 'template_redirect', 'skiff_auth_redirects', 5 );

/**
 * After signing in: the requested page when it's on this site, otherwise My Account.
 *
 * @param string  $redirect Redirect URL (posted "redirect" field or the referer).
 * @param WP_User $user     User.
 * @return string
 */
function skiff_auth_login_redirect( $redirect, $user = null ) {
	$account = wc_get_page_permalink( 'myaccount' );
	$url     = '' !== (string) $redirect ? wp_validate_redirect( $redirect, '' ) : '';
	return ( '' === $url || skiff_auth_is_auth_url( $url ) ) ? $account : $url;
}
add_filter( 'woocommerce_login_redirect', 'skiff_auth_login_redirect', 20, 2 );

/**
 * After registering: the Register page's "account is ready" screen (/register/?welcome=1), which
 * forwards to My Account. Straight to My Account if the Register page is missing.
 *
 * @return string
 */
function skiff_auth_registration_redirect() {
	$id = skiff_auth_page_id( 'register' );
	return $id ? add_query_arg( 'welcome', '1', get_permalink( $id ) ) : wc_get_page_permalink( 'myaccount' );
}
add_filter( 'woocommerce_registration_redirect', 'skiff_auth_registration_redirect', 20 );

/**
 * Whether this is the post-registration success screen: the Register page, ?welcome=1, signed in.
 *
 * @return bool
 */
function skiff_auth_is_welcome() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	return ! empty( $_GET['welcome'] ) && is_user_logged_in() && skiff_is_auth_page() && 'register' === skiff_auth_current_view();
}

/**
 * Seconds the success screen stays up before forwarding to My Account.
 *
 * @return int
 */
function skiff_auth_welcome_delay() {
	return max( 0, (int) apply_filters( 'skiff_auth_welcome_delay', 4 ) );
}

/**
 * Success screen: forward to My Account (no JS needed; the box also has a button).
 */
function skiff_auth_welcome_refresh() {
	if ( skiff_auth_is_welcome() ) {
		printf( '<meta http-equiv="refresh" content="%d;url=%s">' . "\n", (int) skiff_auth_welcome_delay(), esc_url( wc_get_page_permalink( 'myaccount' ) ) );
	}
}
add_action( 'wp_head', 'skiff_auth_welcome_refresh', 1 );

/* ─────────────────────────── Page chrome ─────────────────────────── */

/**
 * No breadcrumb; notices print inside the form (woocommerce_before_customer_login_form). Not cached,
 * so the nonces stay fresh. "Password reset" confirmation after the reset flow.
 */
function skiff_auth_page_setup() {
	if ( ! skiff_is_auth_page() ) {
		return;
	}
	remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	remove_action( 'storefront_content_top', 'storefront_shop_messages', 15 );

	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
	do_action( 'litespeed_control_set_nocache', 'skiff auth page' );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	if ( ! empty( $_GET['password-reset'] ) && function_exists( 'wc_add_notice' ) ) {
		wc_add_notice( __( 'Your password has been reset successfully.', 'woocommerce' ) );
	}
}
add_action( 'template_redirect', 'skiff_auth_page_setup', 20 );

/**
 * Body classes: the account page's full-width layout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_auth_body_class( $classes ) {
	if ( skiff_is_auth_page() ) {
		$classes[] = 'sk-account-page';
		$classes[] = 'sk-auth-page';
		$classes   = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_auth_body_class' );

/**
 * Keep the auth pages out of search results.
 *
 * @param array<string,mixed> $robots Robots directives.
 * @return array<string,mixed>
 */
function skiff_auth_robots( $robots ) {
	return skiff_is_auth_page() ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'skiff_auth_robots' );
