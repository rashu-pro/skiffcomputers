<?php
/**
 * Active filter chips; each × link removes just that filter. "Clear all" removes every filter.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$chips = skiff_shop_active_chips();
if ( ! $chips ) {
	return;
}
?>
<div class="sk-active-chips" id="active-chips">
	<?php foreach ( $chips as $chip ) : ?>
		<?php /* translators: %s: filter label. */ ?>
		<a class="sk-active-chip" href="<?php echo esc_url( $chip['url'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Remove filter: %s', 'skiff' ), $chip['label'] ) ); ?>">
			<?php echo esc_html( $chip['label'] ); ?>
			<?php echo skiff_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		</a>
	<?php endforeach; ?>
	<a class="sk-link-btn" href="<?php echo esc_url( skiff_shop_clear_url() ); ?>"><?php esc_html_e( 'Clear all', 'skiff' ); ?></a>
</div>
