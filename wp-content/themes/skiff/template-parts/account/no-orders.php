<?php
/**
 * No orders yet (account dashboard + Orders): the site's empty state, smaller.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sk-box sk-empty sk-acc-empty">
	<span class="sk-empty-ic"><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/icon.svg' ); ?>" width="46" height="54" alt=""></span>
	<h3 class="sk-empty__title"><?php esc_html_e( 'No orders yet', 'skiff' ); ?></h3>
	<p><?php esc_html_e( 'No orders yet — browse our latest computer accessories and gadgets.', 'skiff' ); ?></p>
	<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">
		<?php esc_html_e( 'Start shopping', 'skiff' ); ?>
		<?php echo skiff_icon( 'arrow_forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</a>
</div>
