<?php
/**
 * Mobile toolbar: "Filters" (opens the filter sheet) and "Sort" (toggles the sort menu).
 * Both are anchors to their panels, so they also work without JS (via :target).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$active = count( skiff_shop_active_chips() );
$label  = '';
foreach ( skiff_shop_sort_items() as $item ) {
	if ( $item['on'] ) {
		$label = $item['label'];
	}
}
?>
<div class="sk-m-toolbar sk-only-m" id="m-toolbar">
	<div class="sk-m-toolbar__in">
		<a class="sk-tb-btn sk-tb-btn--dark" href="#filters-wrap" role="button" data-filters-open aria-controls="filters-wrap" aria-expanded="false">
			<?php echo skiff_icon( 'tune' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			<?php esc_html_e( 'Filters', 'skiff' ); ?>
			<?php if ( $active ) : ?>
				<?php /* translators: %d: number of active filters. */ ?>
				<span class="sk-tb-btn__count" id="f-count" aria-label="<?php echo esc_attr( sprintf( _n( '%d active filter', '%d active filters', $active, 'skiff' ), $active ) ); ?>"><?php echo esc_html( number_format_i18n( $active ) ); ?></span>
			<?php endif; ?>
		</a>
		<a class="sk-tb-btn" href="#sort-menu-m" role="button" id="m-sort-btn" data-sort-toggle aria-controls="sort-menu-m" aria-expanded="false">
			<?php echo skiff_icon( 'swap_vert' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			<?php /* translators: %s: current sort, e.g. "Popularity". */ ?>
			<span id="m-sort-label"><?php echo esc_html( sprintf( __( 'Sort: %s', 'skiff' ), str_replace( __( 'Price: ', 'skiff' ), '', $label ) ) ); ?></span>
		</a>
	</div>
</div>
