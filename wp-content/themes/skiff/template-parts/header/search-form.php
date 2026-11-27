<?php
/**
 * WooCommerce product search form.
 *
 * @var array $args { modifier: string } Extra BEM modifier class (sk-search--d for desktop).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$modifier   = isset( $args['modifier'] ) ? (string) $args['modifier'] : '';
$is_desktop = '' !== $modifier;
?>
<form class="sk-search <?php echo esc_attr( $modifier ); ?>" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<input type="search" name="s" value="" placeholder="<?php esc_attr_e( 'Search for products, brands, model numbers…', 'skiff' ); ?>" aria-label="<?php esc_attr_e( 'Search products', 'skiff' ); ?>">
	<input type="hidden" name="post_type" value="product">
	<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'skiff' ); ?>">
		<?php echo skiff_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</button>
</form>
