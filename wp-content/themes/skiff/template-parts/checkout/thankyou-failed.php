<?php
/**
 * Failed / cancelled payment (replaces WooCommerce's failed notice): brand-styled message,
 * "Try again" (the order's pay page, while it can still be paid) and Back to bag.
 * The gateway thank-you hooks still fire below it.
 *
 * Args: order (WC_Order).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order     = $args['order'];
$can_retry = $order->needs_payment();
$message   = $order->has_status( 'cancelled' )
	? __( 'This order was cancelled before the payment went through, so nothing is on its way yet.', 'skiff' )
	: __( 'Your order is saved, but the payment didn’t go through. You can try again — your items are held on this order.', 'skiff' );
$message   = apply_filters( 'woocommerce_thankyou_order_failed_text', $message, $order );
?>
<section class="sk-wrap sk-empty sk-oc-failed" role="alert">
	<span class="sk-empty-ic sk-empty-ic--lg"><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/icon.svg' ); ?>" width="60" height="70" alt=""></span>
	<span class="sk-tagline"><?php esc_html_e( 'SKIFF COMPUTERS', 'skiff' ); ?></span>
	<h1 class="sk-empty__title"><?php esc_html_e( 'Payment not completed', 'skiff' ); ?></h1>
	<p><?php echo wp_kses_post( is_string( $message ) ? $message : '' ); ?></p>
	<span class="sk-oc-no"><?php esc_html_e( 'Order', 'skiff' ); ?> <b>#<?php echo esc_html( $order->get_order_number() ); ?></b></span>
	<div class="sk-oc-actions">
		<?php if ( $can_retry ) : ?>
			<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>">
				<?php esc_html_e( 'Try again', 'skiff' ); ?>
				<?php echo skiff_icon( 'arrow_forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</a>
		<?php endif; ?>
		<a class="sk-btn sk-btn--outline" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
			<?php echo skiff_icon( 'arrow_back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			<?php esc_html_e( 'Back to cart', 'skiff' ); ?>
		</a>
	</div>
	<div class="sk-oc-gateway">
		<?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
		<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
	</div>
</section>
