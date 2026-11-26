<?php
/**
 * Meta chips (stock, product code, brand, warranty) and the "Key Features" list from the short
 * description (design: product page summary). "View more info" jumps to the details tabs.
 *
 * Args: product (WC_Product).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product  = $args['product'];
$chips    = skiff_pdp_meta_chips( $product );
$features = skiff_product_key_features( $product );
?>
<?php if ( $chips ) : ?>
	<ul class="sk-pdp-chips">
		<?php foreach ( $chips as $chip ) : ?>
			<li class="sk-pdp-chip<?php echo $chip['tone'] ? ' sk-pdp-chip--' . esc_attr( $chip['tone'] ) : ''; ?>">
				<?php echo esc_html( $chip['label'] ); ?>: <b><?php echo esc_html( $chip['value'] ); ?></b>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>

<?php if ( $features ) : ?>
	<div class="sk-pdp-feats">
		<h2 class="sk-pdp-feats__title"><?php esc_html_e( 'Key Features', 'skiff' ); ?></h2>
		<ul>
			<?php foreach ( $features as $feature ) : ?>
				<li><?php echo esc_html( $feature ); ?></li>
			<?php endforeach; ?>
		</ul>
		<a class="sk-pdp-feats__more" href="#pdp-tabs"><?php esc_html_e( 'View more info', 'skiff' ); ?></a>
	</div>
<?php endif; ?>
