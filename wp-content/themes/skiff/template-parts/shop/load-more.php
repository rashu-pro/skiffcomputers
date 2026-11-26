<?php
/**
 * Progress ("You’ve seen 12 of 34 finds" + bar), Load more and numbered pages.
 * Load more is a link to the next paginated URL (shop.js fetches it and appends the cards);
 * page numbers are plain paginated links. Nothing renders when there is only one page.
 *
 * Args: paging (skiff_shop_paging()).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$paging = isset( $args['paging'] ) ? $args['paging'] : skiff_shop_paging();
if ( $paging['pages'] < 2 ) {
	return;
}

$pct   = $paging['total'] ? round( $paging['last'] / $paging['total'] * 100, 2 ) : 0;
$next  = $paging['current'] < $paging['pages'] ? get_pagenum_link( $paging['current'] + 1 ) : '';
$links = paginate_links(
	array(
		'type'      => 'array',
		'current'   => $paging['current'],
		'total'     => $paging['pages'],
		'mid_size'  => 2,
		'end_size'  => 1,
		'prev_next' => false,
	)
);
?>
<div class="sk-more" id="more" data-first="<?php echo esc_attr( $paging['first'] ); ?>" data-last="<?php echo esc_attr( $paging['last'] ); ?>" data-total="<?php echo esc_attr( $paging['total'] ); ?>">
	<span class="sk-more__txt" id="more-txt" aria-live="polite">
		<?php
		/* translators: 1: number of products seen, 2: total products. */
		echo esc_html( sprintf( __( 'You’ve seen %1$s of %2$s finds', 'skiff' ), number_format_i18n( $paging['last'] ), number_format_i18n( $paging['total'] ) ) );
		?>
	</span>
	<div class="sk-more__bar"><div id="more-fill" style="width:<?php echo esc_attr( $pct ); ?>%"></div></div>
	<?php if ( $next ) : ?>
		<a class="sk-btn sk-btn--outline" id="load-more" href="<?php echo esc_url( $next ); ?>" data-load-more data-loading-label="<?php esc_attr_e( 'Loading…', 'skiff' ); ?>"><?php esc_html_e( 'Load more', 'skiff' ); ?></a>
	<?php endif; ?>
	<?php if ( $links ) : ?>
		<nav class="sk-pages sk-only-d" id="pages" aria-label="<?php esc_attr_e( 'Pages', 'skiff' ); ?>">
			<?php
			foreach ( $links as $link ) {
				// paginate_links() markup: <a class="page-numbers">, <span aria-current="page" class="page-numbers current">, <span class="page-numbers dots">.
				echo wp_kses_post( str_replace( 'page-numbers', 'sk-pg page-numbers', $link ) );
			}
			?>
		</nav>
	<?php endif; ?>
</div>
