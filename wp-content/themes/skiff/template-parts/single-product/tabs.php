<?php
/**
 * Tabs: Description · Specifications · Delivery & Returns (role=tablist/tab/tabpanel).
 * Without JS every panel is visible; single-product.js turns them into tabs
 * (click, ←/→/Home/End, roving tabindex).
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'];
$specs   = skiff_pdp_specs( $product );
$note    = skiff_pdp_description_note();
$has_dsc = '' !== trim( (string) $product->get_description() ) || '' !== $note;

$tabs = array();
if ( $has_dsc ) {
	$tabs['desc'] = __( 'Description', 'skiff' );
}
if ( $specs ) {
	$tabs['specs'] = __( 'Specifications', 'skiff' );
}
$tabs['ship'] = __( 'Delivery & Returns', 'skiff' );

$first = array_key_first( $tabs );
?>
<section class="sk-wrap sk-sec" aria-label="<?php esc_attr_e( 'Product details', 'skiff' ); ?>">
	<div class="sk-tabs" id="pdp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Product details', 'skiff' ); ?>">
		<?php foreach ( $tabs as $key => $label ) : ?>
			<?php $on = $key === $first; ?>
			<button type="button" class="sk-tab-btn<?php echo $on ? ' is-on' : ''; ?>" role="tab" id="tab-btn-<?php echo esc_attr( $key ); ?>" aria-controls="tab-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $on ? 'true' : 'false'; ?>" tabindex="<?php echo $on ? '0' : '-1'; ?>" data-tab="tab-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
		<?php endforeach; ?>
	</div>

	<?php if ( isset( $tabs['desc'] ) ) : ?>
		<div class="sk-tab-panel" id="tab-desc" role="tabpanel" aria-labelledby="tab-btn-desc" tabindex="0">
			<?php the_content(); ?>
			<?php if ( '' !== $note ) : ?>
				<p><?php echo esc_html( $note ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( isset( $tabs['specs'] ) ) : ?>
		<div class="sk-tab-panel" id="tab-specs" role="tabpanel" aria-labelledby="tab-btn-specs" tabindex="0">
			<dl class="sk-specs">
				<?php foreach ( $specs as $row ) : ?>
					<dt class="sk-specs__k"><?php echo esc_html( $row[0] ); ?></dt>
					<dd class="sk-specs__v"><?php echo esc_html( $row[1] ); ?></dd>
				<?php endforeach; ?>
			</dl>
		</div>
	<?php endif; ?>

	<div class="sk-tab-panel" id="tab-ship" role="tabpanel" aria-labelledby="tab-btn-ship" tabindex="0">
		<?php echo wp_kses_post( wpautop( esc_html( skiff_delivery_settings()['returns_text'] ) ) ); ?>
	</div>
</section>
