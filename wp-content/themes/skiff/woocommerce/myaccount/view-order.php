<?php
/**
 * View Order
 *
 * Shows the details of a particular order on the account page.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/view-order.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * Skiff: same building blocks as the order confirmation — status chip and date, estimated
 * delivery card, "Delivery details" key/values, payment note, order updates, and the "Your Order"
 * summary (template-parts/checkout/thankyou-summary.php) with the order's actions. The default
 * order-details table is unhooked from woocommerce_view_order (inc/account.php); the hook and the
 * order-table hooks (e.g. "Order again") still fire.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.6.0
 */

defined( 'ABSPATH' ) || exit;

$notes        = $order->get_customer_order_notes();
$skiff_eta   = $order->has_status( array( 'pending', 'on-hold', 'processing' ) ) ? skiff_order_eta_label( $order ) : '';
$skiff_note  = $order->has_status( array( 'pending', 'on-hold', 'processing' ) ) ? skiff_order_payment_note( $order ) : '';
$skiff_acts  = wc_get_account_orders_actions( $order );
unset( $skiff_acts['view'] );
?>
<div class="sk-acc-view">
	<a class="sk-text-btn" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>">
		<?php echo skiff_icon( 'arrow_back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		<?php esc_html_e( 'All orders', 'skiff' ); ?>
	</a>

	<div class="sk-acc-view__head">
		<?php /* translators: %s: order number. */ ?>
		<h1 class="sk-acc__title"><?php echo esc_html( sprintf( __( 'Order #%s', 'skiff' ), $order->get_order_number() ) ); ?></h1>
		<?php echo skiff_order_status_chip( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
	</div>
	<p class="sk-muted sk-sm sk-acc-view__status">
		<?php
		echo wp_kses_post(
			apply_filters(
				'woocommerce_order_details_status',
				sprintf(
					/* translators: %s: order date. */
					esc_html__( 'Placed on %s', 'skiff' ),
					'<time datetime="' . esc_attr( $order->get_date_created() ? $order->get_date_created()->date( 'c' ) : '' ) . '">' . esc_html( $order->get_date_created() ? wc_format_datetime( $order->get_date_created(), 'j M Y' ) : '' ) . '</time>'
				),
				$order
			)
		);
		?>
	</p>

	<div class="sk-two-col">
		<div class="sk-col-main">
			<?php if ( '' !== $skiff_eta ) : ?>
				<div class="sk-oc-eta">
					<?php echo skiff_icon( 'local_shipping' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
					<span>
						<span class="sk-muted sk-sm"><?php esc_html_e( 'Estimated delivery', 'skiff' ); ?></span>
						<b><?php echo esc_html( $skiff_eta ); ?></b>
					</span>
				</div>
			<?php endif; ?>

			<div class="sk-box">
				<h3 class="sk-sum-title sk-oc-details-title"><?php esc_html_e( 'Delivery details', 'skiff' ); ?></h3>
				<dl class="sk-kvs">
					<?php foreach ( skiff_order_detail_rows( $order, false ) as $row ) : ?>
						<div class="sk-kv">
							<dt class="sk-kv__k"><?php echo esc_html( $row[0] ); ?></dt>
							<dd class="sk-kv__v"><?php echo esc_html( $row[1] ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			</div>

			<?php if ( '' !== $skiff_note ) : ?>
				<p class="sk-serif sk-muted sk-oc-pay-note"><?php echo esc_html( $skiff_note ); ?></p>
			<?php endif; ?>

			<?php if ( $notes ) : ?>
				<div class="sk-box">
					<h3 class="sk-sum-title sk-oc-details-title"><?php esc_html_e( 'Order updates', 'woocommerce' ); ?></h3>
					<ol class="woocommerce-OrderUpdates commentlist notes sk-acc-updates">
						<?php foreach ( $notes as $note ) : ?>
						<li class="woocommerce-OrderUpdate comment note">
							<p class="woocommerce-OrderUpdate-meta meta sk-muted sk-sm"><?php echo esc_html( date_i18n( _x( 'j M Y, g:i a', 'order update date format', 'skiff' ), strtotime( $note->comment_date ) ) ); ?></p>
							<div class="woocommerce-OrderUpdate-description description">
								<?php echo wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ); ?>
							</div>
						</li>
						<?php endforeach; ?>
					</ol>
				</div>
			<?php endif; ?>
		</div>

		<aside class="sk-col-side">
			<?php do_action( 'woocommerce_order_details_before_order_table', $order ); ?>
			<?php get_template_part( 'template-parts/checkout/thankyou-summary', null, array( 'order' => $order ) ); ?>

			<?php if ( $skiff_acts ) : ?>
				<div class="sk-acc-view__actions">
					<?php foreach ( $skiff_acts as $key => $action ) : ?>
						<a href="<?php echo esc_url( $action['url'] ); ?>" class="woocommerce-button sk-btn sk-btn--block <?php echo 'pay' === $key ? 'sk-btn--dark' : 'sk-btn--outline'; ?> <?php echo esc_attr( sanitize_html_class( $key ) ); ?>"><?php echo esc_html( $action['name'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php do_action( 'woocommerce_order_details_after_order_table', $order ); ?>
		</aside>
	</div>
</div>

<?php do_action( 'woocommerce_view_order', $order_id ); ?>
