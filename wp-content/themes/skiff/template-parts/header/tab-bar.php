<?php
/**
 * Mobile bottom tab bar: Home · Categories (opens the drawer) · Cart · Account ("Sign in" → Login
 * page when signed out).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! skiff_show_tabbar() ) {
	return;
}

$active = skiff_get_active_tab();
$tabs   = array(
	'home'       => array(
		'icon'  => 'home',
		'label' => __( 'Home', 'skiff' ),
		'url'   => home_url( '/' ),
		'attrs' => '',
	),
	'categories' => array(
		'icon'  => 'grid_view',
		'label' => __( 'Categories', 'skiff' ),
		'url'   => wc_get_page_permalink( 'shop' ),
		'attrs' => ' data-sk-open="menu" aria-controls="menu-drawer" aria-haspopup="dialog" aria-expanded="false"',
	),
	'cart'       => array(
		'icon'  => 'shopping_cart',
		'label' => __( 'Cart', 'skiff' ),
		'url'   => wc_get_cart_url(),
		'attrs' => '',
	),
	'account'    => array(
		'icon'  => 'person',
		'label' => is_user_logged_in() ? __( 'Account', 'skiff' ) : __( 'Sign in', 'skiff' ),
		'url'   => skiff_get_account_url(),
		'attrs' => '',
	),
);
?>
<nav class="sk-tabbar sk-only-m" aria-label="<?php esc_attr_e( 'Primary', 'skiff' ); ?>">
	<?php foreach ( $tabs as $key => $tab ) : ?>
		<?php $is_on = ( $key === $active ); ?>
		<a class="sk-tab<?php echo $is_on ? ' sk-tab--on' : ''; ?>" href="<?php echo esc_url( $tab['url'] ); ?>"<?php echo $tab['attrs']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attributes. ?><?php echo $is_on ? ' aria-current="page"' : ''; ?>>
			<span class="sk-tab__ic">
				<?php echo skiff_icon( $tab['icon'], $is_on ? 'sk-ms--fill' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<?php
				if ( 'cart' === $key ) {
					echo skiff_get_cart_count_badge( 'tab' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
				}
				?>
			</span>
			<?php echo esc_html( $tab['label'] ); ?>
		</a>
	<?php endforeach; ?>
</nav>
