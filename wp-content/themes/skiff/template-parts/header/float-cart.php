<?php
/**
 * Floating cart pill (bottom-right, desktop/tablet; phones use the tab bar). Opens the mini cart
 * drawer like the header cart; count and total refresh through the cart fragments
 * (inc/cart-drawer.php).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wc_get_cart_url' ) || is_cart() || is_checkout() ) {
	return;
}
?>
<a class="sk-float-cart sk-only-d" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-sk-open="minicart" aria-controls="mini-cart" aria-haspopup="dialog" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open cart', 'skiff' ); ?>">
	<span class="sk-float-cart__ic">
		<?php echo skiff_icon( 'shopping_cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		<?php echo skiff_get_cart_count_badge( 'float' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</span>
	<span class="sk-float-cart__txt">
		<small><?php esc_html_e( 'My Cart', 'skiff' ); ?></small>
		<?php echo skiff_get_cart_total_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</span>
</a>
