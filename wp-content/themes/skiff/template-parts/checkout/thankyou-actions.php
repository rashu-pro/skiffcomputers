<?php
/**
 * Confirmation buttons: Continue Shopping (shop) and Track Order (My Account order view for the
 * logged-in customer, the order-tracking page for guests; hidden when neither exists).
 *
 * Args: order (WC_Order).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$track = skiff_order_track_url( $args['order'] );
?>
<div class="sk-oc-actions">
	<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Continue Shopping', 'skiff' ); ?></a>
	<?php if ( $track ) : ?>
		<a class="sk-btn sk-btn--outline" href="<?php echo esc_url( $track ); ?>">
			<?php echo skiff_icon( 'local_shipping' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			<?php esc_html_e( 'Track Order', 'skiff' ); ?>
		</a>
	<?php endif; ?>
</div>
