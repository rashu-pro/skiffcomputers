<?php
/**
 * Shop bar: result count, active filter chips and the desktop sort dropdown.
 *
 * Args: paging (skiff_shop_paging()).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$paging = isset( $args['paging'] ) ? $args['paging'] : skiff_shop_paging();
?>
<div class="sk-shop-bar">
	<span class="sk-result-count" id="result-count" aria-live="polite">
		<?php
		if ( $paging['total'] ) {
			echo esc_html( skiff_shop_showing_text( $paging['first'], $paging['last'], $paging['total'] ) );
		} else {
			esc_html_e( '0 results', 'skiff' );
		}
		?>
	</span>
	<?php
	get_template_part( 'template-parts/shop/active-chips' );
	get_template_part( 'template-parts/shop/sort', null, array( 'variant' => 'desktop' ) );
	?>
</div>
