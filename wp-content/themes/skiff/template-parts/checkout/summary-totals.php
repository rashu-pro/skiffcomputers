<?php
/**
 * "Your Order" rows (Subtotal, Discount, Gift wrapping, Delivery, …) and Total. Shared by the
 * checkout review table (hooks = true fires WooCommerce's review-order shipping/total hooks)
 * and the thank-you page.
 *
 * Args: rows (array of label, detail, value HTML, class, shipping?), total (HTML), hooks (bool).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rows  = isset( $args['rows'] ) ? (array) $args['rows'] : array();
$hooks = ! empty( $args['hooks'] );
?>
<div class="sk-sum-rows sk-co-rows">
	<?php foreach ( $rows as $row ) : ?>
		<?php
		$is_shipping = ! empty( $row['shipping'] );
		if ( $hooks && $is_shipping ) {
			do_action( 'woocommerce_review_order_before_shipping' );
		}
		?>
		<div class="sk-row-between <?php echo esc_attr( $row['class'] ); ?>">
			<span>
				<?php echo esc_html( $row['label'] ); ?>
				<?php if ( '' !== $row['detail'] ) : ?>
					<span class="sk-muted">(<?php echo esc_html( $row['detail'] ); ?>)</span>
				<?php endif; ?>
			</span>
			<span><?php echo wp_kses_post( $row['value'] ); ?></span>
		</div>
		<?php
		if ( $hooks && $is_shipping ) {
			do_action( 'woocommerce_review_order_after_shipping' );
		}
		?>
	<?php endforeach; ?>
</div>

<?php
if ( $hooks ) {
	do_action( 'woocommerce_review_order_before_order_total' );
}
?>
<div class="sk-sum-total order-total">
	<span><?php esc_html_e( 'Total', 'skiff' ); ?></span>
	<span><?php echo wp_kses_post( $args['total'] ); ?></span>
</div>
<?php
if ( $hooks ) {
	do_action( 'woocommerce_review_order_after_order_total' );
}
