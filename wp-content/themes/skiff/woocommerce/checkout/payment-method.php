<?php
/**
 * Output a single payment method
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/payment-method.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: the design's payment option card (.opt-wrap / .opt): radio, title, description and a
 * label chip. The real radio input stays (WooCommerce's checkout.js reads it); the card is its
 * <label>. Known gateway types (cod, bkash, nagad, card/SSLCommerz) use the design's description,
 * chip and button label; others use their own description and icon. Gateways with fields render
 * them in the card's .payment_box (never our own card inputs).
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     3.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$skiff_design = skiff_checkout_payment_design( $gateway->id );
$skiff_desc   = $skiff_design ? esc_html( $skiff_design['desc'] ) : esc_html( wp_strip_all_tags( (string) $gateway->get_description(), true ) );
$skiff_button = $gateway->order_button_text ? $gateway->order_button_text : ( $skiff_design ? sprintf( $skiff_design['button'], skiff_checkout_total_label() ) : '' );
?>
<li class="wc_payment_method payment_method_<?php echo esc_attr( $gateway->id ); ?> sk-opt-wrap<?php echo $gateway->chosen ? ' is-on' : ''; ?><?php echo $gateway->has_fields() ? ' has-fields' : ''; ?>">
	<input id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" type="radio" class="input-radio sk-opt__radio" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" <?php checked( $gateway->chosen, true ); ?> data-order_button_text="<?php echo esc_attr( $skiff_button ); ?>" />

	<label for="payment_method_<?php echo esc_attr( $gateway->id ); ?>" class="sk-opt">
		<span class="sk-r" aria-hidden="true"><span></span></span>
		<span class="sk-grow">
			<b><?php echo wp_kses_post( $gateway->get_title() ); ?></b>
			<?php if ( '' !== trim( wp_strip_all_tags( $skiff_desc ) ) ) : ?>
				<span class="sk-muted sk-sm"><?php echo $skiff_desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></span>
			<?php endif; ?>
		</span>
		<?php if ( $skiff_design ) : ?>
			<span class="sk-pay-logo"><?php echo esc_html( $skiff_design['chip'] ); ?></span>
		<?php elseif ( $gateway->get_icon() ) : ?>
			<span class="sk-pay-logo sk-pay-logo--icon"><?php echo $gateway->get_icon(); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The base icon attributes are escaped; the public filter intentionally allows HTML. */ ?></span>
		<?php endif; ?>
	</label>
	<?php if ( $gateway->has_fields() ) : ?>
		<div class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?> sk-pay-fields" <?php if ( ! $gateway->chosen ) : /* phpcs:ignore Squiz.ControlStructures.ControlSignature.NewlineAfterOpenBrace */ ?>style="display:none;"<?php endif; /* phpcs:ignore Squiz.ControlStructures.ControlSignature.NewlineAfterOpenBrace */ ?>>
			<?php $gateway->payment_fields(); ?>
		</div>
	<?php endif; ?>
</li>
