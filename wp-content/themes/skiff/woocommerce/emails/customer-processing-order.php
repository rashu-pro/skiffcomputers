<?php
/**
 * Customer processing order email — Skiff, mirrors the order confirmation page
 * (designs/order-confirmation.html): "Thank you", order pill, gold rule, estimated
 * delivery, payment note, Your Order, Delivery details, Continue Shopping.
 * Data comes from inc/order-confirmation.php, inc/delivery.php and inc/emails.php.
 *
 * Based on woocommerce/templates/emails/customer-processing-order.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates\Emails
 * @version 10.4.0
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $additional_content
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sk_first = $order->get_billing_first_name();
$sk_eta   = skiff_order_eta_label( $order );
$sk_zone  = $order->get_items( 'shipping' ) ? skiff_order_delivery_label( $order ) : '';
$sk_note  = skiff_order_payment_note( $order );
$sk_shop  = wc_get_page_permalink( 'shop' );

$sk_total_value = skiff_money( (float) $order->get_total() );

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<div class="sk-e-hero">
	<p class="sk-e-lead">
		<?php
		$sk_created = $order->get_date_created();
		printf(
			/* translators: 1: order number, 2: order date and time. */
			esc_html__( 'We have received your Order %1$s on %2$s. Will notify you once it is on its way!', 'skiff' ),
			'<b>#' . esc_html( $order->get_order_number() ) . '</b>',
			esc_html( $sk_created ? wc_format_datetime( $sk_created, 'j F Y H:i' ) : '' )
		);
		?>
	</p>
	<span class="sk-e-no"><?php esc_html_e( 'Order', 'skiff' ); ?> <b>#<?php echo esc_html( $order->get_order_number() ); ?></b></span>
	<div class="sk-e-rule">&nbsp;</div>
</div>

<?php if ( '' !== $sk_eta ) : ?>
	<table class="sk-e-eta" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
		<tr>
			<td class="sk-e-eta-cell">
				<span class="sk-e-label"><?php esc_html_e( 'Estimated delivery', 'skiff' ); ?></span>
				<span class="sk-e-eta-date"><?php echo esc_html( $sk_eta ); ?></span>
				<?php if ( '' !== $sk_zone ) : ?>
					<span class="sk-e-eta-zone"><?php echo esc_html( $sk_zone ); ?></span>
				<?php endif; ?>
			</td>
		</tr>
	</table>
<?php endif; ?>

<?php if ( '' !== $sk_note ) : ?>
	<p class="sk-e-pay"><?php echo esc_html( $sk_note ); ?></p>
<?php endif; ?>

<?php /* Your Order */ ?>
<table class="sk-e-sec" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr><td class="sk-e-sec-title" colspan="3"><?php esc_html_e( 'Your Order', 'skiff' ); ?></td></tr>
	<?php foreach ( skiff_email_order_items( $order ) as $sk_item ) : ?>
		<tr class="sk-e-item">
			<td class="sk-e-thumb" width="64"><img src="<?php echo esc_url( $sk_item['img'] ); ?>" width="52" height="52" alt="" /></td>
			<td class="sk-e-name">
				<?php echo wp_kses_post( $sk_item['name'] ); ?>
				<?php if ( '' !== $sk_item['meta'] ) : ?>
					<span class="sk-e-meta"><?php echo esc_html( $sk_item['meta'] ); ?></span>
				<?php endif; ?>
				<?php /* translators: %d: quantity. */ ?>
				<span class="sk-e-qty"><?php echo esc_html( sprintf( __( 'Qty %d', 'skiff' ), $sk_item['qty'] ) ); ?></span>
			</td>
			<td class="sk-e-price"><?php echo wp_kses_post( $sk_item['total'] ); ?></td>
		</tr>
	<?php endforeach; ?>
</table>

<table class="sk-e-rows" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr><td colspan="2" style="height:10px;line-height:10px;font-size:1px;">&nbsp;</td></tr>
	<?php foreach ( skiff_order_summary_rows( $order ) as $sk_row ) : ?>
		<tr class="sk-e-row">
			<td>
				<?php echo esc_html( $sk_row['label'] ); ?>
				<?php if ( '' !== $sk_row['detail'] ) : ?>
					<span class="sk-e-row-detail">· <?php echo esc_html( $sk_row['detail'] ); ?></span>
				<?php endif; ?>
			</td>
			<td class="sk-e-val"><?php echo wp_kses_post( $sk_row['value'] ); ?></td>
		</tr>
	<?php endforeach; ?>
	<tr class="sk-e-total">
		<td><?php esc_html_e( 'Total', 'skiff' ); ?></td>
		<td class="sk-e-val"><?php echo wp_kses_post( $sk_total_value ); ?></td>
	</tr>
</table>

<?php /* Delivery details (name, phone, address, payment, delivery, gift wrap, note). */ ?>
<table class="sk-e-sec" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
	<tr><td class="sk-e-sec-title" colspan="2"><?php esc_html_e( 'Delivery details', 'skiff' ); ?></td></tr>
	<?php foreach ( skiff_order_detail_rows( $order, false ) as $sk_kv ) : ?>
		<tr class="sk-e-kv">
			<td class="sk-e-k"><?php echo esc_html( $sk_kv[0] ); ?></td>
			<td class="sk-e-v"><?php echo esc_html( $sk_kv[1] ); ?></td>
		</tr>
	<?php endforeach; ?>
</table>

<?php
/*
 * Extra order meta from other plugins (Skiff's own delivery/ETA/gift-wrap lines are shown
 * above and dropped from this block by skiff_email_hero_meta_fields()).
 */
$GLOBALS['skiff_email_hero_rendering'] = true;
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
$GLOBALS['skiff_email_hero_rendering'] = false;
?>

<?php if ( $additional_content ) : ?>
	<div class="sk-e-help"><?php echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) ); ?></div>
<?php endif; ?>

<?php
/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
