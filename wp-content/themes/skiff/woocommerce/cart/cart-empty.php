<?php
/**
 * Empty cart page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-empty.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: the design's empty bag (template-parts/cart/empty.php) inside the same #sk-cart
 * wrapper as cart.php, so assets/js/cart.js can swap to it after the last item is removed.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="sk-cart sk-cart--empty" id="sk-cart" data-sk-cart>
	<div class="sk-wrap sk-cart-top">
		<?php
		/*
		 * Hook: woocommerce_cart_is_empty.
		 *
		 * @hooked woocommerce_output_all_notices - 5 (e.g. "removed. Undo?")
		 * The default "Your cart is currently empty" notice is unhooked in inc/cart.php.
		 */
		do_action( 'woocommerce_cart_is_empty' );
		?>
	</div>

	<?php get_template_part( 'template-parts/cart/empty' ); ?>
</div>
