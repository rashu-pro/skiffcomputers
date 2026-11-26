<?php
/**
 * Listing title + intro (design: .shop-title).
 *
 * Args: title, intro (optional).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$title = isset( $args['title'] ) ? (string) $args['title'] : '';
$intro = isset( $args['intro'] ) ? (string) $args['intro'] : '';
?>
<div class="sk-shop-title">
	<h1 id="shop-title"><?php echo esc_html( $title ); ?></h1>
</div>
