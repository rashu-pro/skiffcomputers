<?php
/**
 * Password strength: one rule set, enforced on the server and shown as a live meter.
 *
 * Rules (skiff_password_rules()): at least 8 characters · upper- and lowercase letters · a number
 * or symbol. Also rejected: common passwords and passwords containing the email name / username.
 *
 * - Server: registration (woocommerce_process_registration_errors), password reset
 *   (validate_password_reset), changing it in My profile (woocommerce_save_account_details_errors)
 *   and creating an account at checkout (woocommerce_after_checkout_validation). Works without JS.
 * - Browser: assets/js/password-strength.js adds a 4-step meter (Weak / Fair / Good / Strong) and
 *   the rule checklist under #reg_password, #password_1 and #account_password, and stops the
 *   register / reset / change forms from submitting a password that fails (window.skiffPassword).
 *   WooCommerce's own zxcvbn meter is dequeued where ours runs, so there's one meter.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimum length.
 */
const SKIFF_PASSWORD_MIN = 8;

/**
 * Rule labels, in checklist order (keys shared with the JS).
 *
 * @return array<string,string>
 */
function skiff_password_rules() {
	return array(
		/* translators: %d: minimum number of characters. */
		'length' => sprintf( __( 'At least %d characters', 'skiff' ), SKIFF_PASSWORD_MIN ),
		'case'   => __( 'Upper and lowercase letters', 'skiff' ),
		'number' => __( 'At least one number or symbol', 'skiff' ),
	);
}

/**
 * Passwords that pass the rules but are too easy to guess (compared lower-cased).
 *
 * @return string[]
 */
function skiff_password_common_list() {
	return (array) apply_filters(
		'skiff_password_common_list',
		array(
			'password1', 'password12', 'password123', 'password1!', 'password@1', 'password@123',
			'passw0rd', 'passw0rd1', 'p@ssw0rd', 'p@ssword1', 'qwerty123', 'qwerty1!', 'qwerty@123',
			'welcome1', 'welcome123', 'welcome@1', 'welcome@123', 'letmein1', 'iloveyou1', 'abc12345',
			'abcd1234', 'abcd@1234', 'admin123', 'admin@123', 'test1234', 'test@123', 'changeme1',
			'monkey123', 'football1', 'sunshine1', 'princess1', 'bangladesh1', 'bangladesh123',
			'bangladesh@1', 'dhaka1234', 'dhaka@123', 'chattogram1234', 'chattogram@123', 'skiff123', 'skiff@123', 'skiff1',
		)
	);
}

/**
 * What's wrong with a password ('' when it's fine).
 *
 * @param string $password Password.
 * @param string $email    Account email (optional).
 * @param string $username Username (optional).
 * @return string Message.
 */
function skiff_password_problem( $password, $email = '', $username = '' ) {
	$password = (string) $password;
	$missing  = array();
	$rules    = skiff_password_rules();

	if ( mb_strlen( $password ) < SKIFF_PASSWORD_MIN ) {
		$missing[] = $rules['length'];
	}
	if ( ! preg_match( '/\p{Lu}/u', $password ) || ! preg_match( '/\p{Ll}/u', $password ) ) {
		$missing[] = $rules['case'];
	}
	if ( ! preg_match( '/[^\p{L}]/u', $password ) ) {
		$missing[] = $rules['number'];
	}
	if ( $missing ) {
		/* translators: %s: list of missing requirements. */
		return sprintf( __( 'Please choose a stronger password. It needs: %s.', 'skiff' ), mb_strtolower( implode( ', ', $missing ) ) );
	}

	$lower = mb_strtolower( $password );
	if ( in_array( $lower, skiff_password_common_list(), true ) ) {
		return __( 'That password is too common and easy to guess. Please choose a different one.', 'skiff' );
	}

	$names = array( (string) strstr( (string) $email, '@', true ), (string) $username );
	foreach ( $names as $name ) {
		$name = mb_strtolower( trim( $name ) );
		if ( mb_strlen( $name ) >= 4 && false !== mb_strpos( $lower, $name ) ) {
			return __( 'Please don’t use your email name or username in your password.', 'skiff' );
		}
	}
	return '';
}

/* ─────────────────────────── Server checks ─────────────────────────── */

/**
 * Register page.
 *
 * @param WP_Error $errors   Errors.
 * @param string   $username Username.
 * @param string   $password Password.
 * @param string   $email    Email.
 * @return WP_Error
 */
function skiff_password_check_registration( $errors, $username, $password, $email ) {
	// WooCommerce generates the password itself when this option is on.
	if ( 'yes' === get_option( 'woocommerce_registration_generate_password' ) ) {
		return $errors;
	}
	$problem = skiff_password_problem( $password, $email, $username );
	if ( '' !== $problem ) {
		$errors->add( 'skiff_weak_password', $problem );
	}
	return $errors;
}
add_filter( 'woocommerce_process_registration_errors', 'skiff_password_check_registration', 10, 4 );

/**
 * Lost-password reset form.
 *
 * @param WP_Error         $errors Errors.
 * @param WP_User|WP_Error $user   User.
 */
function skiff_password_check_reset( $errors, $user ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the reset nonce.
	$password = isset( $_POST['password_1'] ) ? (string) wp_unslash( $_POST['password_1'] ) : ( isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- passwords are not sanitised.
	if ( '' === $password || ! $user instanceof WP_User ) {
		return;
	}
	$problem = skiff_password_problem( $password, $user->user_email, $user->user_login );
	if ( '' !== $problem ) {
		$errors->add( 'skiff_weak_password', $problem );
	}
}
add_action( 'validate_password_reset', 'skiff_password_check_reset', 10, 2 );

/**
 * My profile: only when a new password is being set.
 *
 * @param WP_Error $errors Errors.
 * @param stdClass $user   User being saved.
 */
function skiff_password_check_account( $errors, $user ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the save-account nonce.
	$password = isset( $_POST['password_1'] ) ? (string) wp_unslash( $_POST['password_1'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passwords are not sanitised.
	if ( '' === $password ) {
		return;
	}
	$account = get_userdata( (int) $user->ID );
	$email   = isset( $user->user_email ) ? $user->user_email : ( $account ? $account->user_email : '' );
	$problem = skiff_password_problem( $password, $email, $account ? $account->user_login : '' );
	if ( '' !== $problem ) {
		$errors->add( 'skiff_weak_password', $problem );
	}
}
add_action( 'woocommerce_save_account_details_errors', 'skiff_password_check_account', 10, 2 );

/**
 * Checkout: "Create an account?" with a chosen password.
 *
 * @param array<string,mixed> $data   Posted data.
 * @param WP_Error            $errors Errors.
 */
function skiff_password_check_checkout( $data, $errors ) {
	if ( empty( $data['createaccount'] ) || empty( $data['account_password'] ) ) {
		return;
	}
	$problem = skiff_password_problem( (string) $data['account_password'], isset( $data['billing_email'] ) ? (string) $data['billing_email'] : '', isset( $data['account_username'] ) ? (string) $data['account_username'] : '' );
	if ( '' !== $problem ) {
		$errors->add( 'account_password_validation', $problem, array( 'id' => 'account_password' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'skiff_password_check_checkout', 20, 2 );

/* ─────────────────────────── Meter ─────────────────────────── */

/**
 * Whether this request shows a password field the meter should attach to.
 *
 * @return bool
 */
function skiff_password_meter_needed() {
	if ( function_exists( 'skiff_is_auth_page' ) && skiff_is_auth_page() && 'register' === skiff_auth_current_view() ) {
		return true;
	}
	if ( ! function_exists( 'is_account_page' ) ) {
		return false;
	}
	if ( is_account_page() && ( is_wc_endpoint_url( 'edit-account' ) || is_wc_endpoint_url( 'lost-password' ) ) ) {
		return true;
	}
	return is_checkout() && ! is_user_logged_in() && 'no' === get_option( 'woocommerce_registration_generate_password' );
}

/**
 * Data for assets/js/password-strength.js.
 *
 * @return array<string,mixed>
 */
function skiff_password_script_data() {
	$user = wp_get_current_user();
	return array(
		'min'    => SKIFF_PASSWORD_MIN,
		'rules'  => skiff_password_rules(),
		'common' => skiff_password_common_list(),
		'names'  => $user->exists() ? array_values( array_filter( array( (string) strstr( $user->user_email, '@', true ), $user->user_login ) ) ) : array(),
		'i18n'   => array(
			'levels'  => array(
				__( 'Too weak', 'skiff' ),
				__( 'Weak', 'skiff' ),
				__( 'Fair', 'skiff' ),
				__( 'Good', 'skiff' ),
				__( 'Strong', 'skiff' ),
			),
			'label'   => __( 'Password strength', 'skiff' ),
			'weak'    => __( 'Please choose a stronger password, tick off every item below.', 'skiff' ),
			'common'  => __( 'That password is too common and easy to guess. Please choose a different one.', 'skiff' ),
			'name'    => __( 'Please don’t use your email name or username in your password.', 'skiff' ),
		),
	);
}

/**
 * One meter: ours replaces WooCommerce's zxcvbn meter where it runs.
 */
function skiff_password_dequeue_wc_meter() {
	if ( skiff_password_meter_needed() ) {
		wp_dequeue_script( 'wc-password-strength-meter' );
	}
}
add_action( 'wp_enqueue_scripts', 'skiff_password_dequeue_wc_meter', 30 );
