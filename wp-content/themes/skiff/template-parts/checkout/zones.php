<?php
/**
 * Delivery cards (design #zones): Inside Chattogram / Outside Chattogram. Read-only: the card for the
 * customer's district is highlighted with the real chosen shipping rate ("Free" from the
 * free-delivery threshold), the other is dimmed with what it would cost. The fee follows the
 * District select; the chosen rate is posted as shipping_method[] like WooCommerce's own radios.
 * Rendered on load and as the #sk-zones update_order_review fragment (inc/checkout.php).
 *
 * Args: zones (skiff_checkout_zone_cards() result or null).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zones = $args['zones'];
if ( ! $zones ) {
	echo '<div id="sk-zones" hidden></div>';
	return;
}
?>
<div class="sk-opts sk-co-zones" id="sk-zones" role="list" aria-label="<?php esc_attr_e( 'Delivery', 'skiff' ); ?>" aria-live="polite">
	<?php foreach ( $zones['cards'] as $key => $card ) : ?>
		<div class="sk-opt sk-co-zone sk-co-zone--<?php echo esc_attr( $key ); ?><?php echo $card['on'] ? ' is-on' : ' is-off'; ?>" role="listitem"<?php echo $card['on'] ? ' aria-current="true"' : ''; ?>>
			<span class="sk-r" aria-hidden="true"><span></span></span>
			<span class="sk-grow">
				<b><?php echo esc_html( $card['label'] ); ?></b>
				<?php /* translators: %s: delivery time, e.g. "1–2 days". */ ?>
				<span class="sk-muted sk-sm"><?php echo esc_html( sprintf( __( 'Delivered in %s', 'skiff' ), $card['time'] ) ); ?></span>
			</span>
			<span class="sk-strong"><?php echo wp_kses_post( $card['value'] ); ?></span>
		</div>
	<?php endforeach; ?>

	<?php if ( ! $zones['available'] ) : ?>
		<p class="sk-co-zones__none"><?php esc_html_e( 'We can’t deliver to this district yet. Please choose another district or contact us.', 'skiff' ); ?></p>
	<?php endif; ?>

	<?php foreach ( $zones['inputs'] as $index => $rate_id ) : ?>
		<input type="hidden" name="shipping_method[<?php echo esc_attr( $index ); ?>]" data-index="<?php echo esc_attr( $index ); ?>" id="shipping_method_<?php echo esc_attr( $index ); ?>" value="<?php echo esc_attr( $rate_id ); ?>" class="shipping_method">
	<?php endforeach; ?>
</div>
