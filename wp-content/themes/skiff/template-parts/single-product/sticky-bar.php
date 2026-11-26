<?php
/**
 * Sticky mobile buy bar: price + Add to Cart + Buy Now. single-product.js shows it once the
 * main buy buttons scroll out of view; its buttons press the main form's buttons, so the
 * same variation and quantity are used. Hidden without JS (the main form is enough).
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'];
if ( ! $product->is_type( array( 'simple', 'variable' ) ) ) {
	return;
}
if ( skiff_catalogue_mode() ) {
	?>
	<div class="sk-pdp-bar sk-pdp-bar--contact sk-only-m" id="pdp-bar" data-pdp-bar hidden>
		<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( skiff_product_contact_url( $product ) ); ?>">
			<?php echo skiff_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			<span><?php esc_html_e( 'Contact Us', 'skiff' ); ?></span>
		</a>
	</div>
	<?php
	return;
}
$in_stock = $product->is_in_stock() && ( $product->is_purchasable() || $product->is_type( 'variable' ) );
?>
<div class="sk-pdp-bar sk-only-m" id="pdp-bar" data-pdp-bar hidden>
	<div class="sk-pdp-bar__p" id="pdp-bar-price"><?php echo wp_kses_post( skiff_pdp_price_html( $product, 'bar' ) ); ?></div>
	<button class="sk-btn sk-btn--outline" type="button" data-pdp-add<?php disabled( ! $in_stock ); ?>><?php esc_html_e( 'Add to Cart', 'skiff' ); ?></button>
	<button class="sk-btn sk-btn--red" type="button" data-pdp-buy<?php disabled( ! $in_stock ); ?>><?php esc_html_e( 'Buy Now', 'skiff' ); ?></button>
</div>
