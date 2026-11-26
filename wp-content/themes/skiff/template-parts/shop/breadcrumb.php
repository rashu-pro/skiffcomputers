<?php
/**
 * Listing breadcrumb: Home › … › current (design: .crumbs).
 *
 * Args: crumbs — array of { label, url }; the last item is the current page.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$crumbs = isset( $args['crumbs'] ) ? (array) $args['crumbs'] : array();
?>
<nav class="sk-crumbs" id="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'skiff' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'skiff' ); ?></a>
	<?php foreach ( $crumbs as $i => $crumb ) : ?>
		<span class="sk-crumbs__sep" aria-hidden="true">›</span>
		<?php if ( $i === count( $crumbs ) - 1 || '' === $crumb['url'] ) : ?>
			<span aria-current="page"><?php echo esc_html( $crumb['label'] ); ?></span>
		<?php else : ?>
			<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo esc_html( $crumb['label'] ); ?></a>
		<?php endif; ?>
	<?php endforeach; ?>
</nav>
