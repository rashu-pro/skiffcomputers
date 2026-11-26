<?php
/**
 * "You may also like": related products (same category first) as cards in a horizontal row.
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$related = skiff_pdp_related_products( $args['product'] );
if ( ! $related ) {
	return;
}
?>
<section class="sk-wrap sk-sec" aria-labelledby="related-title">
	<div class="sk-sec-head">
		<h2 id="related-title"><?php esc_html_e( 'You may also like', 'skiff' ); ?></h2>
		<span class="sk-hair"></span>
	</div>
	<div class="sk-row-scroll" id="related">
		<?php
		foreach ( $related as $item ) {
			skiff_product_card( $item );
		}
		?>
	</div>
</section>
