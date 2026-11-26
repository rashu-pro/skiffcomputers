<?php
/**
 * Delivery box: Inside Chattogram / Outside Chattogram / Cash on Delivery (Customizer → Skiff Delivery).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d    = skiff_delivery_settings();
$rows = array(
	array(
		'icon'  => 'location_city',
		'title' => __( 'Inside Chattogram', 'skiff' ),
		/* translators: %s: delivery time, e.g. "1–2 days". */
		'text'  => sprintf( __( 'Delivered in %s', 'skiff' ), $d['inside_time'] ),
		'price' => $d['inside_fee_label'],
	),
	array(
		'icon'  => 'local_shipping',
		'title' => __( 'Outside Chattogram', 'skiff' ),
		/* translators: %s: delivery time, e.g. "3–5 days". */
		'text'  => sprintf( __( 'Delivered in %s', 'skiff' ), $d['outside_time'] ),
		'price' => $d['outside_fee_label'],
	),
	array(
		'icon'  => 'payments',
		'title' => __( 'Cash on Delivery', 'skiff' ),
		'text'  => $d['payment_text'],
		'price' => '',
	),
);
?>
<div class="sk-delivery">
	<?php foreach ( $rows as $row ) : ?>
		<div class="sk-dl">
			<?php echo skiff_icon( $row['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			<span class="sk-grow">
				<b><?php echo esc_html( $row['title'] ); ?></b>
				<span class="sk-dl__s"><?php echo esc_html( $row['text'] ); ?></span>
			</span>
			<?php if ( '' !== $row['price'] ) : ?>
				<span class="sk-dl__p"><?php echo esc_html( $row['price'] ); ?></span>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
