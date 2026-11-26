<?php
/**
 * Confirmation main column (design): estimated-delivery card, "Delivery details" key/values and
 * the payment note. The estimate was saved on the order at checkout (inc/delivery.php).
 *
 * Args: order (WC_Order).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order = $args['order'];
$eta   = skiff_order_eta_label( $order );
$note  = skiff_order_payment_note( $order );
?>
<?php if ( '' !== $eta ) : ?>
	<div class="sk-oc-eta">
		<?php echo skiff_icon( 'local_shipping' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		<span>
			<span class="sk-muted sk-sm"><?php esc_html_e( 'Estimated delivery', 'skiff' ); ?></span>
			<b><?php echo esc_html( $eta ); ?></b>
		</span>
	</div>
<?php endif; ?>

<div class="sk-box">
	<h2 class="sk-sum-title sk-oc-details-title"><?php esc_html_e( 'Delivery details', 'skiff' ); ?></h2>
	<dl class="sk-kvs">
		<?php foreach ( skiff_order_detail_rows( $order ) as $row ) : ?>
			<div class="sk-kv">
				<dt class="sk-kv__k"><?php echo esc_html( $row[0] ); ?></dt>
				<dd class="sk-kv__v"><?php echo esc_html( $row[1] ); ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
</div>

<?php if ( '' !== $note ) : ?>
	<p class="sk-serif sk-muted sk-oc-pay-note"><?php echo esc_html( $note ); ?></p>
<?php endif; ?>
