<?php
/**
 * Cart totals
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-totals.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: the design's Order Summary (template-parts/cart/summary.php). It sits inside the
 * cart form, so the coupon field posts with it. All amounts come from WC()->cart.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.3.6
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="cart_totals sk-box sk-sum <?php echo ( WC()->customer->has_calculated_shipping() ) ? 'calculated_shipping' : ''; ?>">

	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<?php get_template_part( 'template-parts/cart/summary' ); ?>

	<div class="wc-proceed-to-checkout">
		<?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
	</div>

	<span class="sk-sum-note">
		<?php echo skiff_icon( 'payments' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		<?php esc_html_e( 'Cash on Delivery available', 'skiff' ); ?>
	</span>
	<div class="sk-pay-chips">
		<?php foreach ( skiff_cart_payment_chips() as $chip ) : ?>
			<span><?php echo esc_html( $chip ); ?></span>
		<?php endforeach; ?>
	</div>

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>

</div>
