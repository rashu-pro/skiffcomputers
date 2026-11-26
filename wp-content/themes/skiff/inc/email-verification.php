<?php
/**
 * Email verification for accounts created on the Register page (inc/auth.php).
 *
 * - On registration the account is marked unverified (user meta skiff_email_unverified), is NOT
 *   signed in, and gets a "Confirm your email" message (WooCommerce mailer → branded header /
 *   footer) with a single-use link valid for SKIFF_VERIFY_TTL. The visitor lands on the
 *   "Check your inbox" screen (/register/?verify=sent) with a resend button (throttled).
 * - Unverified accounts can't sign in (authenticate filter, after the password check, so it also
 *   covers wp-login.php). The error links to the check-inbox screen to get a new link.
 * - The link (?sk_verify=<token>&u=<id>) marks the account verified, signs the customer in and
 *   shows the "account is ready" screen (/register/?welcome=1 → My Account). WooCommerce's
 *   "new account" email is held back until then.
 * - Verifying also marks the address verified in WooCommerce's own customer email verification
 *   (hides its "check for past orders" prompt and links earlier guest orders).
 * - A completed password reset also verifies the address (the reset link went to the same inbox).
 * - Only Register-page sign-ups are affected: existing customers and accounts created at checkout
 *   have no meta and count as verified.
 * - Admin: "Email verified" column in Users with a "Mark verified" link.
 *
 * Template: template-parts/account/verify-sent.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How long a verification link stays valid.
 */
const SKIFF_VERIFY_TTL = 2 * DAY_IN_SECONDS;

/**
 * Minimum seconds between two verification emails for the same account.
 */
const SKIFF_VERIFY_THROTTLE = MINUTE_IN_SECONDS;

/* ─────────────────────────── State ─────────────────────────── */

/**
 * Whether the account still has to confirm its email address.
 *
 * @param int $user_id User.
 * @return bool
 */
function skiff_user_is_unverified( $user_id ) {
	return $user_id && '' !== (string) get_user_meta( (int) $user_id, 'skiff_email_unverified', true );
}

/**
 * Marks the account verified (clears the flag and any pending link).
 *
 * @param int $user_id User.
 */
function skiff_mark_email_verified( $user_id ) {
	foreach ( array( 'skiff_email_unverified', 'skiff_verify_hash', 'skiff_verify_expires', 'skiff_verify_sent' ) as $key ) {
		delete_user_meta( (int) $user_id, $key );
	}
}

/**
 * Also mark the address verified in WooCommerce's own customer email verification (WC 11+), so its
 * "Confirm your email address to check for past orders" prompt on My Account › Orders goes away and
 * its woocommerce_customer_email_verified action links earlier guest orders to the account.
 *
 * @param int $user_id User.
 */
function skiff_wc_mark_email_verified( $user_id ) {
	$class = 'Automattic\\WooCommerce\\Internal\\CustomerEmailVerification\\EmailVerificationService';
	if ( ! function_exists( 'wc_get_container' ) || ! class_exists( $class ) ) {
		return;
	}
	try {
		wc_get_container()->get( $class )->mark_verified( (int) $user_id );
	} catch ( Throwable $e ) {
		wc_get_logger()->warning( 'Could not mark email verified in WooCommerce: ' . $e->getMessage(), array( 'source' => 'skiff-email-verification' ) );
	}
}

/**
 * Hash stored for a verification token (the token itself is only in the email).
 *
 * @param string $token Token.
 * @return string
 */
function skiff_verify_hash( $token ) {
	return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
}

/**
 * Creates a fresh link for the account and emails it.
 *
 * @param int $user_id User.
 * @return bool Sent.
 */
function skiff_send_verification_email( $user_id ) {
	$user = get_userdata( (int) $user_id );
	if ( ! $user || ! function_exists( 'WC' ) ) {
		return false;
	}

	$token = wp_generate_password( 32, false, false );
	update_user_meta( $user->ID, 'skiff_verify_hash', skiff_verify_hash( $token ) );
	update_user_meta( $user->ID, 'skiff_verify_expires', time() + SKIFF_VERIFY_TTL );
	update_user_meta( $user->ID, 'skiff_verify_sent', time() );

	$url  = add_query_arg(
		array(
			'sk_verify' => $token,
			'u'         => $user->ID,
		),
		skiff_get_login_url()
	);
	$name = $user->first_name ? $user->first_name : '';

	$heading = __( 'Confirm your email', 'skiff' );
	ob_start();
	?>
	<p>
		<?php
		/* translators: %s: customer first name (may be empty). */
		echo esc_html( '' !== $name ? sprintf( __( 'Hi %s,', 'skiff' ), $name ) : __( 'Hi there,', 'skiff' ) );
		?>
	</p>
	<p><?php esc_html_e( 'Thanks for joining Skiff! Please confirm this is your email address to activate your account.', 'skiff' ); ?></p>
	<p style="text-align:center;margin:28px 0;"><a class="sk-e-btn sk-e-btn-dark" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Verify my email', 'skiff' ); ?></a></p>
	<p>
		<?php
		/* translators: %d: number of hours the link is valid. */
		echo esc_html( sprintf( __( 'This link works once and expires in %d hours.', 'skiff' ), (int) ( SKIFF_VERIFY_TTL / HOUR_IN_SECONDS ) ) );
		?>
		<?php esc_html_e( 'If the button doesn’t work, copy this address into your browser:', 'skiff' ); ?>
	</p>
	<p style="word-break:break-all;font-size:13px;"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $url ); ?></a></p>
	<p><?php esc_html_e( 'Didn’t create an account? You can ignore this email.', 'skiff' ); ?></p>
	<?php
	$body = (string) ob_get_clean();

	$mailer = WC()->mailer();
	return (bool) $mailer->send(
		$user->user_email,
		/* translators: %s: site name. */
		sprintf( __( 'Confirm your email for %s', 'skiff' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		$mailer->wrap_message( $heading, $body )
	);
}

/**
 * Seconds until another email may be sent (0 = now).
 *
 * @param int $user_id User.
 * @return int
 */
function skiff_verify_wait( $user_id ) {
	$sent = (int) get_user_meta( (int) $user_id, 'skiff_verify_sent', true );
	return max( 0, $sent + SKIFF_VERIFY_THROTTLE - time() );
}

/**
 * Remembers (in the WooCommerce session) which account the check-inbox screen is about.
 *
 * @param int $user_id User.
 */
function skiff_verify_remember_user( $user_id ) {
	if ( function_exists( 'WC' ) && WC()->session ) {
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		WC()->session->set( 'skiff_verify_user', (int) $user_id );
	}
}

/**
 * The account the check-inbox screen is about (0 when unknown or already verified).
 *
 * @return int
 */
function skiff_verify_session_user() {
	$id = ( function_exists( 'WC' ) && WC()->session ) ? (int) WC()->session->get( 'skiff_verify_user' ) : 0;
	return skiff_user_is_unverified( $id ) ? $id : 0;
}

/**
 * Check-inbox screen URL.
 *
 * @return string
 */
function skiff_verify_sent_url() {
	$id = skiff_auth_page_id( 'register' );
	return $id ? add_query_arg( 'verify', 'sent', get_permalink( $id ) ) : skiff_get_login_url();
}

/**
 * Whether this is the check-inbox screen (/register/?verify=sent, signed out).
 *
 * @return bool
 */
function skiff_auth_is_verify_sent() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	return isset( $_GET['verify'] ) && 'sent' === $_GET['verify'] && ! is_user_logged_in() && skiff_is_auth_page() && 'register' === skiff_auth_current_view();
}

/**
 * "j***@gmail.com" for the check-inbox screen.
 *
 * @param string $email Email.
 * @return string
 */
function skiff_mask_email( $email ) {
	$parts = explode( '@', (string) $email, 2 );
	if ( 2 !== count( $parts ) ) {
		return '';
	}
	$local = $parts[0];
	$keep  = mb_substr( $local, 0, mb_strlen( $local ) > 3 ? 2 : 1 );
	return $keep . str_repeat( '•', 3 ) . '@' . $parts[1];
}

/* ─────────────────────────── Registration ─────────────────────────── */

/**
 * Set when this request registered an account that must verify (read at template_redirect).
 *
 * @var int
 */
$GLOBALS['skiff_verify_new_user'] = 0;

/**
 * Register-page sign-up: mark unverified and send the link. Runs before WooCommerce's own
 * "new account" email (which is then held back, see below).
 *
 * @param int $customer_id New customer.
 */
function skiff_verify_on_register( $customer_id ) {
	// Only the Register page form (checkout sign-ups carry a different nonce).
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the register nonce before creating the customer.
	if ( empty( $_POST['woocommerce-register-nonce'] ) || ! apply_filters( 'skiff_require_email_verification', true, $customer_id ) ) {
		return;
	}
	update_user_meta( $customer_id, 'skiff_email_unverified', time() );
	skiff_send_verification_email( $customer_id );
	$GLOBALS['skiff_verify_new_user'] = (int) $customer_id;
}
add_action( 'woocommerce_created_customer', 'skiff_verify_on_register', 1 );

/**
 * Don't sign the new customer in until they've verified.
 *
 * @param bool        $auth     Sign in.
 * @param int|WP_User $customer New customer (WooCommerce passes the ID).
 * @return bool
 */
function skiff_verify_no_auto_login( $auth, $customer ) {
	$id = $customer instanceof WP_User ? $customer->ID : (int) $customer;
	return skiff_user_is_unverified( $id ) ? false : $auth;
}
add_filter( 'woocommerce_registration_auth_new_customer', 'skiff_verify_no_auto_login', 20, 2 );

/**
 * Hold WooCommerce's "new account" email until the address is verified (sent from
 * skiff_verify_handle_link()). Kept when WooCommerce generates the password, since that email
 * carries the set-password link.
 *
 * @param bool  $enabled Enabled.
 * @param mixed $object  WP_User.
 * @return bool
 */
function skiff_verify_hold_new_account_email( $enabled, $object ) {
	if ( $object instanceof WP_User && skiff_user_is_unverified( $object->ID ) && 'yes' !== get_option( 'woocommerce_registration_generate_password' ) ) {
		return false;
	}
	return $enabled;
}
add_filter( 'woocommerce_email_enabled_customer_new_account', 'skiff_verify_hold_new_account_email', 20, 2 );

/* ─────────────────────────── Requests ─────────────────────────── */

/**
 * Handles, in order: the registration POST (→ check-inbox screen), the verification link, and the
 * resend button.
 */
function skiff_verify_requests() {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}

	// 1. Just registered (WooCommerce rendered the form again with its "created" notice): swap the
	// notice for the check-inbox screen.
	if ( $GLOBALS['skiff_verify_new_user'] ) {
		wc_clear_notices();
		skiff_verify_remember_user( $GLOBALS['skiff_verify_new_user'] );
		wp_safe_redirect( skiff_verify_sent_url() );
		exit;
	}

	// 2. The link from the email.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the token is the proof.
	if ( isset( $_GET['sk_verify'], $_GET['u'] ) ) {
		skiff_verify_handle_link( (int) $_GET['u'], sanitize_text_field( wp_unslash( $_GET['sk_verify'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	// 3. "Send a new link" on the check-inbox screen.
	if ( isset( $_POST['skiff_resend_verify'] ) && skiff_auth_is_verify_sent() ) {
		check_admin_referer( 'skiff-resend-verify', 'skiff-resend-verify-nonce' );
		$user_id = skiff_verify_session_user();
		if ( ! $user_id ) {
			wc_add_notice( __( 'Please sign in again to get a new verification link.', 'skiff' ), 'error' );
		} elseif ( skiff_verify_wait( $user_id ) > 0 ) {
			/* translators: %d: seconds. */
			wc_add_notice( sprintf( __( 'Please wait %d seconds before asking for another link.', 'skiff' ), skiff_verify_wait( $user_id ) ), 'error' );
		} elseif ( skiff_send_verification_email( $user_id ) ) {
			wc_add_notice( __( 'We’ve sent you a new link. The earlier one no longer works.', 'skiff' ) );
		} else {
			wc_add_notice( __( 'We couldn’t send the email just now. Please try again in a moment.', 'skiff' ), 'error' );
		}
		wp_safe_redirect( skiff_verify_sent_url() );
		exit;
	}
}
add_action( 'template_redirect', 'skiff_verify_requests', 1 );

/**
 * Checks a verification link, then signs the customer in or explains what went wrong.
 *
 * @param int    $user_id User from the link.
 * @param string $token   Token from the link.
 */
function skiff_verify_handle_link( $user_id, $token ) {
	$login = skiff_get_login_url();

	if ( ! get_userdata( $user_id ) ) {
		wc_add_notice( __( 'This verification link isn’t valid.', 'skiff' ), 'error' );
		wp_safe_redirect( $login );
		exit;
	}

	if ( ! skiff_user_is_unverified( $user_id ) ) {
		if ( get_current_user_id() !== $user_id ) {
			wc_add_notice( __( 'Your email is already verified. Please sign in.', 'skiff' ) );
		}
		wp_safe_redirect( is_user_logged_in() ? wc_get_page_permalink( 'myaccount' ) : $login );
		exit;
	}

	$hash    = (string) get_user_meta( $user_id, 'skiff_verify_hash', true );
	$expires = (int) get_user_meta( $user_id, 'skiff_verify_expires', true );

	if ( '' === $hash || ! hash_equals( $hash, skiff_verify_hash( $token ) ) || $expires < time() ) {
		skiff_verify_remember_user( $user_id );
		wc_add_notice( __( 'This verification link has expired or was replaced by a newer one. Send yourself a new link below.', 'skiff' ), 'error' );
		wp_safe_redirect( skiff_verify_sent_url() );
		exit;
	}

	skiff_mark_email_verified( $user_id );
	skiff_wc_mark_email_verified( $user_id );

	// The welcome email WooCommerce held back at sign-up.
	$emails = WC()->mailer()->get_emails();
	if ( isset( $emails['WC_Email_Customer_New_Account'] ) && 'yes' !== get_option( 'woocommerce_registration_generate_password' ) ) {
		$emails['WC_Email_Customer_New_Account']->trigger( $user_id );
	}

	if ( get_current_user_id() !== $user_id ) {
		wp_clear_auth_cookie();
		wc_set_customer_auth_cookie( $user_id );
	}
	wp_safe_redirect( skiff_registration_welcome_url() );
	exit;
}

/**
 * The "account is ready" screen (inc/auth.php), or My Account.
 *
 * @return string
 */
function skiff_registration_welcome_url() {
	$id = skiff_auth_page_id( 'register' );
	return $id ? add_query_arg( 'welcome', '1', get_permalink( $id ) ) : wc_get_page_permalink( 'myaccount' );
}

/* ─────────────────────────── Sign-in gate ─────────────────────────── */

/**
 * Unverified accounts can't sign in. Runs after WordPress has checked the password (priority 20),
 * so it never reveals anything to someone without it.
 *
 * @param WP_User|WP_Error|null $user User or error.
 * @return WP_User|WP_Error|null
 */
function skiff_verify_block_login( $user ) {
	if ( ! $user instanceof WP_User || ! skiff_user_is_unverified( $user->ID ) ) {
		return $user;
	}
	skiff_verify_remember_user( $user->ID );
	return new WP_Error(
		'skiff_email_unverified',
		sprintf(
			/* translators: %s: link to the check-inbox screen. */
			__( 'Please verify your email address first. Click the link we emailed you, or %s.', 'skiff' ),
			'<a href="' . esc_url( skiff_verify_sent_url() ) . '">' . esc_html__( 'get a new link', 'skiff' ) . '</a>'
		)
	);
}
add_filter( 'authenticate', 'skiff_verify_block_login', 30 );

/**
 * Safety net: an unverified account that is somehow signed in can't use My Account.
 */
function skiff_verify_guard_account() {
	if ( ! is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() || ! skiff_user_is_unverified( get_current_user_id() ) ) {
		return;
	}
	$user_id = get_current_user_id();
	wp_logout();
	skiff_verify_remember_user( $user_id );
	wp_safe_redirect( skiff_verify_sent_url() );
	exit;
}
add_action( 'template_redirect', 'skiff_verify_guard_account', 4 );

/**
 * A completed password reset proves the inbox too.
 *
 * @param WP_User $user User.
 */
function skiff_verify_on_password_reset( $user ) {
	if ( $user instanceof WP_User && skiff_user_is_unverified( $user->ID ) ) {
		skiff_mark_email_verified( $user->ID );
	}
}
add_action( 'password_reset', 'skiff_verify_on_password_reset' );

/* ─────────────────────────── Admin ─────────────────────────── */

/**
 * Users list: "Email" status column.
 *
 * @param array<string,string> $columns Columns.
 * @return array<string,string>
 */
function skiff_verify_users_columns( $columns ) {
	$columns['skiff_verified'] = __( 'Email verified', 'skiff' );
	return $columns;
}
add_filter( 'manage_users_columns', 'skiff_verify_users_columns' );

/**
 * Users list: "Unverified" (with a "Mark verified" link) or "Yes".
 *
 * @param string $output      Column output.
 * @param string $column_name Column.
 * @param int    $user_id     User.
 * @return string
 */
function skiff_verify_users_column( $output, $column_name, $user_id ) {
	if ( 'skiff_verified' !== $column_name ) {
		return $output;
	}
	if ( ! skiff_user_is_unverified( $user_id ) ) {
		return esc_html__( 'Yes', 'skiff' );
	}
	$output = '<strong>' . esc_html__( 'Unverified', 'skiff' ) . '</strong>';
	if ( current_user_can( 'edit_user', $user_id ) ) {
		$url     = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'skiff_verify_user',
					'user'   => (int) $user_id,
				),
				admin_url( 'users.php' )
			),
			'skiff-verify-user-' . (int) $user_id
		);
		$output .= '<br><a href="' . esc_url( $url ) . '">' . esc_html__( 'Mark verified', 'skiff' ) . '</a>';
	}
	return $output;
}
add_filter( 'manage_users_custom_column', 'skiff_verify_users_column', 10, 3 );

/**
 * Handles "Mark verified".
 */
function skiff_verify_admin_action() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked below.
	if ( ! isset( $_GET['action'], $_GET['user'] ) || 'skiff_verify_user' !== $_GET['action'] ) {
		return;
	}
	$user_id = (int) $_GET['user']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	check_admin_referer( 'skiff-verify-user-' . $user_id );
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to edit this user.', 'skiff' ) );
	}
	skiff_mark_email_verified( $user_id );
	skiff_wc_mark_email_verified( $user_id );
	wp_safe_redirect( add_query_arg( 'skiff_verified', '1', admin_url( 'users.php' ) ) );
	exit;
}
add_action( 'load-users.php', 'skiff_verify_admin_action' );

/**
 * Confirmation after "Mark verified".
 */
function skiff_verify_admin_notice() {
	global $pagenow;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
	if ( 'users.php' === $pagenow && ! empty( $_GET['skiff_verified'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Email marked as verified. The customer can sign in now.', 'skiff' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'skiff_verify_admin_notice' );
