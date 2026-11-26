<?php
/**
 * Add-to-cart form: (variations) · quantity stepper + stock line · Add to Cart / Buy Now.
 *
 * A real WooCommerce form, so it works without JS (POST add-to-cart; "Buy Now" posts
 * skiff_buy_now=1 and is redirected to checkout). Variable products use WooCommerce's
 * variations_form markup so wc-add-to-cart-variation.js resolves the variation_id.
 * single-product.js submits Add to Cart by AJAX and opens the mini cart.
 * Other product types (grouped, external) fall back to WooCommerce's own form.
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'];

// Catalogue mode (inc/catalogue-mode.php): stock line + "Contact Us" instead of the buy form.
if ( skiff_catalogue_mode() ) {
	$stock = skiff_pdp_stock( $product );
	?>
	<div class="sk-qty-row">
		<span class="sk-pdp-stock sk-pdp-stock--<?php echo esc_attr( $stock['state'] ); ?>"><?php echo esc_html( $stock['text'] ); ?></span>
	</div>
	<div class="sk-buy-row sk-buy-row--contact" id="pdp-buy-row">
		<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( skiff_product_contact_url( $product ) ); ?>">
			<?php echo skiff_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			<span><?php esc_html_e( 'Contact Us', 'skiff' ); ?></span>
		</a>
	</div>
	<?php
	return;
}

if ( ! $product->is_type( array( 'simple', 'variable' ) ) ) {
	woocommerce_template_single_add_to_cart();
	return;
}

$is_variable = $product->is_type( 'variable' );
$variations  = $is_variable ? $product->get_available_variations() : array();
$in_stock    = $is_variable ? ( $product->is_in_stock() && $variations ) : ( $product->is_in_stock() && $product->is_purchasable() );
$stock       = skiff_pdp_stock( $product );
$max_qty     = $is_variable ? 20 : skiff_pdp_max_qty( $product );
$min_qty     = max( 1, (int) $product->get_min_purchase_quantity() );
$form_class  = 'cart sk-buy-form' . ( $is_variable ? ' variations_form' : '' );
$btn_extra   = $is_variable ? ' single_add_to_cart_button' : '';

if ( $is_variable ) {
	wp_enqueue_script( 'wc-add-to-cart-variation' );
}

do_action( 'woocommerce_before_add_to_cart_form' );
?>
<form
	class="<?php echo esc_attr( $form_class ); ?>"
	action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>"
	method="post"
	enctype="multipart/form-data"
	data-sk-buy-form
	data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
	data-type="<?php echo esc_attr( $product->get_type() ); ?>"
	<?php if ( $is_variable ) : ?>
		data-product_variations="<?php echo esc_attr( wc_esc_json( wp_json_encode( $variations ) ) ); ?>"
	<?php endif; ?>
>
	<?php
	if ( $is_variable ) {
		get_template_part(
			'template-parts/single-product/variations',
			null,
			array(
				'product'    => $product,
				'variations' => $variations,
			)
		);
	}
	?>

	<?php if ( $is_variable ) : ?>
	<div class="single_variation_wrap">
		<div class="woocommerce-variation single_variation" hidden></div>
		<div class="woocommerce-variation-add-to-cart variations_button">
	<?php endif; ?>

		<div class="sk-qty-row">
			<?php do_action( 'woocommerce_before_add_to_cart_quantity' ); ?>
			<div class="sk-stepper quantity">
				<button type="button" data-qty-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'skiff' ); ?>"<?php disabled( ! $in_stock ); ?>>
					<?php echo skiff_icon( 'remove' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				</button>
				<label class="screen-reader-text" for="pdp-qty"><?php esc_html_e( 'Quantity', 'skiff' ); ?></label>
				<input type="number" id="pdp-qty" class="input-text qty text" name="quantity" value="<?php echo esc_attr( $min_qty ); ?>" min="<?php echo esc_attr( $min_qty ); ?>" max="<?php echo esc_attr( $max_qty ); ?>" step="1" inputmode="numeric" autocomplete="off"<?php disabled( ! $in_stock ); ?>>
				<button type="button" data-qty-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'skiff' ); ?>"<?php disabled( ! $in_stock ); ?>>
					<?php echo skiff_icon( 'add' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				</button>
			</div>
			<span class="sk-pdp-stock sk-pdp-stock--<?php echo esc_attr( $stock['state'] ); ?>" id="pdp-stock" data-default="<?php echo esc_attr( $stock['text'] ); ?>" data-default-state="<?php echo esc_attr( $stock['state'] ); ?>"><?php echo esc_html( $stock['text'] ); ?></span>
			<?php do_action( 'woocommerce_after_add_to_cart_quantity' ); ?>
		</div>

		<div class="sk-buy-row" id="pdp-buy-row">
			<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
			<button type="submit" class="sk-btn sk-btn--outline single_add_to_cart_button" data-pdp-add-main<?php disabled( ! $in_stock ); ?>>
				<?php echo skiff_icon( 'add_shopping_cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<span><?php esc_html_e( 'Add to Cart', 'skiff' ); ?></span>
			</button>
			<button type="submit" name="skiff_buy_now" value="1" class="sk-btn sk-btn--red<?php echo esc_attr( $btn_extra ); ?>" data-pdp-buy-main<?php disabled( ! $in_stock ); ?>>
				<?php esc_html_e( 'Buy Now', 'skiff' ); ?>
			</button>
			<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
		</div>

		<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>">
		<?php if ( $is_variable ) : ?>
			<input type="hidden" name="product_id" value="<?php echo esc_attr( $product->get_id() ); ?>">
			<input type="hidden" name="variation_id" class="variation_id" value="0">
		<?php endif; ?>

	<?php if ( $is_variable ) : ?>
		</div>
	</div>
	<?php endif; ?>
</form>
<?php
do_action( 'woocommerce_after_add_to_cart_form' );
