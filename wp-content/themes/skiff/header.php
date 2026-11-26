<?php
/**
 * Site header — replaces Storefront's header.php.
 *
 * Opens <html>, <body>, #page and the #content wrapper that footer.php closes.
 * Markup follows the Skiff design prototype (designs/assets/js/main.js › renderHeader).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$announce_text = skiff_get_announcement_text();
$is_logged_in  = is_user_logged_in();
$user          = $is_logged_in ? wp_get_current_user() : null;
$first_name    = $user ? ( $user->first_name ? $user->first_name : $user->display_name ) : '';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#111111">
<link rel="profile" href="http://gmpg.org/xfn/11">
<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>">
<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php do_action( 'storefront_before_site' ); ?>

<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'skiff' ); ?></a>

<div id="page" class="hfeed site">
	<?php do_action( 'storefront_before_header' ); ?>

	<header id="site-header" class="sk-header" role="banner"<?php echo '' === $announce_text ? ' style="--sk-announce-h:0px"' : ''; ?>>

		<?php /* Mobile: hamburger · logo · cart, then full-width search. */ ?>
		<div class="sk-hdr-m sk-only-m">
			<div class="sk-hdr-m__row">
				<button class="sk-icon-btn" type="button" data-sk-open="menu" aria-label="<?php esc_attr_e( 'Open menu', 'skiff' ); ?>" aria-controls="menu-drawer" aria-haspopup="dialog" aria-expanded="false">
					<?php echo skiff_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				</button>
				<a class="sk-logo-m" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Skiff home', 'skiff' ); ?>">
					<?php echo skiff_get_logo( 'sk-logo-m__img' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				</a>
				<a class="sk-icon-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-sk-open="minicart" aria-label="<?php esc_attr_e( 'Open cart', 'skiff' ); ?>" aria-controls="mini-cart" aria-haspopup="dialog" aria-expanded="false">
					<?php echo skiff_icon( 'shopping_cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo skiff_get_cart_count_badge( 'm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
				</a>
			</div>
			<?php get_template_part( 'template-parts/header/search-form', null, array( 'modifier' => '' ) ); ?>
		</div>

		<?php /* Desktop: (optional) announcement bar · logo / search / Offers, PC Builder, account, cart · category bar. */ ?>
		<div class="sk-only-d">
			<?php get_template_part( 'template-parts/header/announcement-bar', null, array( 'text' => $announce_text ) ); ?>

			<div class="sk-hdr-d">
				<div class="sk-wrap sk-hdr-d__main">
					<a class="sk-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Skiff home', 'skiff' ); ?>">
						<?php echo skiff_get_logo( 'sk-logo__img' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
					</a>

					<?php get_template_part( 'template-parts/header/search-form', null, array( 'modifier' => 'sk-search--d' ) ); ?>

					<div class="sk-hdr-actions">
						<a class="sk-hdr-link sk-hdr-link--accent" href="<?php echo esc_url( skiff_get_offers_url() ); ?>">
							<?php echo skiff_icon( 'local_offer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><small><?php esc_html_e( 'Latest deals', 'skiff' ); ?></small><?php esc_html_e( 'Offers', 'skiff' ); ?></span>
						</a>
						<?php if ( '' !== skiff_get_pc_builder_url() ) : ?>
							<a class="sk-hdr-link sk-hdr-link--accent" href="<?php echo esc_url( skiff_get_pc_builder_url() ); ?>">
								<?php echo skiff_icon( 'memory' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><small><?php esc_html_e( 'Build your rig', 'skiff' ); ?></small><?php esc_html_e( 'PC Builder', 'skiff' ); ?></span>
							</a>
						<?php endif; ?>
						<?php // Signed out: Login page; signed in: My Account (skiff_get_account_url()). ?>
						<a class="sk-hdr-link" href="<?php echo esc_url( skiff_get_account_url() ); ?>" aria-label="<?php echo $is_logged_in ? esc_attr__( 'My account', 'skiff' ) : esc_attr__( 'Sign in', 'skiff' ); ?>">
							<?php echo skiff_icon( 'person' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span aria-hidden="true">
								<small>
									<?php
									if ( $is_logged_in ) {
										/* translators: %s: customer first name. */
										echo esc_html( sprintf( __( 'Hello, %s', 'skiff' ), $first_name ) );
									} else {
										esc_html_e( 'Hello there', 'skiff' );
									}
									?>
								</small>
								<?php $is_logged_in ? esc_html_e( 'Account', 'skiff' ) : esc_html_e( 'Sign in', 'skiff' ); ?>
							</span>
						</a>
						<a class="sk-hdr-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-sk-open="minicart" aria-label="<?php esc_attr_e( 'Open cart', 'skiff' ); ?>" aria-controls="mini-cart" aria-haspopup="dialog" aria-expanded="false">
							<span class="sk-hdr-cart__ic">
								<?php echo skiff_icon( 'shopping_cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php echo skiff_get_cart_count_badge( 'd' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
							</span>
							<span class="sk-hdr-cart__txt">
								<small><?php esc_html_e( 'Cart', 'skiff' ); ?></small>
								<?php echo skiff_get_cart_total_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
							</span>
						</a>
					</div>
				</div>

				<?php get_template_part( 'template-parts/header/nav-desktop' ); ?>
			</div>
		</div>

	</header><!-- #site-header -->

	<?php
	/**
	 * Functions hooked in to storefront_before_content
	 *
	 * @hooked storefront_header_widget_region - 10
	 * @hooked woocommerce_breadcrumb - 10
	 */
	do_action( 'storefront_before_content' );
	?>

	<div id="content" class="site-content" tabindex="-1">
		<div class="col-full">

		<?php
		do_action( 'storefront_content_top' );
