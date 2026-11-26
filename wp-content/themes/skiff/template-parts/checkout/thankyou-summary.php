<?php
/**
 * Confirmation sidebar "Your Order": the same item list and totals as the checkout, from the order.
 *
 * Args: order (WC_Order).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order = $args['order'];
?>
<div class="sk-box sk-sum sk-co-sum">
	<h2 class="sk-sum-title"><?php esc_html_e( 'Your Order', 'skiff' ); ?></h2>
	<?php get_template_part( 'template-parts/checkout/summary-items', null, array( 'items' => skiff_order_summary_items( $order ) ) ); ?>
	<?php
	get_template_part(
		'template-parts/checkout/summary-totals',
		null,
		array(
			'rows'  => skiff_order_summary_rows( $order ),
			'total' => skiff_money( $order->get_total() ),
			'hooks' => false,
		)
	);
	?>
</div>
