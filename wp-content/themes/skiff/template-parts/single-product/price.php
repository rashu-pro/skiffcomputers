<?php
/**
 * Price: current, old and "-X%" (design: .pdp-price). For variable products
 * single-product.js swaps in the selected variation's price.
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( skiff_catalogue_mode() ) {
	return;
}

$product = $args['product'];
$html   = skiff_pdp_price_html( $product );
?>
<div class="sk-pdp-price" id="pdp-price" data-default="<?php echo esc_attr( $html ); ?>">
	<?php echo wp_kses_post( $html ); ?>
</div>
