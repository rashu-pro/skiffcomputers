<?php
/**
 * Listing title + intro (design: .shop-title), and on a category page the subcategory chips.
 *
 * Args: title, intro (optional), subcats (optional: array of name/url, skiff_shop_subcategories()).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title   = isset( $args['title'] ) ? (string) $args['title'] : '';
$intro   = isset( $args['intro'] ) ? (string) $args['intro'] : '';
$subcats = isset( $args['subcats'] ) ? (array) $args['subcats'] : array();
?>
<div class="sk-shop-title">
	<h1 id="shop-title"><?php echo esc_html( $title ); ?></h1>
	<?php if ( $subcats ) : ?>
		<nav class="sk-subcats" aria-label="<?php esc_attr_e( 'Subcategories', 'skiff' ); ?>">
			<?php foreach ( $subcats as $subcat ) : ?>
				<a class="sk-chip sk-chip--sm" href="<?php echo esc_url( $subcat['url'] ); ?>"><?php echo esc_html( $subcat['name'] ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
</div>
