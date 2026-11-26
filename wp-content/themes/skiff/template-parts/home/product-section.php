<?php
/**
 * Homepage product section: heading with gold hairline + "View all", then a 5-column grid.
 * Renders nothing when there are no products.
 *
 * Args: id (grid element id), title, url ("View all"; omitted when empty),
 *       products (WC_Product[]), limit ('lim-6'|'lim-4' — cards shown on mobile).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$args = wp_parse_args(
	$args,
	array(
		'id'       => '',
		'title'    => '',
		'url'      => '',
		'products' => array(),
		'limit'    => 'lim-6',
	)
);
if ( empty( $args['products'] ) ) {
	return;
}
?>
<section class="sk-wrap sk-sec">
	<div class="sk-sec-head">
		<h2><?php echo esc_html( $args['title'] ); ?></h2>
		<span class="sk-hair"></span>
		<?php if ( $args['url'] ) : ?>
			<a class="sk-view-all" href="<?php echo esc_url( $args['url'] ); ?>">
				<?php esc_html_e( 'View all', 'skiff' ); ?><?php echo skiff_icon( 'chevron_right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</a>
		<?php endif; ?>
	</div>
	<div class="sk-grid-5 sk-<?php echo esc_attr( $args['limit'] ); ?>"<?php echo $args['id'] ? ' id="' . esc_attr( $args['id'] ) . '"' : ''; ?>>
		<?php
		foreach ( $args['products'] as $product ) {
			skiff_product_card( $product );
		}
		?>
	</div>
</section>
