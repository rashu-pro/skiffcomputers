<?php
/**
 * No (valid) order for this confirmation URL (design #oc-missing). Shown when the order id or
 * key doesn't match, so no order details are ever printed without the right key.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="sk-wrap sk-empty" id="oc-missing">
	<span class="sk-empty-ic sk-empty-ic--lg"><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/icon.svg' ); ?>" width="60" height="70" alt=""></span>
	<h1 class="sk-empty__title"><?php esc_html_e( 'No recent order found', 'skiff' ); ?></h1>
	<p><?php esc_html_e( 'Once you place an order, its confirmation will appear here.', 'skiff' ); ?></p>
	<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>"><?php esc_html_e( 'Continue Shopping', 'skiff' ); ?></a>
</section>
