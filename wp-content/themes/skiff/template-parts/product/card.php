<?php
/**
 * Product card (design: designs/skiff-redesign — image, badge, name, key features, centred
 * price over a divider, full-width "Buy Now").
 *
 * Expects $args['product'] (WC_Product). Render with skiff_product_card( $product ),
 * and make sure skiff_enqueue_product_card_assets() runs on pages that print cards.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = isset( $args['product'] ) ? $args['product'] : null;
if ( ! $product instanceof WC_Product ) {
	return;
}

$name     = $product->get_name();
$url      = $product->get_permalink();
$prices   = skiff_product_card_prices( $product );
$cta      = skiff_product_card_cta( $product );
$features = skiff_product_key_features( $product, (int) apply_filters( 'skiff_card_feature_limit', 4 ) );
$in_stock = $product->is_in_stock();
$image    = $product->get_image(
	'woocommerce_thumbnail',
	array(
		'alt'      => $name,
		'loading'  => 'lazy',
		'decoding' => 'async',
	)
);
?>
<article class="sk-card<?php echo $in_stock ? '' : ' sk-card--out'; ?>">
	<div class="sk-card__media">
		<a class="sk-card__img" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $name ); ?>">
			<?php echo wp_kses_post( $image ); ?>
		</a>
		<?php if ( ! $in_stock ) : ?>
			<span class="sk-card__badge sk-card__badge--out"><?php esc_html_e( 'Sold out', 'skiff' ); ?></span>
		<?php elseif ( $prices['save'] > 0 ) : ?>
			<?php /* translators: %s: amount saved. */ ?>
			<span class="sk-card__badge sk-card__badge--save"><?php echo wp_kses_post( sprintf( __( 'Save %s', 'skiff' ), wc_price( $prices['save'] ) ) ); ?></span>
		<?php elseif ( skiff_product_is_new( $product ) ) : ?>
			<span class="sk-card__badge sk-card__badge--new"><?php esc_html_e( 'New', 'skiff' ); ?></span>
		<?php endif; ?>
	</div>

	<div class="sk-card__body">
		<a class="sk-card__title" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a>

		<?php if ( $features ) : ?>
			<ul class="sk-card__feats">
				<?php foreach ( $features as $feature ) : ?>
					<li><?php echo esc_html( $feature ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( ! skiff_catalogue_mode() ) : ?>
		<div class="sk-price">
			<span class="sk-price__now">
				<?php
				if ( $prices['from'] ) {
					/* translators: %s: lowest price. */
					echo wp_kses_post( sprintf( __( 'From %s', 'skiff' ), wc_price( $prices['now'] ) ) );
				} else {
					echo wp_kses_post( wc_price( $prices['now'] ) );
				}
				?>
			</span>
			<?php if ( $prices['old'] ) : ?>
				<span class="sk-price__old"><?php echo wp_kses_post( wc_price( $prices['old'] ) ); ?></span>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ( $cta['ajax'] ) : ?>
			<a
				class="sk-card__add add_to_cart_button ajax_add_to_cart product_type_<?php echo esc_attr( $product->get_type() ); ?>"
				href="<?php echo esc_url( $cta['url'] ); ?>"
				data-quantity="1"
				data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
				data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
				<?php /* translators: %s: product name. */ ?>
				data-success_message="<?php echo esc_attr( sprintf( __( '“%s” has been added to your cart', 'skiff' ), $name ) ); ?>"
				<?php /* translators: %s: product name. */ ?>
				aria-label="<?php echo esc_attr( sprintf( __( 'Add “%s” to your cart', 'skiff' ), $name ) ); ?>"
				rel="nofollow"
			>
				<?php echo skiff_icon( $cta['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<span><?php echo esc_html( $cta['label'] ); ?></span>
			</a>
		<?php elseif ( ! $in_stock ) : ?>
			<span class="sk-card__add is-disabled" aria-disabled="true"><span><?php echo esc_html( $cta['label'] ); ?></span></span>
		<?php else : ?>
			<a class="sk-card__add" href="<?php echo esc_url( $cta['url'] ); ?>">
				<?php echo skiff_icon( $cta['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<span><?php echo esc_html( $cta['label'] ); ?></span>
			</a>
		<?php endif; ?>
	</div>
</article>
