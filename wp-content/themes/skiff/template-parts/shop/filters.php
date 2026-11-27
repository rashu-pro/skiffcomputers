<?php
/**
 * Filter sidebar (desktop) / bottom sheet (mobile): the price filter, category links,
 * availability (in stock / on sale), then one collapsible block per product attribute that the listing's
 * products use (Brand, Processor, …; inc/shop-attribute-filters.php). Attribute values are links
 * that add/remove ?filter_<attr>= values, like the availability checkboxes.
 *
 * The price filter is a GET form (min_price/max_price) that keeps sort, on-sale and search
 * as hidden fields. shop.js syncs the dual slider, submits on change on desktop, and runs
 * the mobile sheet; without JS the "Apply" button submits and the sheet opens via :target.
 *
 * Args: paging (skiff_shop_paging()).
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$paging   = isset( $args['paging'] ) ? $args['paging'] : skiff_shop_paging();
$params   = skiff_shop_params();
$max_p    = skiff_shop_max_price();
$cur_min  = null !== $params['min_price'] ? min( $params['min_price'], $max_p ) : 0;
$cur_max  = null !== $params['max_price'] ? $params['max_price'] : $max_p;
$symbol   = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
$cats     = skiff_shop_category_options();
$clear    = skiff_shop_clear_url();
$total    = $paging['total'];
$is_srch  = is_search();
$attrs    = skiff_shop_attribute_filters();
?>
<div class="sk-filters-wrap" id="filters-wrap" data-filters-sheet>
	<form class="sk-filters" method="get" action="<?php echo esc_url( strtok( skiff_shop_base_url(), '?' ) ); ?>" aria-label="<?php esc_attr_e( 'Filters', 'skiff' ); ?>" data-filters-form data-max="<?php echo esc_attr( $max_p ); ?>">
		<div class="sk-f-head">
			<span><?php esc_html_e( 'Filters', 'skiff' ); ?></span>
			<a class="sk-icon-btn sk-only-m" href="#" role="button" data-filters-close aria-label="<?php esc_attr_e( 'Close filters', 'skiff' ); ?>">
				<?php echo skiff_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?>
			</a>
			<a class="sk-link-btn sk-only-d" href="<?php echo esc_url( $clear ); ?>"><?php esc_html_e( 'Clear all', 'skiff' ); ?></a>
		</div>

		<?php if ( ! skiff_catalogue_mode() ) : ?>
		<div class="sk-f-sec">
			<span class="sk-f-label" id="f-price-label"><?php esc_html_e( 'Price', 'skiff' ); ?></span>
			<div class="sk-dual" data-dual>
				<div class="sk-dual__track"></div>
				<div class="sk-dual__fill" id="range-fill" style="left:<?php echo esc_attr( round( $cur_min / $max_p * 100, 2 ) ); ?>%;right:<?php echo esc_attr( round( 100 - $cur_max / $max_p * 100, 2 ) ); ?>%"></div>
				<input type="range" id="r-min" min="0" max="<?php echo esc_attr( $max_p ); ?>" step="10" value="<?php echo esc_attr( $cur_min ); ?>" aria-label="<?php esc_attr_e( 'Minimum price', 'skiff' ); ?>">
				<input type="range" id="r-max" min="0" max="<?php echo esc_attr( $max_p ); ?>" step="10" value="<?php echo esc_attr( $cur_max ); ?>" aria-label="<?php esc_attr_e( 'Maximum price', 'skiff' ); ?>">
			</div>
			<div class="sk-price-inputs">
				<label><?php esc_html_e( 'Min', 'skiff' ); ?> <?php echo esc_html( $symbol ); ?><input type="number" id="f-min" name="min_price" min="0" max="<?php echo esc_attr( $max_p ); ?>" step="1" inputmode="numeric" value="<?php echo esc_attr( $cur_min ); ?>"></label>
				<label><?php esc_html_e( 'Max', 'skiff' ); ?> <?php echo esc_html( $symbol ); ?><input type="number" id="f-max" name="max_price" min="0" max="<?php echo esc_attr( $max_p ); ?>" step="1" inputmode="numeric" value="<?php echo esc_attr( $cur_max ); ?>"></label>
			</div>
			<div class="sk-price-presets" id="price-presets">
				<?php foreach ( skiff_shop_price_presets() as $preset ) : ?>
					<a class="sk-chip sk-chip--sm<?php echo $preset['on'] ? ' is-on' : ''; ?>" href="<?php echo esc_url( $preset['url'] ); ?>"><?php echo esc_html( $preset['label'] ); ?></a>
				<?php endforeach; ?>
			</div>
			<button class="sk-btn sk-btn--outline sk-f-apply" type="submit" data-filters-apply><?php esc_html_e( 'Apply', 'skiff' ); ?></button>
		</div>
		<?php endif; ?>

		<?php if ( $cats ) : ?>
			<details class="sk-f-sec sk-f-acc" open>
				<summary class="sk-f-label"><?php esc_html_e( 'Category', 'skiff' ); ?></summary>
				<div class="sk-f-list<?php echo count( $cats ) > 8 ? ' is-long' : ''; ?>" id="f-cats">
					<?php foreach ( $cats as $cat ) : ?>
						<a class="sk-check<?php echo $cat['on'] ? ' is-on' : ''; ?>" href="<?php echo esc_url( $cat['url'] ); ?>"<?php echo $cat['on'] ? ' aria-current="page"' : ''; ?>>
							<span class="sk-check__cb"><?php echo skiff_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
							<span class="sk-grow"><?php echo esc_html( $cat['name'] ); ?></span>
							<span class="sk-muted sk-sm"><?php echo esc_html( number_format_i18n( $cat['count'] ) ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endif; ?>

		<div class="sk-f-sec">
			<span class="sk-f-label"><?php esc_html_e( 'Availability', 'skiff' ); ?></span>
			<?php
			$skiff_avail = array(
				'in_stock' => __( 'In stock', 'skiff' ),
				'on_sale'  => __( 'On sale', 'skiff' ),
			);
			foreach ( $skiff_avail as $skiff_key => $skiff_label ) :
				$skiff_on = ! empty( $params[ $skiff_key ] );
				?>
				<a class="sk-check<?php echo $skiff_on ? ' is-on' : ''; ?>" href="<?php echo esc_url( $skiff_on ? skiff_listing_url( array(), array( $skiff_key ) ) : skiff_listing_url( array( $skiff_key => '1' ) ) ); ?>" role="checkbox" aria-checked="<?php echo $skiff_on ? 'true' : 'false'; ?>">
					<span class="sk-check__cb"><?php echo skiff_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
					<span class="sk-grow"><?php echo esc_html( $skiff_label ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $attrs as $skiff_block ) : ?>
			<?php $skiff_list_id = 'f-' . sanitize_html_class( $skiff_block['taxonomy'] ); ?>
			<details class="sk-f-sec sk-f-acc"<?php echo $skiff_block['open'] ? ' open' : ''; ?>>
				<summary class="sk-f-label"><?php echo esc_html( $skiff_block['label'] ); ?></summary>
				<div class="sk-f-list<?php echo count( $skiff_block['items'] ) > 8 ? ' is-long' : ''; ?>" id="<?php echo esc_attr( $skiff_list_id ); ?>">
					<?php foreach ( $skiff_block['items'] as $skiff_item ) : ?>
						<a class="sk-check<?php echo $skiff_item['on'] ? ' is-on' : ''; ?>" href="<?php echo esc_url( $skiff_item['url'] ); ?>" role="checkbox" aria-checked="<?php echo $skiff_item['on'] ? 'true' : 'false'; ?>" rel="nofollow">
							<span class="sk-check__cb"><?php echo skiff_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper. ?></span>
							<span class="sk-grow"><?php echo esc_html( $skiff_item['name'] ); ?></span>
							<span class="sk-muted sk-sm"><?php echo esc_html( number_format_i18n( $skiff_item['count'] ) ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endforeach; ?>

		<?php
		// Keep the rest of the listing state when the price form is submitted.
		foreach ( skiff_shop_chosen_attrs() as $skiff_tax => $skiff_slugs ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( skiff_attr_filter_param( $skiff_tax ) ), esc_attr( implode( ',', $skiff_slugs ) ) );
		}
		if ( $params['orderby'] ) {
			printf( '<input type="hidden" name="orderby" value="%s">', esc_attr( $params['orderby'] ) );
		}
		if ( $params['on_sale'] ) {
			echo '<input type="hidden" name="on_sale" value="1">';
		}
		if ( $params['in_stock'] ) {
			echo '<input type="hidden" name="in_stock" value="1">';
		}
		if ( $is_srch ) {
			printf( '<input type="hidden" name="s" value="%s"><input type="hidden" name="post_type" value="product">', esc_attr( $params['s'] ) );
		}
		?>

		<div class="sk-f-foot">
			<a class="sk-btn sk-btn--outline" href="<?php echo esc_url( $clear ); ?>"><?php esc_html_e( 'Clear all', 'skiff' ); ?></a>
			<?php /* translators: %s: number of results. */ ?>
			<button class="sk-btn sk-btn--dark" type="submit" id="show-n" data-filters-show data-pending-label="<?php esc_attr_e( 'Show results', 'skiff' ); ?>"><?php echo esc_html( sprintf( _n( 'Show %s result', 'Show %s results', $total, 'skiff' ), number_format_i18n( $total ) ) ); ?></button>
		</div>
	</form>
</div>
