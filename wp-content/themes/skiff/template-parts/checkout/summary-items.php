<?php
/**
 * "Your Order" item list (design .co-items): thumbnail with quantity badge, name, variation,
 * "qty × price" and the line total. Shared by the checkout (cart lines) and the thank-you page
 * (order lines); both pass rows prepared by inc/checkout.php / inc/order-confirmation.php.
 *
 * Args: items (array of key, thumb, name, meta, qty, unit, total, url, class).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items = isset( $args['items'] ) ? (array) $args['items'] : array();
?>
<div class="sk-co-items">
	<?php foreach ( $items as $item ) : ?>
		<?php $tag = $item['url'] ? 'a' : 'span'; ?>
		<div class="sk-co-item <?php echo esc_attr( $item['class'] ); ?>">
			<<?php echo esc_html( $tag ); ?> class="sk-co-img"<?php echo $item['url'] ? ' href="' . esc_url( $item['url'] ) . '"' : ''; ?>>
				<?php echo wp_kses_post( $item['thumb'] ); ?>
				<span class="sk-qty-badge"><?php echo esc_html( number_format_i18n( $item['qty'] ) ); ?></span>
			</<?php echo esc_html( $tag ); ?>>
			<span class="sk-grow sk-sm">
				<span class="sk-co-item__name"><?php echo wp_kses_post( $item['name'] ); ?></span>
				<?php if ( '' !== $item['meta'] ) : ?>
					<span class="sk-muted sk-xs sk-block"><?php echo esc_html( $item['meta'] ); ?></span>
				<?php endif; ?>
				<?php /* translators: 1: quantity, 2: unit price. */ ?>
				<span class="sk-muted sk-xs sk-block"><?php echo wp_kses_post( sprintf( __( '%1$s × %2$s', 'skiff' ), number_format_i18n( $item['qty'] ), $item['unit'] ) ); ?></span>
			</span>
			<span class="sk-strong"><?php echo wp_kses_post( $item['total'] ); ?></span>
		</div>
	<?php endforeach; ?>
</div>
