<?php
/**
 * Homepage "Featured Products" with category tabs. Every tab's grid is printed (server-side, so
 * it works without JS: only the first is visible); home.js switches tabs.
 * Data: skiff_home_get_featured_tabs() (inc/home.php).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tabs = skiff_home_get_featured_tabs();
if ( ! $tabs ) {
	return;
}
?>
<section class="sk-wrap sk-sec sk-ftabs" aria-labelledby="sk-ftabs-title" data-sk-tabs>
	<div class="sk-sec-head sk-ftabs__head">
		<div>
			<h2 id="sk-ftabs-title"><?php esc_html_e( 'Featured Products', 'skiff' ); ?></h2>
			<p><?php esc_html_e( 'Check & get your desired product', 'skiff' ); ?></p>
		</div>
		<?php if ( count( $tabs ) > 1 ) : ?>
			<div class="sk-ftabs__list" role="tablist" aria-label="<?php esc_attr_e( 'Filter featured products', 'skiff' ); ?>">
				<?php foreach ( $tabs as $i => $tab ) : ?>
					<button class="sk-chip-tab<?php echo $i ? '' : ' is-on'; ?>" type="button" role="tab" id="sk-ftab-<?php echo esc_attr( $tab['key'] ); ?>" aria-controls="sk-fpanel-<?php echo esc_attr( $tab['key'] ); ?>" aria-selected="<?php echo $i ? 'false' : 'true'; ?>"<?php echo $i ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $tab['label'] ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php foreach ( $tabs as $i => $tab ) : ?>
		<div class="sk-ftabs__panel" role="tabpanel" id="sk-fpanel-<?php echo esc_attr( $tab['key'] ); ?>" aria-labelledby="sk-ftab-<?php echo esc_attr( $tab['key'] ); ?>"<?php echo $i ? ' hidden' : ''; ?>>
			<div class="sk-grid-5">
				<?php
				foreach ( $tab['products'] as $product ) {
					skiff_product_card( $product );
				}
				?>
			</div>
			<div class="sk-ftabs__more">
				<a class="sk-btn sk-btn--outline" href="<?php echo esc_url( $tab['url'] ); ?>"><?php esc_html_e( 'View all products', 'skiff' ); ?></a>
			</div>
		</div>
	<?php endforeach; ?>
</section>
