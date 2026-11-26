<?php
/**
 * Site footer — replaces Storefront's footer.php.
 *
 * Closes #content and #page, then outputs the footer, the slide-out drawers,
 * the mobile tab bar and the toast. Markup follows the Skiff design prototype.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

		</div><!-- .col-full -->
	</div><!-- #content -->

	<?php do_action( 'storefront_before_footer' ); ?>

	<?php get_template_part( 'template-parts/footer/newsletter' ); ?>

	<?php get_template_part( 'template-parts/footer/footer' ); ?>

	<?php do_action( 'storefront_after_footer' ); ?>

</div><!-- #page -->

<?php
get_template_part( 'template-parts/header/drawer' );
get_template_part( 'template-parts/header/mini-cart' );
get_template_part( 'template-parts/header/tab-bar' );
get_template_part( 'template-parts/header/float-cart' );
?>

<div class="sk-toast" id="sk-toast" role="status" aria-live="polite"></div>

<?php wp_footer(); ?>

</body>
</html>
