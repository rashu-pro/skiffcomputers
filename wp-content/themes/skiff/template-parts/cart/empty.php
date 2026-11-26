<?php
/**
 * Empty bag (design: #cart-empty): petal icon, message, Continue Shopping, suggestion chips
 * and a Best Sellers row.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$best = array_slice( skiff_home_get_best_sellers(), 0, 5 );
?>
<section class="sk-wrap sk-empty">
	<span class="sk-empty-ic sk-empty-ic--lg"><img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/icon.svg' ); ?>" width="60" height="70" alt=""></span>
	<h1 class="sk-empty__title"><?php esc_html_e( 'Your cart is empty', 'skiff' ); ?></h1>
	<p><?php esc_html_e( 'Browse our latest computer accessories, components and gadgets — 100% branded, quality guaranteed.', 'skiff' ); ?></p>
	<a class="sk-btn sk-btn--dark" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">
		<?php esc_html_e( 'Continue Shopping', 'skiff' ); ?>
		<?php echo skiff_icon( 'arrow_forward' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</a>
	<div class="sk-chips">
		<?php foreach ( skiff_cart_empty_chips() as $chip ) : ?>
			<a class="sk-chip" href="<?php echo esc_url( $chip['url'] ); ?>"><?php echo esc_html( $chip['label'] ); ?></a>
		<?php endforeach; ?>
	</div>
</section>

<?php if ( $best ) : ?>
	<?php skiff_enqueue_product_card_assets(); ?>
	<section class="sk-wrap sk-sec" aria-labelledby="empty-best-title">
		<div class="sk-sec-head">
			<h2 id="empty-best-title"><?php esc_html_e( 'Best Sellers', 'skiff' ); ?></h2>
			<span class="sk-hair"></span>
			<a class="sk-view-all" href="<?php echo esc_url( skiff_shop_url( array( 'orderby' => 'popularity' ) ) ); ?>">
				<?php esc_html_e( 'View all', 'skiff' ); ?><?php echo skiff_icon( 'chevron_right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</a>
		</div>
		<div class="sk-grid-5 sk-lim-4" id="empty-best">
			<?php
			foreach ( $best as $item ) {
				skiff_product_card( $item );
			}
			?>
		</div>
	</section>
<?php endif; ?>
<div class="sk-page-end"></div>
