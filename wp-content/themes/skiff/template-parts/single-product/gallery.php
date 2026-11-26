<?php
/**
 * Product gallery: thumbnails, main image (opens the PhotoSwipe lightbox), "New" ribbon,
 * prev/next and "1 / 4" counter. Thumbs, arrows and counter only appear
 * with more than one image. Behaviour: single-product.js (thumbs, arrows, swipe, keys).
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'];
$images  = skiff_pdp_gallery_images( $product );
$name    = $product->get_name();
$count   = count( $images );
$first   = $images ? $images[0] : null;
?>
<div class="sk-gallery<?php echo $count > 1 ? ' has-thumbs' : ''; ?>" id="pdp-gallery" data-gallery aria-label="<?php esc_attr_e( 'Product images', 'skiff' ); ?>" role="region">
	<?php if ( $count > 1 ) : ?>
		<div class="sk-thumbs" id="pdp-thumbs">
			<?php foreach ( $images as $i => $image ) : ?>
				<?php /* translators: %d: image number. */ ?>
				<button type="button" class="sk-thumb<?php echo 0 === $i ? ' is-on' : ''; ?>" data-shot="<?php echo esc_attr( $i ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Image %d', 'skiff' ), $i + 1 ) ); ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>">
					<?php
					echo wp_get_attachment_image(
						$image['id'],
						'woocommerce_gallery_thumbnail',
						false,
						array(
							'alt'     => '',
							'loading' => 'lazy',
						)
					);
					?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="sk-g-main">
		<?php if ( $first ) : ?>
			<a class="sk-g-main__link" href="<?php echo esc_url( $first['full'] ); ?>" data-lightbox aria-label="<?php esc_attr_e( 'View larger image', 'skiff' ); ?>">
				<?php
				echo wp_get_attachment_image(
					$first['id'],
					'woocommerce_single',
					false,
					array(
						'id'            => 'pdp-main-img',
						'alt'           => $name,
						'sizes'         => $first['sizes'],
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					)
				);
				?>
			</a>
		<?php else : ?>
			<?php echo wc_placeholder_img( 'woocommerce_single', array( 'id' => 'pdp-main-img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce markup. ?>
		<?php endif; ?>

		<?php if ( skiff_product_is_new( $product ) ) : ?>
			<span class="sk-card__ribbon sk-g-ribbon" id="pdp-ribbon"><?php esc_html_e( 'New', 'skiff' ); ?></span>
		<?php endif; ?>

		<?php if ( $count > 1 ) : ?>
			<button class="sk-g-nav sk-g-nav--prev" type="button" id="pdp-prev" data-shot-step="-1" aria-label="<?php esc_attr_e( 'Previous image', 'skiff' ); ?>">
				<?php echo skiff_icon( 'chevron_left' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</button>
			<button class="sk-g-nav sk-g-nav--next" type="button" id="pdp-next" data-shot-step="1" aria-label="<?php esc_attr_e( 'Next image', 'skiff' ); ?>">
				<?php echo skiff_icon( 'chevron_right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</button>
			<span class="sk-g-no" id="pdp-shot-no" aria-live="polite"><?php echo esc_html( '1 / ' . $count ); ?></span>
		<?php endif; ?>
	</div>

	<?php if ( $images ) : ?>
		<script type="application/json" id="pdp-gallery-data"><?php echo wp_json_encode( $images, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ); ?></script>
	<?php endif; ?>
</div>
