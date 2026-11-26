<?php
/**
 * One order as a card (account dashboard + Orders): number, date, status chip, item thumbnails,
 * item count + total, delivery estimate while it's on its way, and WooCommerce's order actions
 * (View / Pay / Cancel …).
 *
 * Args: order (WC_Order).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order = $args['order'];
$card  = skiff_account_order_card_data( $order );
?>
<article class="sk-box sk-acc-order woocommerce-orders-table__row--status-<?php echo esc_attr( $order->get_status() ); ?>">
	<header class="sk-acc-order__head">
		<a class="sk-acc-order__no" href="<?php echo esc_url( $card['url'] ); ?>">
			<?php /* translators: %s: order number. */ ?>
			<?php echo esc_html( sprintf( __( 'Order #%s', 'skiff' ), $card['number'] ) ); ?>
		</a>
		<time class="sk-muted sk-sm" datetime="<?php echo esc_attr( $card['iso'] ); ?>"><?php echo esc_html( $card['date'] ); ?></time>
		<?php echo $card['status']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in skiff_order_status_chip(). ?>
	</header>

	<div class="sk-acc-order__body">
		<a class="sk-acc-order__thumbs" href="<?php echo esc_url( $card['url'] ); ?>" tabindex="-1" aria-hidden="true">
			<?php foreach ( $card['thumbs'] as $thumb ) : ?>
				<span class="sk-co-img"><?php echo wp_kses_post( $thumb ); ?></span>
			<?php endforeach; ?>
			<?php if ( $card['more'] ) : ?>
				<span class="sk-co-img sk-acc-order__more">+<?php echo esc_html( number_format_i18n( $card['more'] ) ); ?></span>
			<?php endif; ?>
		</a>
		<div class="sk-acc-order__sum">
			<?php /* translators: %s: number of items. */ ?>
			<span class="sk-muted sk-sm"><?php echo esc_html( sprintf( _n( '%s item', '%s items', $card['count'], 'skiff' ), number_format_i18n( $card['count'] ) ) ); ?></span>
			<b><?php echo wp_kses_post( $card['total'] ); ?></b>
		</div>
	</div>

	<?php if ( '' !== $card['eta'] || $card['actions'] ) : ?>
		<footer class="sk-acc-order__foot">
			<?php if ( '' !== $card['eta'] ) : ?>
				<span class="sk-acc-order__eta">
					<?php echo skiff_icon( 'local_shipping' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
					<?php /* translators: %s: date, e.g. "Saturday, 17 October". */ ?>
					<?php echo esc_html( sprintf( __( 'Arriving by %s', 'skiff' ), $card['eta'] ) ); ?>
				</span>
			<?php endif; ?>
			<span class="sk-acc-order__actions">
				<?php foreach ( $card['actions'] as $key => $action ) : ?>
					<?php
					$label = ! empty( $action['aria-label'] ) ? $action['aria-label'] : sprintf(
						/* translators: 1: action name, 2: order number. */
						__( '%1$s order number %2$s', 'woocommerce' ),
						$action['name'],
						$card['number']
					);
					$class = 'pay' === $key ? 'sk-btn--dark' : ( 'view' === $key ? 'sk-btn--outline' : 'sk-btn--ghost' );
					?>
					<a href="<?php echo esc_url( $action['url'] ); ?>" class="woocommerce-button button sk-btn sk-btn--sm <?php echo esc_attr( $class . ' ' . sanitize_html_class( $key ) ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $action['name'] ); ?></a>
				<?php endforeach; ?>
			</span>
		</footer>
	<?php endif; ?>
</article>
