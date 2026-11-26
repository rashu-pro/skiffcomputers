<?php
/**
 * Footer link column.
 *
 * @var array $args { heading: string, links: array, id: string } Passed by get_template_part().
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$heading = isset( $args['heading'] ) ? (string) $args['heading'] : '';
$links   = isset( $args['links'] ) ? (array) $args['links'] : array();
$head_id = isset( $args['id'] ) ? (string) $args['id'] : '';
if ( ! $links ) {
	return;
}
?>
<nav class="sk-footer__col" aria-labelledby="<?php echo esc_attr( $head_id ); ?>">
	<span class="sk-footer__head" id="<?php echo esc_attr( $head_id ); ?>"><?php echo esc_html( $heading ); ?></span>
	<?php foreach ( $links as $link ) : ?>
		<a class="sk-footer__link" href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['title'] ); ?></a>
	<?php endforeach; ?>
</nav>
