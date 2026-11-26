<?php
/**
 * Checkout page head (design): "Checkout", "Secure checkout" and the steps bar
 * (Bag › Details & payment › Confirmation). Bag links to the cart.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sk-page-head">
	<h1><?php esc_html_e( 'Checkout', 'skiff' ); ?></h1>
	<span class="sk-secure"><?php echo skiff_icon( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?><?php esc_html_e( 'Secure checkout', 'skiff' ); ?></span>
</div>
<nav class="sk-steps" aria-label="<?php esc_attr_e( 'Checkout steps', 'skiff' ); ?>">
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'skiff' ); ?></a>
	<i class="is-done" aria-hidden="true"></i>
	<span class="is-on" aria-current="step"><?php esc_html_e( 'Details & payment', 'skiff' ); ?></span>
	<i aria-hidden="true"></i>
	<span><?php esc_html_e( 'Confirmation', 'skiff' ); ?></span>
</nav>
