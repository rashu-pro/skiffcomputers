<?php
/**
 * Checkout section 4: "Order notes or delivery instructions" (order_comments), printed on
 * woocommerce_checkout_shipping in place of form-shipping.php (the store ships to the billing
 * address only). Keeps the order-notes hooks.
 *
 * Args: checkout (WC_Checkout).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$checkout     = $args['checkout'];
$order_fields = $checkout->get_checkout_fields( 'order' );
?>
<div class="woocommerce-additional-fields sk-box sk-co-sec sk-co-extras"<?php echo $order_fields ? '' : ' hidden'; ?>>
	<?php do_action( 'woocommerce_before_order_notes', $checkout ); ?>

	<?php if ( $order_fields ) : ?>
		<div class="woocommerce-additional-fields__field-wrapper sk-fields">
			<?php foreach ( $order_fields as $key => $field ) : ?>
				<?php woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ); ?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_order_notes', $checkout ); ?>
</div>
