<?php
/**
 * Place Order block (from WooCommerce's checkout/payment.php, moved into the sidebar summary as
 * the design shows): no-JS "Update totals", the terms hooks, submit hooks, the real
 * #place_order submit button ("Place Order · ৳total"; gateways may relabel it) and the
 * checkout nonce. Part of the review-order fragment, so the label follows the total.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* translators: %s: order total. */
$order_button_text = apply_filters( 'woocommerce_order_button_text', sprintf( __( 'Place Order · %s', 'skiff' ), skiff_checkout_total_label() ) );
?>
<div class="form-row place-order sk-co-place">
	<noscript>
		<?php
		/* translators: $1 and $2 opening and closing emphasis tags respectively */
		printf( esc_html__( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce' ), '<em>', '</em>' );
		?>
		<br/><button type="submit" class="sk-btn sk-btn--outline sk-btn--block" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'woocommerce' ); ?></button>
	</noscript>

	<?php do_action( 'woocommerce_checkout_before_terms_and_conditions' ); ?>
	<?php do_action( 'woocommerce_checkout_terms_and_conditions' ); ?>
	<?php do_action( 'woocommerce_checkout_after_terms_and_conditions' ); ?>

	<?php do_action( 'woocommerce_review_order_before_submit' ); ?>

	<?php echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="button alt sk-btn sk-btn--dark sk-btn--block sk-co-cta" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $order_button_text ) . '" data-value="' . esc_attr( $order_button_text ) . '">' . esc_html( $order_button_text ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above; filter output as in WooCommerce. ?>

	<?php do_action( 'woocommerce_review_order_after_submit' ); ?>

	<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
</div>
