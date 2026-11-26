<?php
/**
 * Checkout section 3: Payment (design #pays). The cards themselves are WooCommerce's payment
 * template (woocommerce/checkout/payment.php → payment-method.php), refreshed as a fragment.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sk-box sk-co-sec sk-co-sec--payment">
	<span class="sk-co-h"><span class="sk-co-h__n"><?php echo esc_html( number_format_i18n( 3 ) ); ?></span><?php esc_html_e( 'Payment', 'skiff' ); ?></span>
	<?php woocommerce_checkout_payment(); ?>
</div>
