<?php
/**
 * My Account page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-account.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: two-column layout — the account navigation (sidebar with greeting on desktop, chips on
 * mobile) and the endpoint content with its heading as the page h1 (the dashboard prints its own).
 * Hooks unchanged; see inc/account.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined( 'ABSPATH' ) || exit;

$skiff_title = skiff_account_content_title();
?>
<div class="sk-account" id="sk-account">
	<section class="sk-wrap sk-acc-top">
		<div class="sk-acc">
			<?php
			/**
			 * My Account navigation.
			 *
			 * @since 2.6.0
			 */
			do_action( 'woocommerce_account_navigation' );
			?>

			<div class="woocommerce-MyAccount-content sk-acc__main">
				<?php if ( '' !== $skiff_title ) : ?>
					<h1 class="sk-acc__title"><?php echo esc_html( $skiff_title ); ?></h1>
				<?php endif; ?>
				<?php
					/**
					 * My Account content.
					 *
					 * @since 2.6.0
					 */
					do_action( 'woocommerce_account_content' );
				?>
			</div>
		</div>
	</section>
	<div class="sk-page-end"></div>
</div>
