<?php
/**
 * Sign-in box (WooCommerce's login form: same fields, names, nonce and hooks) plus the
 * "New to Skiff? Create an account" line. Used by the Login page (template-pages/template-auth.php)
 * and woocommerce/myaccount/form-login.php. Inside the auth-open / auth-close layout.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$skiff_redirect = function_exists( 'skiff_auth_redirect_target' ) ? skiff_auth_redirect_target() : '';
$skiff_register = function_exists( 'skiff_get_register_url' ) ? skiff_get_register_url() : '';

do_action( 'woocommerce_before_customer_login_form' );
?>

<div class="sk-box sk-acc-auth__box" id="customer_login">

	<h2 class="sk-sum-title"><?php esc_html_e( 'Sign in', 'skiff' ); ?></h2>

	<form class="woocommerce-form woocommerce-form-login login" method="post" novalidate>

		<?php do_action( 'woocommerce_login_form_start' ); ?>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="username"><?php esc_html_e( 'Email or username', 'skiff' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
			<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" placeholder="<?php esc_attr_e( 'you@example.com', 'skiff' ); ?>" value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
		</p>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
			<input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
		</p>

		<?php do_action( 'woocommerce_login_form' ); ?>

		<div class="sk-acc-auth__row">
			<label class="sk-toggle-row woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
				<input class="sk-toggle-row__input woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" />
				<span class="sk-cbox" aria-hidden="true"><?php echo skiff_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
				<span><?php esc_html_e( 'Remember me', 'woocommerce' ); ?></span>
			</label>
			<a class="sk-link-btn woocommerce-LostPassword lost_password" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot password?', 'skiff' ); ?></a>
		</div>

		<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
		<?php if ( '' !== $skiff_redirect ) : ?>
			<input type="hidden" name="redirect" value="<?php echo esc_url( $skiff_redirect ); ?>" />
		<?php endif; ?>
		<button type="submit" class="woocommerce-button woocommerce-form-login__submit sk-btn sk-btn--dark sk-btn--block" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>"><?php esc_html_e( 'Sign in', 'skiff' ); ?></button>

		<?php do_action( 'woocommerce_login_form_end' ); ?>

	</form>
</div>

<?php if ( '' !== $skiff_register ) : ?>
	<p class="sk-acc-auth__switch">
		<?php esc_html_e( 'New to Skiff?', 'skiff' ); ?>
		<a href="<?php echo esc_url( $skiff_register ); ?>"><?php esc_html_e( 'Create an account', 'skiff' ); ?></a>
	</p>
<?php endif; ?>

<?php
do_action( 'woocommerce_after_customer_login_form' );
