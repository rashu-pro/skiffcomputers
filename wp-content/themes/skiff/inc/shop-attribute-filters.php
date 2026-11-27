<?php
/**
 * Attribute filters for the product listings (Brand, Processor, RAM, …) + their admin settings.
 *
 * - Every global product attribute (Products → Attributes) can be a filter block in the sidebar /
 *   mobile sheet. A block only shows when the products of the current listing have values for it,
 *   so each category gets its own set automatically (Laptop: Brand, Processor…; Mouse: DPI…).
 * - Filtering itself is WooCommerce's layered navigation on the main query:
 *   ?filter_brand=hp,dell. Values of one attribute combine with OR (HP or Dell), different
 *   attributes with AND (HP/Dell and Core i5).
 * - Counts come from WooCommerce's Filterer (the current category, search, stock and the other
 *   chosen attributes), with the price and on-sale filters added so they match the grid.
 * - WooCommerce → Shop Filters: which attributes show, their order, and which start expanded.
 *   Attributes not saved there yet are shown (expanded), after the saved ones.
 *
 * URL state, chips and "Clear all" live in inc/shop-archive.php; markup in
 * template-parts/shop/filters.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Internal\ProductAttributesLookup\Filterer;

/**
 * Option holding the filter settings: taxonomy => { show: bool, open: bool, order: int }.
 */
const SKIFF_ATTR_FILTERS_OPTION = 'skiff_attr_filters';

/**
 * Values of one attribute combine with OR (WooCommerce's default is AND), so URLs stay
 * ?filter_brand=hp,dell without a query_type_ param.
 *
 * @return string
 */
function skiff_attr_filters_query_type() {
	return 'or';
}
add_filter( 'woocommerce_layered_nav_default_query_type', 'skiff_attr_filters_query_type' );

/**
 * URL param for an attribute taxonomy (pa_brand → filter_brand).
 *
 * @param string $taxonomy Attribute taxonomy.
 * @return string
 */
function skiff_attr_filter_param( $taxonomy ) {
	return 'filter_' . wc_attribute_taxonomy_slug( $taxonomy );
}

/**
 * Settings for every global attribute, in display order.
 *
 * @return array<string,array{taxonomy:string,label:string,show:bool,open:bool,order:int}>
 */
function skiff_attr_filter_settings() {
	$saved = get_option( SKIFF_ATTR_FILTERS_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();
	$rows  = array();

	foreach ( wc_get_attribute_taxonomies() as $attr ) {
		$taxonomy = wc_attribute_taxonomy_name( $attr->attribute_name );
		$known    = isset( $saved[ $taxonomy ] );
		$rows[ $taxonomy ] = array(
			'taxonomy' => $taxonomy,
			'label'    => $attr->attribute_label ? $attr->attribute_label : $attr->attribute_name,
			'show'     => $known ? ! empty( $saved[ $taxonomy ]['show'] ) : true,
			'open'     => $known ? ! empty( $saved[ $taxonomy ]['open'] ) : true,
			'order'    => $known && isset( $saved[ $taxonomy ]['order'] ) ? (int) $saved[ $taxonomy ]['order'] : 1000,
		);
	}

	uasort(
		$rows,
		static function ( $a, $b ) {
			return $a['order'] === $b['order'] ? strcasecmp( $a['label'], $b['label'] ) : $a['order'] - $b['order'];
		}
	);
	return $rows;
}

/**
 * Chosen attribute values from the URL: taxonomy => term slugs (WooCommerce's parsing).
 *
 * @return array<string,string[]>
 */
function skiff_shop_chosen_attrs() {
	if ( ! class_exists( 'WC_Query' ) ) {
		return array();
	}
	$chosen = array();
	foreach ( WC_Query::get_layered_nav_chosen_attributes() as $taxonomy => $data ) {
		if ( ! empty( $data['terms'] ) ) {
			$chosen[ $taxonomy ] = array_values( array_map( 'strval', $data['terms'] ) );
		}
	}
	return $chosen;
}

/**
 * Listing URL with one attribute's values replaced (empty list removes the param).
 *
 * @param string   $taxonomy Attribute taxonomy.
 * @param string[] $slugs    Term slugs.
 * @return string
 */
function skiff_attr_filter_url( $taxonomy, array $slugs ) {
	$param = skiff_attr_filter_param( $taxonomy );
	return $slugs ? skiff_listing_url( array( $param => implode( ',', $slugs ) ) ) : skiff_listing_url( array(), array( $param ) );
}

/**
 * Adds the price and on-sale filters to WooCommerce's term-count query (it only applies the
 * category, search, stock and attribute filters), so the counts match the product grid.
 *
 * @param array<string,string> $query SQL fragments: select, from, join, where, group_by.
 * @return array<string,string>
 */
function skiff_attr_filter_count_query( $query ) {
	global $wpdb;
	$params = skiff_shop_params();

	if ( null !== $params['min_price'] || null !== $params['max_price'] ) {
		$min             = null !== $params['min_price'] ? (float) $params['min_price'] : 0;
		$max             = null !== $params['max_price'] ? (float) $params['max_price'] : PHP_INT_MAX;
		$query['join']  .= " INNER JOIN {$wpdb->wc_product_meta_lookup} AS sk_price ON {$wpdb->posts}.ID = sk_price.product_id";
		$query['where'] .= $wpdb->prepare( ' AND NOT ( %f < sk_price.min_price OR %f > sk_price.max_price )', $max, $min );
	}
	if ( $params['on_sale'] ) {
		$ids             = array_map( 'absint', wc_get_product_ids_on_sale() );
		$query['where'] .= " AND {$wpdb->posts}.ID IN (" . ( $ids ? implode( ',', $ids ) : '0' ) . ')';
	}
	return $query;
}

/**
 * Product counts per term of one attribute within the current listing.
 *
 * @param string $taxonomy Attribute taxonomy.
 * @param int[]  $term_ids Term IDs.
 * @return array<int,int> term_id => count.
 */
function skiff_attr_filter_counts( $taxonomy, array $term_ids ) {
	if ( ! $term_ids || ! function_exists( 'wc_get_container' ) || ! class_exists( Filterer::class ) ) {
		return array();
	}
	add_filter( 'woocommerce_get_filtered_term_product_counts_query', 'skiff_attr_filter_count_query' );
	$counts = wc_get_container()->get( Filterer::class )->get_filtered_term_product_counts( $term_ids, $taxonomy, 'or' );
	remove_filter( 'woocommerce_get_filtered_term_product_counts_query', 'skiff_attr_filter_count_query' );
	return (array) $counts;
}

/**
 * Filter blocks for the current listing: shown attributes that have values among its products.
 * Chosen values always stay listed (with their count, even 0) so they can be unticked.
 *
 * @return array<int,array{taxonomy:string,label:string,open:bool,items:array<int,array{name:string,count:int,url:string,on:bool}>}>
 */
function skiff_shop_attribute_filters() {
	static $blocks = null;
	if ( null !== $blocks ) {
		return $blocks;
	}
	$blocks = array();
	if ( ! skiff_is_shop_archive() ) {
		return $blocks;
	}

	$chosen = skiff_shop_chosen_attrs();
	foreach ( skiff_attr_filter_settings() as $taxonomy => $row ) {
		if ( ! $row['show'] || ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true, // Store-wide; the counts below narrow it to this listing.
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			continue;
		}

		$counts = skiff_attr_filter_counts( $taxonomy, wp_list_pluck( $terms, 'term_id' ) );
		$on     = isset( $chosen[ $taxonomy ] ) ? $chosen[ $taxonomy ] : array();
		$items  = array();
		foreach ( $terms as $term ) {
			$count = isset( $counts[ $term->term_id ] ) ? (int) $counts[ $term->term_id ] : 0;
			$is_on = in_array( $term->slug, $on, true );
			if ( ! $count && ! $is_on ) {
				continue;
			}
			$slugs   = $is_on ? array_values( array_diff( $on, array( $term->slug ) ) ) : array_merge( $on, array( $term->slug ) );
			$items[] = array(
				'name'  => $term->name,
				'count' => $count,
				'url'   => skiff_attr_filter_url( $taxonomy, $slugs ),
				'on'    => $is_on,
			);
		}
		if ( ! $items ) {
			continue;
		}
		$blocks[] = array(
			'taxonomy' => $taxonomy,
			'label'    => $row['label'],
			'open'     => $row['open'] || ! empty( $on ),
			'items'    => $items,
		);
	}

	$blocks = (array) apply_filters( 'skiff_shop_attribute_filters', $blocks );
	return $blocks;
}

/* ─────────────────────────── Admin: WooCommerce → Shop Filters ─────────────────────────── */

/**
 * Settings page under WooCommerce.
 */
function skiff_attr_filters_admin_menu() {
	add_submenu_page(
		'woocommerce',
		__( 'Shop Filters', 'skiff' ),
		__( 'Shop Filters', 'skiff' ),
		'manage_woocommerce',
		'skiff-shop-filters',
		'skiff_attr_filters_admin_page'
	);
}
add_action( 'admin_menu', 'skiff_attr_filters_admin_menu', 60 );

/**
 * Register the option with its sanitizer.
 */
function skiff_attr_filters_register_setting() {
	register_setting(
		'skiff_shop_filters',
		SKIFF_ATTR_FILTERS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'skiff_attr_filters_sanitize',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'skiff_attr_filters_register_setting' );

/**
 * Keep only real attribute taxonomies; booleans and integer order.
 *
 * @param mixed $input Submitted rows.
 * @return array<string,array{show:bool,open:bool,order:int}>
 */
function skiff_attr_filters_sanitize( $input ) {
	$clean = array();
	if ( ! is_array( $input ) ) {
		return $clean;
	}
	$valid = array_keys( skiff_attr_filter_settings() );
	foreach ( $input as $taxonomy => $row ) {
		$taxonomy = sanitize_key( $taxonomy );
		if ( ! in_array( $taxonomy, $valid, true ) || ! is_array( $row ) ) {
			continue;
		}
		$clean[ $taxonomy ] = array(
			'show'  => ! empty( $row['show'] ),
			'open'  => ! empty( $row['open'] ),
			'order' => isset( $row['order'] ) ? (int) $row['order'] : 1000,
		);
	}
	return $clean;
}

/**
 * Number of published products that have a value for each attribute.
 *
 * @return array<string,int>
 */
function skiff_attr_filters_product_counts() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- admin-only aggregate.
	$rows = $wpdb->get_results(
		"SELECT tt.taxonomy, COUNT( DISTINCT p.ID ) AS products
		FROM {$wpdb->term_relationships} tr
		INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
		WHERE tt.taxonomy LIKE 'pa\\_%' AND p.post_type = 'product' AND p.post_status = 'publish'
		GROUP BY tt.taxonomy"
	);
	return wp_list_pluck( (array) $rows, 'products', 'taxonomy' );
}

/**
 * Settings page markup.
 */
function skiff_attr_filters_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$rows   = skiff_attr_filter_settings();
	$counts = skiff_attr_filters_product_counts();
	$name   = SKIFF_ATTR_FILTERS_OPTION;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Shop Filters', 'skiff' ); ?></h1>
		<p>
			<?php esc_html_e( 'Choose which product attributes appear as filters on the shop, category and search pages. A filter only appears on a page when its products have values for that attribute, so each category shows the filters that make sense for it.', 'skiff' ); ?>
			<?php
			printf(
				/* translators: %s: link to Products → Attributes. */
				esc_html__( 'Attributes and their values are managed in %s; give products their values on the product edit screen (Attributes tab) or by CSV import.', 'skiff' ),
				'<a href="' . esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes' ) ) . '">' . esc_html__( 'Products → Attributes', 'skiff' ) . '</a>'
			);
			?>
		</p>

		<?php if ( ! $rows ) : ?>
			<p><strong><?php esc_html_e( 'No product attributes yet.', 'skiff' ); ?></strong></p>
		<?php else : ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'skiff_shop_filters' ); ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Attribute', 'skiff' ); ?></th>
						<th><?php esc_html_e( 'Products with a value', 'skiff' ); ?></th>
						<th><?php esc_html_e( 'Show as filter', 'skiff' ); ?></th>
						<th><?php esc_html_e( 'Expanded by default', 'skiff' ); ?></th>
						<th><?php esc_html_e( 'Order', 'skiff' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$position = 0;
					foreach ( $rows as $taxonomy => $row ) :
						$position += 10;
						$field     = $name . '[' . $taxonomy . ']';
						?>
						<tr>
							<td><strong><?php echo esc_html( $row['label'] ); ?></strong> <code><?php echo esc_html( skiff_attr_filter_param( $taxonomy ) ); ?></code></td>
							<td><?php echo esc_html( number_format_i18n( isset( $counts[ $taxonomy ] ) ? (int) $counts[ $taxonomy ] : 0 ) ); ?></td>
							<td><input type="checkbox" name="<?php echo esc_attr( $field . '[show]' ); ?>" value="1" <?php checked( $row['show'] ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: attribute name. */ __( 'Show %s as a filter', 'skiff' ), $row['label'] ) ); ?>"></td>
							<td><input type="checkbox" name="<?php echo esc_attr( $field . '[open]' ); ?>" value="1" <?php checked( $row['open'] ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: attribute name. */ __( 'Expand %s by default', 'skiff' ), $row['label'] ) ); ?>"></td>
							<td><input type="number" class="small-text" name="<?php echo esc_attr( $field . '[order]' ); ?>" value="<?php echo esc_attr( 1000 === $row['order'] ? $position : $row['order'] ); ?>" step="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: attribute name. */ __( 'Order of %s', 'skiff' ), $row['label'] ) ); ?>"></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'Lower numbers show first. They appear below Category, Availability and Price.', 'skiff' ); ?></p>
			<?php submit_button(); ?>
		</form>
		<?php endif; ?>
	</div>
	<?php
}
