<?php
/**
 * No products at all for this search/category (design: #no-results):
 * message, suggestion chips and "Popular right now".
 *
 * Args: title — listing title, used when there is no search term.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$term    = is_search() ? get_search_query( false ) : ( isset( $args['title'] ) ? (string) $args['title'] : '' );
$popular = skiff_shop_popular_products();
?>
<div id="no-results">
	<section class="sk-wrap sk-empty">
		<span class="sk-empty-ic"><?php echo skiff_icon( 'search_off' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
		<?php /* translators: %s: search term or category name. */ ?>
		<h2 class="sk-empty__title" id="nr-title"><?php echo esc_html( sprintf( __( 'No finds for “%s”', 'skiff' ), $term ) ); ?></h2>
		<p><?php esc_html_e( 'Check the spelling, try a simpler word, or wander through something we love right now.', 'skiff' ); ?></p>
		<div class="sk-chips">
			<?php foreach ( skiff_shop_suggestions() as $chip ) : ?>
				<a class="sk-chip" href="<?php echo esc_url( $chip['url'] ); ?>"><?php echo esc_html( $chip['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	</section>

	<?php if ( $popular ) : ?>
		<?php skiff_enqueue_product_card_assets(); ?>
		<section class="sk-wrap sk-sec">
			<div class="sk-sec-head">
				<h2><?php esc_html_e( 'Popular right now', 'skiff' ); ?></h2>
				<span class="sk-hair"></span>
			</div>
			<div class="sk-grid-5 sk-lim-4" id="nr-popular">
				<?php
				foreach ( $popular as $product ) {
					skiff_product_card( $product );
				}
				?>
			</div>
		</section>
	<?php endif; ?>
</div>
