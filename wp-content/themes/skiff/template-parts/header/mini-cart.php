<?php
/**
 * Slide-out mini cart shell. The contents (div.sk-minicart__inner) are a WooCommerce cart
 * fragment, re-rendered from template-parts/header/mini-cart-inner.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="sk-overlay" id="mini-cart" aria-hidden="true">
	<div class="sk-scrim" data-sk-close></div>
	<aside class="sk-panel sk-panel--right" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Your cart', 'skiff' ); ?>">
		<div class="sk-minicart__inner">
			<?php get_template_part( 'template-parts/header/mini-cart-inner' ); ?>
		</div>
	</aside>
</div>
