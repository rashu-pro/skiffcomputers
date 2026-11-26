<?php
/**
 * Review order table
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/review-order.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: the design's "Your Order" summary (designs/checkout.html): item list, Subtotal /
 * Discount / Gift wrapping / Delivery rows, Total and the Place Order button. It stays the
 * .woocommerce-checkout-review-order-table fragment, so update_order_review refreshes it; the
 * Place Order block (terms hooks, submit hooks, button, checkout nonce) lives here rather than
 * in payment.php because the design puts it in the sidebar. Amounts: inc/checkout.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="shop_table woocommerce-checkout-review-order-table sk-co-review">
	<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>

	<?php get_template_part( 'template-parts/checkout/summary-items', null, array( 'items' => skiff_checkout_cart_items() ) ); ?>

	<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>

	<?php
	get_template_part(
		'template-parts/checkout/summary-totals',
		null,
		array(
			'rows'  => skiff_checkout_cart_rows(),
			'total' => skiff_money( WC()->cart->get_total( 'edit' ) ),
			'hooks' => true,
		)
	);
	?>

	<?php get_template_part( 'template-parts/checkout/place-order' ); ?>
</div>
