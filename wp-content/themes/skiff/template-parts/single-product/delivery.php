<?php
/**
 * Delivery box: nationwide shipping / branded hologram / Cash on Delivery (COD line from Customizer →
 * Skiff Delivery). No fixed fees here: there is no shipping API, so the charge is shown at checkout.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$d    = skiff_delivery_settings();
$rows = array(
	array(
		'icon'  => 'local_shipping',
		'title' => __( 'We ship all across Bangladesh', 'skiff' ),
		'text'  => __( 'Delivery charges will be confirmed based on your location.', 'skiff' ),
		'price' => '',
	),
	array(
		'icon'  => 'verified',
		'title' => __( '100% Branded', 'skiff' ),
		'text'  => __( 'Genuine products only', 'skiff' ),
		'price' => '',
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
