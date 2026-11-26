<?php
/**
 * Cart line (design: .line): image, name, line total, "Colour: X · ৳price each",
 * quantity stepper around WooCommerce's real cart[key][qty] input and Remove (real nonce link).
 *
 * Args: key (cart item key), item (cart item array), product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$key        = $args['key'];
$cart_item  = $args['item'];
$_product   = $args['product'];
$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $key );
$plain_name = wp_strip_all_tags( $_product->get_name() );
$name       = apply_filters( 'woocommerce_cart_item_name', skiff_cart_item_display_name( $_product ), $cart_item, $key );
$permalink  = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $key );
$thumbnail  = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail', array( 'alt' => $plain_name ) ), $cart_item, $key );
$meta       = skiff_cart_item_meta_text( $cart_item );
$qty        = (int) $cart_item['quantity'];

// Quantity: WooCommerce's own input (min 0 removes the line), wrapped in the design's stepper.
if ( $_product->is_sold_individually() ) {
	$min_qty  = 1;
	$max_qty  = 1;
	$qty_html = sprintf( '<span class="sk-qty-fixed">1</span><input type="hidden" name="cart[%s][qty]" value="1">', esc_attr( $key ) );
} else {
	$min_qty  = 0;
	$max_qty  = $_product->get_max_purchase_quantity();
	$qty_html = woocommerce_quantity_input(
		array(
			'input_name'   => "cart[{$key}][qty]",
			'input_value'  => $qty,
			'max_value'    => $max_qty,
			'min_value'    => $min_qty,
			'product_name' => $plain_name,
		),
		$_product,
		false
	);
}
$qty_html = apply_filters( 'woocommerce_cart_item_quantity', $qty_html, $key, $cart_item );

$remove_url  = wc_get_cart_remove_url( $key );
$remove_html = apply_filters(
	'woocommerce_cart_item_remove_link',
	sprintf(
		'<a role="button" href="%1$s" class="sk-text-btn sk-cart-remove" aria-label="%2$s" data-product_id="%3$s" data-product_sku="%4$s" data-cart-remove>%5$s%6$s</a>',
		esc_url( $remove_url ),
		/* translators: %s: product name. */
		esc_attr( sprintf( __( 'Remove %s from cart', 'skiff' ), $plain_name ) ),
		esc_attr( $product_id ),
		esc_attr( $_product->get_sku() ),
		skiff_icon( 'delete' ),
		esc_html__( 'Remove', 'skiff' )
	),
	$key
);
?>
<div class="sk-line woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $key ) ); ?>" data-cart-key="<?php echo esc_attr( $key ); ?>">
	<?php if ( $permalink ) : ?>
		<a class="sk-line__img" href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup (filtered). ?></a>
	<?php else : ?>
		<span class="sk-line__img"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
	<?php endif; ?>

	<div class="sk-line__info">
		<div class="sk-row-between sk-row-between--top">
			<?php if ( $permalink ) : ?>
				<a class="sk-line__name" href="<?php echo esc_url( $permalink ); ?>"><?php echo wp_kses_post( $name ); ?></a>
			<?php else : ?>
				<span class="sk-line__name"><?php echo wp_kses_post( $name ); ?></span>
			<?php endif; ?>
			<span class="sk-strong sk-nowrap sk-line__total">
				<?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', skiff_money( skiff_cart_display_price( $_product, $qty ) ), $cart_item, $key ) ); ?>
			</span>
		</div>

		<?php do_action( 'woocommerce_after_cart_item_name', $cart_item, $key ); ?>

		<span class="sk-muted sk-sm">
			<?php
			if ( '' !== $meta ) {
				echo esc_html( $meta ) . ' · ';
			}
			/* translators: %s: unit price. */
			echo wp_kses_post( sprintf( __( '%s each', 'skiff' ), apply_filters( 'woocommerce_cart_item_price', skiff_money( skiff_cart_display_price( $_product ) ), $cart_item, $key ) ) );
			?>
		</span>

		<?php if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $qty ) ) : ?>
			<span class="sk-muted sk-xs backorder_notification"><?php esc_html_e( 'Available on backorder', 'skiff' ); ?></span>
		<?php endif; ?>

		<div class="sk-line__actions">
			<?php if ( $_product->is_sold_individually() ) : ?>
				<div class="sk-stepper sk-stepper--sm sk-stepper--fixed"><?php echo $qty_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above / WooCommerce quantity input. ?></div>
			<?php else : ?>
				<div class="sk-stepper sk-stepper--sm" data-cart-stepper>
					<?php /* translators: %s: product name. */ ?>
					<button type="button" data-qty-step="-1" aria-label="<?php echo esc_attr( sprintf( __( 'Decrease quantity of %s', 'skiff' ), $plain_name ) ); ?>"><?php echo skiff_icon( 'remove' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></button>
					<?php echo $qty_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce quantity input (filtered). ?>
					<?php /* translators: %s: product name. */ ?>
					<button type="button" data-qty-step="1" aria-label="<?php echo esc_attr( sprintf( __( 'Increase quantity of %s', 'skiff' ), $plain_name ) ); ?>"><?php echo skiff_icon( 'add' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></button>
				</div>
			<?php endif; ?>

			<?php echo $remove_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above (filtered like WooCommerce's remove link). ?>
		</div>
	</div>
</div>
