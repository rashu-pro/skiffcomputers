<?php
/**
 * Product info column: title (the page's only H1), price, meta chips + key features, add-to-cart form (swatches,
 * quantity, stock, buttons) and the delivery box. woocommerce_single_product_summary still
 * fires at the end for structured data and plugins.
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'];
?>
<div class="sk-pdp-info summary entry-summary">
	<h1 class="sk-pdp-title product_title entry-title" id="pdp-title"><?php echo esc_html( $product->get_name() ); ?></h1>

	<?php
	get_template_part( 'template-parts/single-product/price', null, $args );
	get_template_part( 'template-parts/single-product/key-features', null, $args );
	?>

	<div class="sk-pdp-notices" id="pdp-notices" aria-live="polite"></div>

	<?php
	get_template_part( 'template-parts/single-product/add-to-cart', null, $args );
	get_template_part( 'template-parts/single-product/delivery' );

	/**
	 * Hook: woocommerce_single_product_summary (title/price/excerpt/add-to-cart/meta defaults unhooked).
	 *
	 * @hooked WC_Structured_Data::generate_product_data() - 60
	 */
	do_action( 'woocommerce_single_product_summary' );
	?>
</div>
