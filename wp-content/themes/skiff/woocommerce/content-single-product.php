<?php
/**
 * The template for displaying product content in the single-product.php template
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-single-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: rebuilt to the design's layout. The standard hooks still fire (their default
 * callbacks are unhooked in inc/single-product.php), so structured data and plugins work.
 * Parts: template-parts/single-product/*.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

/**
 * Hook: woocommerce_before_single_product.
 *
 * @hooked woocommerce_output_all_notices - 10
 */
do_action( 'woocommerce_before_single_product' );

if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_password_form() returns WordPress-generated form markup.
	return;
}

$skiff_args = array( 'product' => $product );
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'sk-pdp-product', $product ); ?>>

	<section class="sk-wrap sk-pdp-top">
		<?php get_template_part( 'template-parts/shop/breadcrumb', null, array( 'crumbs' => skiff_pdp_crumbs( $product ) ) ); ?>

		<div class="sk-pdp">
			<?php
			/**
			 * Hook: woocommerce_before_single_product_summary (default sale flash + images are unhooked).
			 */
			do_action( 'woocommerce_before_single_product_summary' );

			get_template_part( 'template-parts/single-product/gallery', null, $skiff_args );
			get_template_part( 'template-parts/single-product/summary', null, $skiff_args );
			?>
		</div>
	</section>

	<?php
	/**
	 * Hook: woocommerce_after_single_product_summary (default tabs, upsells and related are unhooked).
	 */
	do_action( 'woocommerce_after_single_product_summary' );

	get_template_part( 'template-parts/single-product/tabs', null, $skiff_args );
	get_template_part( 'template-parts/single-product/reviews', null, $skiff_args );
	get_template_part( 'template-parts/single-product/related', null, $skiff_args );
	?>
	<div class="sk-page-end"></div>
</div>

<?php
get_template_part( 'template-parts/single-product/sticky-bar', null, $skiff_args );

do_action( 'woocommerce_after_single_product' );
