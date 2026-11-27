<?php
/**
 * Desktop category bar: Primary Menu, or the biggest top-level product categories when no menu
 * is assigned. One line; menu sub-items open as a dropdown under the item, and deeper levels
 * as flyouts to the side (hover or keyboard focus, CSS only). Items in the right half of the bar
 * open their dropdown and flyouts towards the left so they stay on screen.
 * The full category list stays in the drawer (mobile hamburger).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$links = skiff_get_primary_links();
$count = count( $links );

/**
 * Prints a dropdown / flyout list and its nested lists.
 *
 * @param array<int,array> $items Links with title, url, children.
 */
$skiff_nav_sub = function ( array $items ) use ( &$skiff_nav_sub ) {
	?>
	<ul class="sk-nav__sub">
		<?php foreach ( $items as $item ) : ?>
			<?php $has_sub = ! empty( $item['children'] ); ?>
			<li class="sk-nav__subli<?php echo $has_sub ? ' has-sub' : ''; ?>">
				<a class="sk-nav__sublink" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $has_sub ? ' aria-haspopup="true"' : ''; ?>><?php echo esc_html( $item['title'] ); ?></a>
				<?php
				if ( $has_sub ) {
					$skiff_nav_sub( $item['children'] );
				}
				?>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
};
?>
<?php /* Not id="site-navigation": Storefront's navigation.js hides the first button inside it. */ ?>
<nav id="sk-site-navigation" class="sk-nav" aria-label="<?php esc_attr_e( 'Categories', 'skiff' ); ?>">
	<ul class="sk-wrap sk-nav__in">
		<?php foreach ( $links as $i => $link ) : ?>
			<?php
			$classes = 'sk-nav__item';
			if ( ! empty( $link['active'] ) ) {
				$classes .= ' sk-nav__item--active';
			}
			$has_sub  = ! empty( $link['children'] );
			$li_class = 'sk-nav__li';
			if ( $has_sub ) {
				$li_class .= ' has-sub';
			}
			if ( $i >= $count / 2 ) {
				$li_class .= ' sk-nav__li--end';
			}
			?>
			<li class="<?php echo esc_attr( $li_class ); ?>">
				<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $link['url'] ); ?>"<?php echo ! empty( $link['active'] ) ? ' aria-current="page"' : ''; ?><?php echo $has_sub ? ' aria-haspopup="true"' : ''; ?>><?php echo esc_html( $link['title'] ); ?></a>
				<?php
				if ( $has_sub ) {
					$skiff_nav_sub( $link['children'] );
				}
				?>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
