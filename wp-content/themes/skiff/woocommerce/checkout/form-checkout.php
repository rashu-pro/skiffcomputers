<?php
/**
 * Checkout Form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-checkout.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: rebuilt to the design (designs/checkout.html): page head + steps, then a two-column
 * form. Main column: sections 1–2 (woocommerce_checkout_billing → template-parts/checkout/details),
 * 3 Payment (template-parts/checkout/payment → checkout/payment.php) and 4 gift wrapping + note
 * (woocommerce_checkout_shipping → template-parts/checkout/extras). Sidebar: "Your Order" with
 * #order_review (checkout/review-order.php, incl. Place Order), terms line and Back to bag.
 * All core hooks are kept; see inc/checkout.php for what is (un)hooked.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sk-checkout" id="sk-checkout">
	<section class="sk-wrap sk-co-top">
		<?php get_template_part( 'template-parts/checkout/head' ); ?>

		<?php do_action( 'woocommerce_before_checkout_form', $checkout ); ?>

		<?php
		// If checkout registration is disabled and not logged in, the user cannot checkout.
		if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) :
			?>
			<p class="sk-co-login-required"><?php echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) ); ?></p>
		<?php else : ?>

			<form name="checkout" method="post" class="checkout woocommerce-checkout sk-co-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr__( 'Checkout', 'woocommerce' ); ?>" novalidate>
				<div class="sk-two-col">
					<div class="sk-col-main">
						<?php if ( $checkout->get_checkout_fields() ) : ?>

							<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

							<div class="sk-co-details" id="customer_details">
								<?php do_action( 'woocommerce_checkout_billing' ); ?>

								<?php get_template_part( 'template-parts/checkout/payment' ); ?>

								<?php do_action( 'woocommerce_checkout_shipping' ); ?>
							</div>

							<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

						<?php else : ?>

							<?php get_template_part( 'template-parts/checkout/payment' ); ?>

						<?php endif; ?>
					</div>

					<aside class="sk-col-side">
						<div class="sk-box sk-sum sk-co-sum">
							<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>

							<h2 class="sk-sum-title" id="order_review_heading"><?php esc_html_e( 'Your Order', 'skiff' ); ?></h2>

							<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

							<div id="order_review" class="woocommerce-checkout-review-order">
								<?php do_action( 'woocommerce_checkout_order_review' ); ?>
							</div>

							<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

							<?php get_template_part( 'template-parts/checkout/terms' ); ?>

							<a class="sk-text-btn sk-co-back" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
								<?php echo skiff_icon( 'arrow_back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
								<?php esc_html_e( 'Back to cart', 'skiff' ); ?>
							</a>
						</div>
					</aside>
				</div>
			</form>

		<?php endif; ?>

		<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
	</section>
	<div class="sk-page-end"></div>
</div>
