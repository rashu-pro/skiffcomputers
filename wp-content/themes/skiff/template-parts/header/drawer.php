<?php
/**
 * Mobile / "All categories" slide-out menu drawer.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$links = skiff_get_primary_links();
?>
<div class="sk-overlay" id="menu-drawer" aria-hidden="true">
	<div class="sk-scrim" data-sk-close></div>
	<aside class="sk-panel sk-panel--left" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'skiff' ); ?>">
		<div class="sk-panel__head">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Skiff home', 'skiff' ); ?>">
				<?php echo skiff_get_logo( 'sk-panel__logo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</a>
			<button class="sk-icon-btn" type="button" data-sk-close aria-label="<?php esc_attr_e( 'Close menu', 'skiff' ); ?>">
				<?php echo skiff_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</button>
		</div>

		<div class="sk-panel__label"><?php esc_html_e( 'Shop by category', 'skiff' ); ?></div>
		<nav class="sk-drawer-list" aria-label="<?php esc_attr_e( 'Shop by category', 'skiff' ); ?>">
			<?php foreach ( $links as $link ) : ?>
				<a class="sk-drawer-link" href="<?php echo esc_url( $link['url'] ); ?>"<?php echo ! empty( $link['active'] ) ? ' aria-current="page"' : ''; ?>>
					<span class="sk-dot-ic sk-dot-ic--<?php echo esc_attr( $link['tone'] ); ?>"><?php echo skiff_icon( $link['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
					<span class="sk-grow"><?php echo esc_html( $link['title'] ); ?></span>
					<?php echo skiff_icon( 'chevron_right', 'sk-drawer-link__chev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="sk-drawer-div"></div>

		<nav class="sk-drawer-list" aria-label="<?php esc_attr_e( 'Account', 'skiff' ); ?>">
			<a class="sk-drawer-link" href="<?php echo esc_url( skiff_get_account_url() ); ?>">
				<?php echo skiff_icon( 'person', 'sk-drawer-link__acc' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<span class="sk-grow"><?php esc_html_e( 'My Account', 'skiff' ); ?></span>
			</a>
			<a class="sk-drawer-link" href="<?php echo esc_url( skiff_get_track_order_url() ); ?>">
				<?php echo skiff_icon( 'local_shipping', 'sk-drawer-link__acc' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<span class="sk-grow"><?php esc_html_e( 'Track Order', 'skiff' ); ?></span>
			</a>
		</nav>

		<div class="sk-panel__foot"><?php esc_html_e( 'SKIFF COMPUTERS', 'skiff' ); ?></div>
	</aside>
</div>
