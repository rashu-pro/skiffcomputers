<?php
/**
 * "You may also need": in-stock products under ৳1,000 that aren't in the cart (card template,
 * horizontal row). Adding one triggers added_to_cart; cart.js then refreshes the whole cart.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$addons = skiff_cart_addons();
if ( ! $addons ) {
	return;
}
skiff_enqueue_product_card_assets();
?>
<section class="sk-wrap sk-sec" aria-labelledby="addons-title">
	<div class="sk-sec-head">
		<h2 id="addons-title"><?php esc_html_e( 'You may also need', 'skiff' ); ?></h2>
		<span class="sk-hair"></span>
		<?php /* translators: %s: price. */ ?>
		<span class="sk-muted sk-sm"><?php echo esc_html( sprintf( __( 'Under %s', 'skiff' ), skiff_price_label( (float) apply_filters( 'skiff_cart_addon_max_price', 1000 ) ) ) ); ?></span>
	</div>
	<div class="sk-row-scroll" id="addons">
		<?php
		foreach ( $addons as $addon ) {
			skiff_product_card( $addon );
		}
		?>
	</div>
</section>
