<?php
/**
 * "Check your inbox" box on the Register page (/register/?verify=sent): shown after signing up and
 * when an unverified account tries to sign in. Resend button (throttled) when we know which account
 * it is (WooCommerce session). Handlers: inc/email-verification.php. Inside auth-open / auth-close.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$skiff_user_id = skiff_verify_session_user();
$skiff_user    = $skiff_user_id ? get_userdata( $skiff_user_id ) : null;
$skiff_masked  = $skiff_user ? skiff_mask_email( $skiff_user->user_email ) : '';

woocommerce_output_all_notices();
?>

<div class="sk-box sk-acc-auth__box sk-acc-auth__done" role="status">
	<span class="sk-acc-auth__done-ic" aria-hidden="true"><?php echo skiff_icon( 'mark_email_unread' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
	<h2 class="sk-sum-title"><?php esc_html_e( 'Check your inbox', 'skiff' ); ?></h2>
	<p>
		<?php
		if ( '' !== $skiff_masked ) {
			/* translators: %s: masked email address. */
			printf( esc_html__( 'We’ve sent a verification link to %s. Click it to activate your account.', 'skiff' ), '<strong>' . esc_html( $skiff_masked ) . '</strong>' );
		} else {
			esc_html_e( 'We’ve sent you a verification link. Click it to activate your account.', 'skiff' );
		}
		?>
	</p>
	<p class="sk-muted sk-sm"><?php esc_html_e( 'It can take a minute to arrive. Not there? Check your spam or promotions folder.', 'skiff' ); ?></p>

	<?php if ( $skiff_user_id ) : ?>
		<form method="post" class="sk-acc-auth__resend">
			<?php wp_nonce_field( 'skiff-resend-verify', 'skiff-resend-verify-nonce' ); ?>
			<?php esc_html_e( 'Didn’t receive the link?', 'skiff' ); ?>
			<button type="submit" class="sk-acc-auth__resend-btn" name="skiff_resend_verify" value="1"><?php esc_html_e( 'Send a new link', 'skiff' ); ?></button>
		</form>
	<?php endif; ?>
</div>

<p class="sk-acc-auth__switch">
	<?php esc_html_e( 'Already verified?', 'skiff' ); ?>
	<a href="<?php echo esc_url( skiff_get_login_url() ); ?>"><?php esc_html_e( 'Sign in', 'skiff' ); ?></a>
</p>
