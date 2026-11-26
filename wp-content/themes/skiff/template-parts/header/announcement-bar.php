<?php
/**
 * Desktop announcement bar.
 *
 * @var array $args { text: string } Passed by get_template_part().
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$text = isset( $args['text'] ) ? (string) $args['text'] : '';
if ( '' === $text ) {
	return;
}
?>
<div class="sk-announce">
	<div class="sk-wrap sk-announce__in">
		<span class="sk-announce__spacer"></span>
		<span><?php echo esc_html( $text ); ?></span>
		<!-- <a class="sk-announce__link" href="<?php echo esc_url( skiff_get_track_order_url() ); ?>"><?php esc_html_e( 'Track Order', 'skiff' ); ?></a> -->
	</div>
</div>
