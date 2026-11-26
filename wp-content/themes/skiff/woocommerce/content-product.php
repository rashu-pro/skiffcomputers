<?php
/**
 * The template for displaying product content within loops
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-product.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: every product in a loop renders the shared card (template-parts/product/card.php).
 * Inside the listing grid (loop prop "skiff_grid") the card is printed as-is; in other
 * WooCommerce loops (related products, shortcodes) it is wrapped in the <li> those <ul>s expect.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Check if the product is a valid WooCommerce product and ensure its visibility before proceeding.
if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}

// Card behaviour (AJAX add to cart). Footer scripts, so enqueueing here is still in time.
skiff_enqueue_product_card_assets();

if ( wc_get_loop_prop( 'skiff_grid' ) ) {
	skiff_product_card( $product );
	return;
}
?>
<li <?php wc_product_class( 'sk-loop-item', $product ); ?>>
	<?php skiff_product_card( $product ); ?>
</li>
