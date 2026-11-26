<?php
/**
 * Desktop category bar: Primary Menu, or the biggest top-level product categories when no menu
 * is assigned. One line (scrolls sideways when it doesn't fit) — no mega-menu, as in the design.
 * The full category list stays in the drawer (mobile hamburger).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$links = skiff_get_primary_links();
?>
<?php /* Not id="site-navigation": Storefront's navigation.js hides the first button inside it. */ ?>
<nav id="sk-site-navigation" class="sk-nav" aria-label="<?php esc_attr_e( 'Categories', 'skiff' ); ?>">
	<div class="sk-wrap sk-nav__in">
		<?php foreach ( $links as $link ) : ?>
			<?php
			$classes = 'sk-nav__item';
			if ( ! empty( $link['active'] ) ) {
				$classes .= ' sk-nav__item--active';
			}
			?>
			<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $link['url'] ); ?>"<?php echo ! empty( $link['active'] ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $link['title'] ); ?></a>
		<?php endforeach; ?>
	</div>
</nav>
