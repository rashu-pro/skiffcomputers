<?php
/**
 * Homepage Flash Deals: on-sale products in a horizontal row with a countdown
 * to the nearest sale end date. Hidden when nothing is on sale.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$products = skiff_home_get_flash_products();
if ( ! $products ) {
	return;
}
$end = skiff_home_get_flash_end( $products );
?>
<section class="sk-wrap sk-sec-md">
	<div class="sk-flash">
		<div class="sk-sec-head sk-sec-head--wrap">
			<h2><?php esc_html_e( 'Flash Deals', 'skiff' ); ?></h2>
			<div class="sk-countdown" data-sk-countdown="<?php echo esc_attr( $end * 1000 ); ?>" aria-label="<?php esc_attr_e( 'Deal ends in', 'skiff' ); ?>">
				<span class="sk-countdown__lbl"><?php esc_html_e( 'Ends in', 'skiff' ); ?></span><span class="sk-cd" data-cd="h">00</span><span class="sk-cd" data-cd="m">00</span><span class="sk-cd" data-cd="s">00</span>
			</div>
			<span class="sk-hair"></span>
			<a class="sk-view-all" href="<?php echo esc_url( skiff_shop_url( array( 'on_sale' => '1' ) ) ); ?>">
				<?php esc_html_e( 'View all', 'skiff' ); ?><?php echo skiff_icon( 'chevron_right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</a>
		</div>
		<div class="sk-row-scroll" id="flash-row">
			<?php
			foreach ( $products as $product ) {
				skiff_product_card( $product );
			}
			?>
		</div>
	</div>
</section>
