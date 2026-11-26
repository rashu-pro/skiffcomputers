<?php
/**
 * "Account created" box on the Register page (/register/?welcome=1), shown to the newly signed-in
 * customer before the page forwards them to My Account (meta refresh from inc/auth.php).
 * Inside the auth-open / auth-close layout.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$skiff_account = wc_get_page_permalink( 'myaccount' );
?>

<div class="sk-box sk-acc-auth__box sk-acc-auth__done" role="status">
	<span class="sk-acc-auth__done-ic" aria-hidden="true"><?php echo skiff_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
	<h2 class="sk-sum-title"><?php esc_html_e( 'Your account is ready', 'skiff' ); ?></h2>
	<p><?php esc_html_e( 'Welcome to Skiff! You’re signed in, so checkout will be quicker and every order will be in one place.', 'skiff' ); ?></p>
	<p class="sk-muted sk-sm"><?php esc_html_e( 'Taking you to your account…', 'skiff' ); ?></p>
	<a class="sk-btn sk-btn--dark sk-btn--block" href="<?php echo esc_url( $skiff_account ); ?>"><?php esc_html_e( 'Go to my account', 'skiff' ); ?></a>
</div>
