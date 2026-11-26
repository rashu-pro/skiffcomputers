<?php
/**
 * My Account navigation
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/navigation.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: sidebar box (desktop) with "Hello, name" + "Verified account" badge and the menu in
 * groups (Manage account › My profile, Address book · My orders · Log out); on mobile the greeting
 * sits above a scrolling chip row of every link. Items/URLs/classes come from WooCommerce
 * (wc_get_account_menu_items, filtered + grouped in inc/account.php).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$skiff_user     = wp_get_current_user();
$skiff_name     = trim( $skiff_user->first_name . ' ' . $skiff_user->last_name );
$skiff_name     = '' !== $skiff_name ? $skiff_name : $skiff_user->display_name;
$skiff_verified = skiff_account_email_verified( $skiff_user->ID );
$skiff_tree     = skiff_account_menu_tree( wc_get_account_menu_items() );

do_action( 'woocommerce_before_account_navigation' );
?>

<nav class="woocommerce-MyAccount-navigation sk-acc__nav" aria-label="<?php esc_html_e( 'Account pages', 'woocommerce' ); ?>">
	<div class="sk-acc-nav__hello">
		<span class="sk-muted sk-sm"><?php esc_html_e( 'Hello,', 'skiff' ); ?></span>
		<b><?php echo esc_html( $skiff_name ); ?></b>
		<?php if ( $skiff_verified ) : ?>
			<span class="sk-acc-badge">
				<?php echo skiff_icon( 'verified', 'sk-ms--fill' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				<?php esc_html_e( 'Verified account', 'skiff' ); ?>
			</span>
		<?php endif; ?>
	</div>

	<ul class="sk-acc-nav">
		<?php foreach ( $skiff_tree as $endpoint => $item ) : ?>
			<?php $current = wc_is_current_account_menu_item( $endpoint ); ?>
			<li class="<?php echo wc_get_account_menu_item_classes( $endpoint ); ?><?php echo $item['children'] ? ' sk-acc-nav__group' : ''; ?>">
				<a class="sk-acc-nav__link<?php echo $current ? ' is-on' : ''; ?>" href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php echo $current ? 'aria-current="page"' : ''; ?>>
					<?php echo skiff_icon( skiff_account_menu_icon( $endpoint ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
					<span><?php echo esc_html( $item['label'] ); ?></span>
				</a>
				<?php if ( $item['children'] ) : ?>
					<ul class="sk-acc-nav__sub">
						<?php foreach ( $item['children'] as $child => $label ) : ?>
							<?php $child_on = wc_is_current_account_menu_item( $child ); ?>
							<li class="<?php echo wc_get_account_menu_item_classes( $child ); ?>">
								<a class="sk-acc-nav__link sk-acc-nav__link--sub<?php echo $child_on ? ' is-on' : ''; ?>" href="<?php echo esc_url( wc_get_account_endpoint_url( $child ) ); ?>" <?php echo $child_on ? 'aria-current="page"' : ''; ?>>
									<?php echo skiff_icon( skiff_account_menu_icon( $child ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
									<span><?php echo esc_html( $label ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
