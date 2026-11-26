<?php
/**
 * Terms line under Place Order (design): links to the WooCommerce Terms page and the
 * Customizer "Returns policy page" (plain text until those pages are set).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$urls  = skiff_checkout_policy_urls();
$link  = function ( $url, $text ) {
	return $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>' : esc_html( $text );
};
$terms = $link( $urls['terms'], __( 'Terms', 'skiff' ) );
$ret   = $link( $urls['returns'], __( 'Returns policy', 'skiff' ) );
?>
<p class="sk-terms">
	<?php
	/* translators: 1: Terms link, 2: Returns policy link. */
	echo wp_kses_post( sprintf( __( 'By placing your order you agree to our %1$s and %2$s.', 'skiff' ), $terms, $ret ) );
	?>
</p>
