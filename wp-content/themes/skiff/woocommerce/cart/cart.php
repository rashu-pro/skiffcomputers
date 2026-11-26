<?php
/**
 * Cart Page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: rebuilt to the design (designs/cart.html). One real cart form wraps the lines and
 * the summary, so quantities, gift wrapping and the coupon all post to WooCommerce without JS;
 * assets/js/cart.js submits the same form/endpoints by AJAX and swaps #sk-cart.
 * Parts: template-parts/cart/*. Hooks and the woocommerce-cart nonce are kept.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 11.2.0
 */

defined( 'ABSPATH' ) || exit;

$skiff_count = skiff_cart_item_count();
?>
<div class="sk-cart" id="sk-cart" data-sk-cart>
	<section class="sk-wrap sk-cart-top">
		<?php
		/**
		 * Hook: woocommerce_before_cart.
		 *
		 * @hooked woocommerce_output_all_notices - 10
		 */
		do_action( 'woocommerce_before_cart' );
		?>

		<div class="sk-page-head">
			<h1><?php esc_html_e( 'Your Cart', 'skiff' ); ?></h1>
			<span class="sk-muted" id="cart-count-label">
				<?php
				/* translators: %s: number of items. */
				echo esc_html( sprintf( _n( '%s item', '%s items', $skiff_count, 'skiff' ), number_format_i18n( $skiff_count ) ) );
				?>
			</span>
		</div>

		<form class="woocommerce-cart-form sk-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post" data-cart-form>
			<?php do_action( 'woocommerce_before_cart_table' ); ?>

			<div class="sk-two-col">
				<div class="sk-col-main">
					<div class="sk-box sk-lines woocommerce-cart-form__contents">
						<?php do_action( 'woocommerce_before_cart_contents' ); ?>

						<div id="cart-lines">
							<?php
							foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
								$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
								if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
									continue;
								}
								get_template_part(
									'template-parts/cart/line-item',
									null,
									array(
										'key'     => $cart_item_key,
										'item'    => $cart_item,
										'product' => $_product,
									)
								);
							}
							?>
						</div>

						<?php do_action( 'woocommerce_cart_contents' ); ?>

						<?php do_action( 'woocommerce_after_cart_contents' ); ?>
					</div>

					<div class="sk-cart-actions actions">
						<a class="sk-text-btn" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">
							<?php echo skiff_icon( 'arrow_back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
							<?php esc_html_e( 'Continue shopping', 'skiff' ); ?>
						</a>
						<button type="submit" class="sk-btn sk-btn--outline sk-update-cart" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'skiff' ); ?>"><?php esc_html_e( 'Update cart', 'skiff' ); ?></button>

						<?php do_action( 'woocommerce_cart_actions' ); ?>

						<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
					</div>
				</div>

				<aside class="sk-col-side" aria-label="<?php esc_attr_e( 'Order summary', 'skiff' ); ?>">
					<?php woocommerce_cart_totals(); ?>
				</aside>
			</div>

			<?php do_action( 'woocommerce_after_cart_table' ); ?>
		</form>
	</section>

	<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>

	<div class="cart-collaterals sk-wrap">
		<?php
		/**
		 * Cart collaterals hook (cross-sells and the default totals are unhooked; see inc/cart.php).
		 */
		do_action( 'woocommerce_cart_collaterals' );
		?>
	</div>

	<?php get_template_part( 'template-parts/cart/add-ons' ); ?>

	<?php do_action( 'woocommerce_after_cart' ); ?>
	<div class="sk-page-end"></div>
</div>
