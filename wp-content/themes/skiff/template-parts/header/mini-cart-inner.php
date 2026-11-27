<?php
/**
 * Mini cart contents: header, line items and totals (or the empty state).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cart  = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart : null;
$count = skiff_get_cart_count();
?>
<div class="sk-panel__head sk-minicart__head">
	<span class="sk-minicart__title">
		<?php esc_html_e( 'Your Cart', 'skiff' ); ?>
		<span class="sk-minicart__count">
			<?php
			/* translators: %s: number of items in the cart. */
			echo esc_html( '· ' . sprintf( _n( '%s item', '%s items', $count, 'skiff' ), number_format_i18n( $count ) ) );
			?>
		</span>
	</span>
	<button class="sk-icon-btn" type="button" data-sk-close aria-label="<?php esc_attr_e( 'Close cart', 'skiff' ); ?>">
		<?php echo skiff_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</button>
</div>

<div class="sk-minicart__body">
<?php if ( ! $cart || $cart->is_empty() ) : ?>
	<div class="sk-minicart__empty">
		<span class="sk-minicart__empty-ic"><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/icon.svg' ); ?>" width="100" height="116" alt=""></span>
		<span class="sk-display-sm"><?php esc_html_e( 'Your cart is empty', 'skiff' ); ?></span>
		<p class="sk-serif"><?php esc_html_e( 'Browse our latest computer accessories, components and gadgets — 100% branded, quality guaranteed.', 'skiff' ); ?></p>
		<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continue Shopping', 'skiff' ); ?></a>
	</div>
<?php else : ?>
	<div class="sk-minicart__list">
		<?php
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) :
			$product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			if ( ! $product || ! $product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}
			$permalink = apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
			$name      = apply_filters( 'woocommerce_cart_item_name', $product->get_name(), $cart_item, $cart_item_key );
			$thumb     = $product->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) );
			$variation = wc_get_formatted_cart_item_data( $cart_item, true );
			$img_tag   = $permalink ? 'a' : 'span';
			?>
			<div class="sk-minicart__item">
				<<?php echo esc_html( $img_tag ); ?> class="sk-minicart__img"<?php echo $permalink ? ' href="' . esc_url( $permalink ) . '" tabindex="-1" aria-hidden="true"' : ''; ?>><?php echo wp_kses_post( $thumb ); ?></<?php echo esc_html( $img_tag ); ?>>
				<div class="sk-minicart__info">
					<<?php echo esc_html( $img_tag ); ?> class="sk-minicart__name"<?php echo $permalink ? ' href="' . esc_url( $permalink ) . '"' : ''; ?>><?php echo wp_kses_post( $name ); ?></<?php echo esc_html( $img_tag ); ?>>
					<span class="sk-muted sk-sm">
						<?php
						if ( $variation ) {
							echo esc_html( preg_replace( '/\s*\n\s*/', ' · ', trim( wp_strip_all_tags( $variation ) ) ) ) . ' · ';
						}
						/* translators: %s: quantity. */
						echo esc_html( sprintf( __( 'Qty %s', 'skiff' ), number_format_i18n( $cart_item['quantity'] ) ) );
						?>
					</span>
					<span class="sk-strong"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', $cart->get_product_subtotal( $product, $cart_item['quantity'] ), $cart_item, $cart_item_key ) ); ?></span>
				</div>
				<a class="sk-icon-btn sk-icon-btn--sm" href="<?php echo esc_url( wc_get_cart_url() ); ?>" role="button" data-sk-remove="<?php echo esc_attr( $cart_item_key ); ?>" aria-label="<?php /* translators: %s: product name. */ echo esc_attr( sprintf( __( 'Remove %s from cart', 'skiff' ), wp_strip_all_tags( $product->get_name() ) ) ); ?>">
					<?php echo skiff_icon( 'delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				</a>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="sk-minicart__foot">
		<div class="sk-row-between"><span><?php esc_html_e( 'Subtotal', 'skiff' ); ?></span><b><?php echo wp_kses_post( $cart->get_cart_subtotal() ); ?></b></div>
		<span class="sk-muted sk-sm"><?php esc_html_e( 'Delivery and discounts calculated at checkout.', 'skiff' ); ?></span>
		<a class="sk-btn sk-btn--dark sk-btn--block" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Checkout', 'skiff' ); ?></a>
		<a class="sk-minicart__view" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'skiff' ); ?></a>
	</div>
<?php endif; ?>
</div>
