<?php
/**
 * My Account Dashboard
 *
 * Shows the first intro screen on the account dashboard.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/dashboard.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: one white box — "Manage account" heading with a Change password link, the Personal
 * profile and Address book cards side by side (Edit / Add links), and a Recent orders table
 * (stacked rows on mobile) or a short empty line. Data: inc/account.php. The dashboard hooks are kept.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     4.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$skiff_profile = skiff_account_dashboard_profile( $current_user );
$skiff_recent  = skiff_account_recent_orders( 5 );
$skiff_profile_url = wc_get_account_endpoint_url( 'edit-account' );
$skiff_address_url = wc_get_account_endpoint_url( 'edit-address' );
?>
<div class="sk-box sk-acc-dash">

	<header class="sk-acc-dash__head">
		<h1 class="sk-acc__title"><?php esc_html_e( 'Manage account', 'skiff' ); ?></h1>
		<a class="sk-link-btn" href="<?php echo esc_url( $skiff_profile_url . '#password_current' ); ?>"><?php esc_html_e( 'Change password', 'skiff' ); ?></a>
	</header>

	<div class="sk-acc-dash__cards">
		<section class="sk-acc-dash__card" aria-labelledby="sk-acc-profile">
			<header class="sk-acc-dash__card-head">
				<h2 id="sk-acc-profile"><?php esc_html_e( 'Personal profile', 'skiff' ); ?></h2>
				<a class="sk-link-btn" href="<?php echo esc_url( $skiff_profile_url ); ?>"><?php esc_html_e( 'Edit', 'skiff' ); ?></a>
			</header>
			<p class="sk-acc-dash__name"><?php echo esc_html( $skiff_profile['name'] ); ?></p>
			<p class="sk-muted"><?php echo esc_html( $skiff_profile['email'] ); ?></p>
			<?php if ( '' !== $skiff_profile['phone'] ) : ?>
				<p class="sk-muted"><?php echo esc_html( $skiff_profile['phone'] ); ?></p>
			<?php endif; ?>
		</section>

		<section class="sk-acc-dash__card" aria-labelledby="sk-acc-address">
			<header class="sk-acc-dash__card-head">
				<h2 id="sk-acc-address"><?php esc_html_e( 'Address book', 'skiff' ); ?></h2>
				<a class="sk-link-btn" href="<?php echo esc_url( $skiff_address_url ); ?>"><?php '' !== $skiff_profile['address'] ? esc_html_e( 'Edit', 'skiff' ) : esc_html_e( 'Add', 'skiff' ); ?></a>
			</header>
			<?php if ( '' !== $skiff_profile['address'] ) : ?>
				<p class="sk-acc-dash__label"><?php esc_html_e( 'Delivery address', 'skiff' ); ?></p>
				<address><?php echo wp_kses_post( $skiff_profile['address'] ); ?></address>
			<?php else : ?>
				<p class="sk-muted"><?php esc_html_e( 'Please add your delivery address — we’ll fill it in for you at checkout.', 'skiff' ); ?></p>
			<?php endif; ?>
		</section>
	</div>

	<section class="sk-acc-dash__orders" aria-labelledby="sk-acc-recent">
		<header class="sk-acc-dash__orders-head">
			<h2 id="sk-acc-recent"><?php esc_html_e( 'Recent orders', 'skiff' ); ?></h2>
			<?php if ( $skiff_recent ) : ?>
				<a class="sk-link-btn" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'View all', 'skiff' ); ?></a>
			<?php endif; ?>
		</header>

		<?php if ( $skiff_recent ) : ?>
			<table class="sk-acc-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Order no.', 'skiff' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Date', 'skiff' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Item(s)', 'skiff' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Amount', 'skiff' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'skiff' ); ?></th>
						<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'skiff' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $skiff_recent as $skiff_order ) : ?>
						<?php $skiff_row = skiff_account_order_card_data( $skiff_order ); ?>
						<tr>
							<td data-label="<?php esc_attr_e( 'Order no.', 'skiff' ); ?>">
								<a class="sk-acc-table__no" href="<?php echo esc_url( $skiff_row['url'] ); ?>">#<?php echo esc_html( $skiff_row['number'] ); ?></a>
							</td>
							<td data-label="<?php esc_attr_e( 'Date', 'skiff' ); ?>">
								<time datetime="<?php echo esc_attr( $skiff_row['iso'] ); ?>"><?php echo esc_html( $skiff_row['date'] ); ?></time>
							</td>
							<td data-label="<?php esc_attr_e( 'Item(s)', 'skiff' ); ?>">
								<span class="sk-acc-table__items">
									<?php foreach ( array_slice( $skiff_row['thumbs'], 0, 3 ) as $skiff_thumb ) : ?>
										<span class="sk-co-img"><?php echo wp_kses_post( $skiff_thumb ); ?></span>
									<?php endforeach; ?>
									<?php /* translators: %s: number of items. */ ?>
									<span class="sk-muted sk-sm"><?php echo esc_html( sprintf( _n( '%s item', '%s items', $skiff_row['count'], 'skiff' ), number_format_i18n( $skiff_row['count'] ) ) ); ?></span>
								</span>
							</td>
							<td data-label="<?php esc_attr_e( 'Amount', 'skiff' ); ?>"><b><?php echo wp_kses_post( $skiff_row['total'] ); ?></b></td>
							<td data-label="<?php esc_attr_e( 'Status', 'skiff' ); ?>"><?php echo $skiff_row['status']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in skiff_order_status_chip(). ?></td>
							<td class="sk-acc-table__actions">
								<?php foreach ( array_intersect_key( $skiff_row['actions'], array_flip( array( 'pay', 'view' ) ) ) as $skiff_key => $skiff_action ) : ?>
									<a href="<?php echo esc_url( $skiff_action['url'] ); ?>" class="sk-link-btn <?php echo esc_attr( sanitize_html_class( $skiff_key ) ); ?>"><?php echo esc_html( $skiff_action['name'] ); ?></a>
								<?php endforeach; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="sk-acc-dash__empty">
				<span class="sk-muted"><?php esc_html_e( 'You haven’t placed an order yet.', 'skiff' ); ?></span>
				<a class="sk-link-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Start shopping', 'skiff' ); ?></a>
			</p>
		<?php endif; ?>
	</section>

</div>

<?php
	/**
	 * My Account dashboard.
	 *
	 * @since 2.6.0
	 */
	do_action( 'woocommerce_account_dashboard' );

	/**
	 * Deprecated woocommerce_before_my_account action.
	 *
	 * @deprecated 2.6.0
	 */
	do_action( 'woocommerce_before_my_account' );

	/**
	 * Deprecated woocommerce_after_my_account action.
	 *
	 * @deprecated 2.6.0
	 */
	do_action( 'woocommerce_after_my_account' );

/* Omit closing PHP tag at the end of PHP files to avoid "headers already sent" issues. */
