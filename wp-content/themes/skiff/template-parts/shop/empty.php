<?php
/**
 * Filters active but nothing matches (design: #shop-empty).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sk-shop-empty" id="shop-empty">
	<span class="sk-empty-ic"><?php echo skiff_icon( 'filter_alt_off' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
	<span class="sk-display-sm"><?php esc_html_e( 'No finds match these filters', 'skiff' ); ?></span>
	<p class="sk-serif"><?php esc_html_e( 'Try widening the price range or clearing a filter.', 'skiff' ); ?></p>
	<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( skiff_shop_clear_url() ); ?>"><?php esc_html_e( 'Clear all filters', 'skiff' ); ?></a>
</div>
