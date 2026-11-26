<?php
/**
 * Sort menu. Options are links that change ?orderby and keep the other params.
 *
 * Args: variant — 'desktop' (dropdown, a <details> so it works without JS)
 *                 or 'mobile' (panel toggled from the mobile toolbar).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$variant = isset( $args['variant'] ) ? $args['variant'] : 'desktop';
$items   = skiff_shop_sort_items();
$label   = '';
foreach ( $items as $item ) {
	if ( $item['on'] ) {
		$label = $item['label'];
	}
}

$render_options = static function () use ( $items ) {
	foreach ( $items as $item ) {
		printf(
			'<a class="sk-sort-opt%1$s" href="%2$s"%3$s>%4$s%5$s</a>',
			$item['on'] ? ' is-on' : '',
			esc_url( $item['url'] ),
			$item['on'] ? ' aria-current="true"' : '',
			esc_html( $item['label'] ),
			$item['on'] ? skiff_icon( 'check' ) : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
		);
	}
};
?>
<?php if ( 'mobile' === $variant ) : ?>
	<div class="sk-sort-menu-m sk-only-m" id="sort-menu-m" aria-label="<?php esc_attr_e( 'Sort by', 'skiff' ); ?>">
		<?php $render_options(); ?>
	</div>
<?php else : ?>
	<details class="sk-sort sk-only-d" id="sort">
		<summary class="sk-sort__btn">
			<span class="sk-muted"><?php esc_html_e( 'Sort by', 'skiff' ); ?></span>
			<span id="sort-label"><?php echo esc_html( $label ); ?></span>
			<?php echo skiff_icon( 'expand_more' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
		</summary>
		<div class="sk-sort-menu" id="sort-menu">
			<?php $render_options(); ?>
		</div>
	</details>
<?php endif; ?>
