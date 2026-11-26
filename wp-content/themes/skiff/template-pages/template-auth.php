<?php
/**
 * Template Name: Skiff Auth Page
 *
 * Sign in (Login page) or Create account (Register page): the centred logged-out account layout
 * with one WooCommerce form. Which form shows is decided by inc/auth.php (the page saved as the
 * Register page gets the register form; any other page with this template gets sign in).
 * Redirects, noindex and no-cache: inc/auth.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$skiff_view = skiff_auth_current_view();
?>
<main id="main" class="site-main sk-auth">
	<div class="woocommerce">
		<?php
		get_template_part( 'template-parts/account/auth-open' );
		if ( skiff_auth_is_welcome() ) {
			get_template_part( 'template-parts/account/register-success' );
		} elseif ( function_exists( 'skiff_auth_is_verify_sent' ) && skiff_auth_is_verify_sent() ) {
			get_template_part( 'template-parts/account/verify-sent' );
		} else {
			get_template_part( 'template-parts/account/' . ( 'register' === $skiff_view ? 'register' : 'login' ) . '-form' );
		}
		skiff_account_auth_close();
		?>
	</div>
</main>
<?php
get_footer();
