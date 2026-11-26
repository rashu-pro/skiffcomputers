<?php
/**
 * Confirmation hero (design .oc-hero): petal icon, gold tagline, "Thank you, <first name>",
 * message, "Order #SK-…" and the gold rule.
 *
 * Args: order (WC_Order).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order = $args['order'];
$first = trim( $order->get_billing_first_name() );
?>
<section class="sk-wrap sk-oc-hero">
	<img class="sk-oc-hero__petal" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/icon.svg' ); ?>" width="72" height="84" alt="">
	<span class="sk-tagline"><?php esc_html_e( 'SKIFF COMPUTERS', 'skiff' ); ?></span>
	<h1>
		<?php
		/* translators: %s: customer's first name. */
		echo esc_html( '' !== $first ? sprintf( __( 'Thank you, %s', 'skiff' ), $first ) : __( 'Thank you', 'skiff' ) );
		?>
	</h1>
	<p><?php echo esc_html( apply_filters( 'skiff_thankyou_message', __( 'Your order is confirmed and our team is wrapping it with care. We’ll call you shortly to confirm delivery.', 'skiff' ), $order ) ); ?></p>
</section>
