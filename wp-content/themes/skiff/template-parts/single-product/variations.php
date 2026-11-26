<?php
/**
 * Variation attributes for the variations_form. Colour attributes show round swatches with
 * "Colour: <name>"; every attribute keeps WooCommerce's <select> (wc_dropdown_variation_attribute_options)
 * so wc-add-to-cart-variation.js can resolve the variation. With JS the colour selects are hidden
 * and driven by the swatches; without JS the selects are used directly.
 *
 * Args: product (WC_Product_Variable), variations (available variations).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product    = $args['product'];
$attributes = skiff_pdp_variation_attributes( $product );
if ( ! $attributes ) {
	return;
}
?>
<div class="variations sk-variants" id="pdp-variants">
	<?php foreach ( $attributes as $attr ) : ?>
		<?php
		$selected = $product->get_variation_default_attribute( $attr['name'] );
		$sel_name = '';
		foreach ( $attr['swatches'] as $sw ) {
			if ( $sw['value'] === $selected ) {
				$sel_name = $sw['label'];
			}
		}
		$select_id = sanitize_title( $attr['name'] );
		?>
		<div class="sk-variant<?php echo $attr['colour'] ? ' sk-variant--colour' : ''; ?>" data-attribute="<?php echo esc_attr( $attr['field'] ); ?>">
			<?php if ( $attr['colour'] && $attr['swatches'] ) : ?>
				<span class="sk-variant__label" id="<?php echo esc_attr( $select_id ); ?>-label">
					<?php echo esc_html( $attr['label'] ); ?>: <b data-variant-name><?php echo esc_html( $sel_name ); ?></b>
				</span>
				<div class="sk-swatches" role="group" aria-labelledby="<?php echo esc_attr( $select_id ); ?>-label" data-swatches hidden>
					<?php foreach ( $attr['swatches'] as $sw ) : ?>
						<?php $on = $sw['value'] === $selected; ?>
						<button
							type="button"
							class="sk-swatch sk-swatch--lg<?php echo $on ? ' is-on' : ''; ?><?php echo $sw['in_stock'] ? '' : ' is-oos'; ?>"
							data-value="<?php echo esc_attr( $sw['value'] ); ?>"
							data-label="<?php echo esc_attr( $sw['label'] ); ?>"
							<?php /* translators: %s: colour name. */ ?>
							aria-label="<?php echo esc_attr( $sw['in_stock'] ? $sw['label'] : sprintf( __( '%s (out of stock)', 'skiff' ), $sw['label'] ) ); ?>"
							aria-pressed="<?php echo $on ? 'true' : 'false'; ?>"
							<?php if ( $sw['hex'] ) : ?>
								style="--sk-swatch: <?php echo esc_attr( $sw['hex'] ); ?>"
							<?php endif; ?>
						></button>
					<?php endforeach; ?>
				</div>
				<div class="sk-variant__select" data-swatch-select>
			<?php else : ?>
				<label class="sk-variant__label" for="<?php echo esc_attr( $select_id ); ?>"><?php echo esc_html( $attr['label'] ); ?></label>
				<div class="sk-variant__select">
			<?php endif; ?>
				<?php
				wc_dropdown_variation_attribute_options(
					array(
						'options'   => $attr['options'],
						'attribute' => $attr['name'],
						'product'   => $product,
						'selected'  => $selected,
						'class'     => 'sk-select',
					)
				);
				?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
