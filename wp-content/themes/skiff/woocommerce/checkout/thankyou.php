<?php
/**
 * Thankyou page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/thankyou.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: rebuilt to the design (designs/order-confirmation.html). WooCommerce only passes an
 * order here when the order key in the URL matches; otherwise $order is false and the design's
 * "No recent order found" block shows (#oc-missing). Failed/cancelled orders get a brand-styled
 * retry message. Parts: template-parts/checkout/thankyou-*.php; data: inc/order-confirmation.php.
 * woocommerce_before_thankyou, woocommerce_thankyou_{gateway} and woocommerce_thankyou still fire
 * (the default order-details table is unhooked from the last one).
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="woocommerce-order sk-oc">

	<?php
	if ( $order ) :

		do_action( 'woocommerce_before_thankyou', $order->get_id() );
		?>

		<?php if ( $order->has_status( array( 'failed', 'cancelled' ) ) ) : ?>

			<?php get_template_part( 'template-parts/checkout/thankyou-failed', null, array( 'order' => $order ) ); ?>

		<?php else : ?>

			<div id="oc">
				<?php get_template_part( 'template-parts/checkout/thankyou-hero', null, array( 'order' => $order ) ); ?>

				<section class="sk-wrap sk-sec sk-oc-body">
					<div class="sk-two-col">
						<div class="sk-col-main">
							<?php get_template_part( 'template-parts/checkout/thankyou-details', null, array( 'order' => $order ) ); ?>

							<div class="sk-oc-gateway">
								<?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
								<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
							</div>
						</div>
						<aside class="sk-col-side">
							<?php get_template_part( 'template-parts/checkout/thankyou-summary', null, array( 'order' => $order ) ); ?>
						</aside>
					</div>
					<?php get_template_part( 'template-parts/checkout/thankyou-actions', null, array( 'order' => $order ) ); ?>
				</section>
			</div>

		<?php endif; ?>

	<?php else : ?>

		<?php get_template_part( 'template-parts/checkout/thankyou-missing' ); ?>

	<?php endif; ?>

	<div class="sk-page-end"></div>
</div>
