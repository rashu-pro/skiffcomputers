<?php
/**
 * Coupon field (design: .coupon) + "CODE applied — X% off your bag" lines.
 * Part of the cart form: without JS "Apply" posts apply_coupon; with JS cart.js calls
 * WooCommerce's wc-ajax=apply_coupon and shows errors inline in #coupon-msg.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) || ! wc_coupons_enabled() ) {
	return;
}
?>
<div class="sk-coupon coupon" data-coupon-form>
	<label for="coupon_code" class="screen-reader-text"><?php esc_html_e( 'Coupon code', 'skiff' ); ?></label>
	<input type="text" name="coupon_code" class="sk-input input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Coupon code', 'skiff' ); ?>" autocomplete="off" aria-describedby="coupon-msg">
	<button type="submit" class="sk-btn sk-btn--outline" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'skiff' ); ?>" data-coupon-apply><?php esc_html_e( 'Apply', 'skiff' ); ?></button>
	<?php do_action( 'woocommerce_cart_coupon' ); ?>
</div>
<span class="sk-coupon-msg" id="coupon-msg" aria-live="polite"></span>

<?php foreach ( WC()->cart->get_coupons() as $coupon ) : ?>
	<span class="sk-coupon-ok">
		<?php echo skiff_icon( 'check_circle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		<?php echo esc_html( skiff_coupon_applied_text( $coupon ) ); ?>
	</span>
<?php endforeach; ?>
