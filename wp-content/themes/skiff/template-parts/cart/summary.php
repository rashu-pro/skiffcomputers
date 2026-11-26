<?php
/**
 * Order Summary rows: coupon, Subtotal, Discount (CODE), Delivery, fees (Gift wrapping),
 * taxes and Total — every amount from WC()->cart, formatted with skiff_money().
 * Printed by woocommerce/cart/cart-totals.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cart     = WC()->cart;
$ex_tax   = $cart->display_cart_ex_tax;
$delivery = skiff_cart_delivery_row();
?>
<span class="sk-sum-title"><?php esc_html_e( 'Order Summary', 'skiff' ); ?></span>

<?php get_template_part( 'template-parts/cart/coupon' ); ?>

<div class="sk-sum-rows" id="sum-rows">
	<div class="sk-row-between cart-subtotal">
		<span><?php esc_html_e( 'Subtotal', 'skiff' ); ?></span>
		<span><?php echo wp_kses_post( skiff_money( $cart->get_displayed_subtotal() ) ); ?></span>
	</div>

	<?php foreach ( $cart->get_coupons() as $code => $coupon ) : ?>
		<div class="sk-row-between sk-sum-discount cart-discount coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
			<span>
				<?php
				/* translators: %s: coupon code. */
				echo esc_html( sprintf( __( 'Discount (%s)', 'skiff' ), strtoupper( $code ) ) );
				?>
				<?php /* translators: %s: coupon code. */ ?>
				<a class="sk-sum-remove woocommerce-remove-coupon" role="button" href="<?php echo esc_url( add_query_arg( 'remove_coupon', rawurlencode( $code ), wc_get_cart_url() ) ); ?>" data-coupon="<?php echo esc_attr( $code ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Remove coupon %s', 'skiff' ), strtoupper( $code ) ) ); ?>"><?php esc_html_e( 'Remove', 'skiff' ); ?></a>
			</span>
			<span>−<?php echo wp_kses_post( skiff_money( $cart->get_coupon_discount_amount( $code, $ex_tax ) ) ); ?></span>
		</div>
	<?php endforeach; ?>

	<?php if ( $delivery ) : ?>
		<?php do_action( 'woocommerce_cart_totals_before_shipping' ); ?>
		<div class="sk-row-between shipping">
			<span>
				<?php echo esc_html( $delivery['label'] ); ?>
				<?php if ( '' !== $delivery['detail'] ) : ?>
					<span class="sk-muted">(<?php echo esc_html( $delivery['detail'] ); ?>)</span>
				<?php endif; ?>
			</span>
			<span><?php echo wp_kses_post( $delivery['value'] ); ?></span>
		</div>
		<?php do_action( 'woocommerce_cart_totals_after_shipping' ); ?>
	<?php endif; ?>

	<?php foreach ( $cart->get_fees() as $fee ) : ?>
		<div class="sk-row-between fee">
			<span><?php echo esc_html( $fee->name ); ?></span>
			<span><?php echo wp_kses_post( skiff_money( $ex_tax ? $fee->total : $fee->total + $fee->tax ) ); ?></span>
		</div>
	<?php endforeach; ?>

	<?php if ( wc_tax_enabled() && $ex_tax ) : ?>
		<?php foreach ( $cart->get_tax_totals() as $tax ) : ?>
			<div class="sk-row-between tax-rate">
				<span><?php echo esc_html( $tax->label ); ?></span>
				<span><?php echo wp_kses_post( skiff_money( $tax->amount ) ); ?></span>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>
</div>

<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

<div class="sk-sum-total order-total">
	<span><?php esc_html_e( 'Total', 'skiff' ); ?></span>
	<span id="sum-total"><?php echo wp_kses_post( skiff_money( $cart->get_total( 'edit' ) ) ); ?></span>
</div>

<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>
