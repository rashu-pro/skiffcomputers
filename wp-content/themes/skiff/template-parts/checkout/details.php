<?php
/**
 * Checkout sections 1 (Contact) and 2 (Delivery address + delivery cards), printed on
 * woocommerce_checkout_billing in place of WooCommerce's form-billing.php. Fields come from
 * WC()->checkout() (inc/checkout-fields.php) and render with woocommerce_form_field(), so
 * WooCommerce's validation classes and checkout.js keep working. Keeps form-billing.php's hooks
 * and its account-creation block.
 *
 * Args: checkout (WC_Checkout).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$checkout = $args['checkout'];
$sections = array(
	'contact' => __( 'Contact', 'skiff' ),
	'address' => __( 'Delivery address', 'skiff' ),
);
$n        = 0;
?>
<div class="woocommerce-billing-fields sk-co-billing">
	<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>

	<?php foreach ( $sections as $section => $title ) : ?>
		<?php ++$n; ?>
		<div class="sk-box sk-co-sec sk-co-sec--<?php echo esc_attr( $section ); ?>">
			<span class="sk-co-h"><span class="sk-co-h__n"><?php echo esc_html( number_format_i18n( $n ) ); ?></span><?php echo esc_html( $title ); ?></span>
			<div class="sk-fields">
				<?php
				foreach ( skiff_checkout_section_fields( $section ) as $key => $field ) {
					woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
				}
				?>
			</div>
			<?php
			if ( 'address' === $section ) {
				echo skiff_checkout_zones_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in template-parts/checkout/zones.php.
			}
			?>
		</div>
	<?php endforeach; ?>

	<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
</div>

<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
	<div class="woocommerce-account-fields sk-box sk-co-sec">
		<?php if ( ! $checkout->is_registration_required() ) : ?>

			<p class="form-row form-row-wide create-account">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
					<input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( ( true === $checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); ?> type="checkbox" name="createaccount" value="1" /> <span><?php esc_html_e( 'Create an account?', 'woocommerce' ); ?></span>
				</label>
			</p>

		<?php endif; ?>

		<?php do_action( 'woocommerce_before_checkout_registration_form', $checkout ); ?>

		<?php if ( $checkout->get_checkout_fields( 'account' ) ) : ?>

			<div class="create-account sk-fields">
				<?php foreach ( $checkout->get_checkout_fields( 'account' ) as $key => $field ) : ?>
					<?php woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ); ?>
				<?php endforeach; ?>
			</div>

		<?php endif; ?>

		<?php do_action( 'woocommerce_after_checkout_registration_form', $checkout ); ?>
	</div>
<?php endif; ?>
