<?php
/**
 * Single product page data layer (woocommerce/single-product.php, content-single-product.php,
 * template-parts/single-product/*).
 *
 * - Turns off WooCommerce's flexslider + zoom (the lightbox stays) and unhooks the default
 *   gallery, summary, tabs, upsells, related, Storefront pagination and sticky add-to-cart.
 *   The hooks themselves still fire inside our markup, so structured data and plugins keep working.
 * - Gallery, price, colour swatches, stock line, specifications, reviews and related products.
 * - The "Warranty" product field, brand/meta chips and the pa_colour swatch colour field (delivery texts: inc/delivery.php).
 * - Add to cart: "Buy Now" redirect, AJAX endpoint for variations, error notices endpoint.
 *
 * Behaviour: assets/js/single-product.js.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ─────────────────────────── Setup & unhooking ─────────────────────────── */

/**
 * No flexslider or zoom: the theme has its own gallery. PhotoSwipe (lightbox) is kept.
 */
function skiff_pdp_theme_support() {
	remove_theme_support( 'wc-product-gallery-zoom' );
	remove_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'skiff_pdp_theme_support', 20 );

/**
 * Remove the default single-product output that template-parts/single-product/* replaces.
 */
function skiff_pdp_unhook_defaults() {
	if ( ! is_product() ) {
		return;
	}
	// Storefront layout wrapper and breadcrumb.
	remove_action( 'woocommerce_before_main_content', 'storefront_before_content', 10 );
	remove_action( 'woocommerce_after_main_content', 'storefront_after_content', 10 );
	remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );

	// Gallery + sale flash.
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );

	// Summary (WC_Structured_Data::generate_product_data at 60 stays hooked).
	remove_action( 'woocommerce_single_product_summary', 'storefront_woocommerce_brands_single', 4 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_title', 5 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
	remove_action( 'woocommerce_single_product_summary', 'storefront_edit_post_link', 60 );

	// Tabs, upsells, related, Storefront prev/next.
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'storefront_upsell_display', 15 );
	remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
	remove_action( 'woocommerce_after_single_product_summary', 'storefront_single_product_pagination', 30 );

	// Storefront's sticky add-to-cart bar (replaced by template-parts/single-product/sticky-bar.php).
	remove_action( 'storefront_after_footer', 'storefront_sticky_single_add_to_cart', 999 );
}
add_action( 'wp', 'skiff_pdp_unhook_defaults', 20 );

/**
 * Body classes: full-width layout, no Storefront sidebar.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_pdp_body_class( $classes ) {
	if ( is_product() ) {
		$classes[] = 'sk-pdp-page';
		$classes   = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_pdp_body_class' );

/* ─────────────────────────── Breadcrumb & category ─────────────────────────── */

/**
 * The product's main category: the deepest one, skipping "collection" categories such as
 * Gift Shop when the product also sits in a regular category. Filterable via WooCommerce's
 * own woocommerce_breadcrumb_main_term.
 *
 * @param WC_Product $product Product.
 * @return WP_Term|null
 */
function skiff_pdp_main_category( $product ) {
	$terms = wc_get_product_terms(
		$product->get_id(),
		'product_cat',
		array(
			'orderby' => 'parent',
			'order'   => 'DESC',
		)
	);
	if ( ! $terms ) {
		return null;
	}
	$collections = (array) apply_filters( 'skiff_collection_categories', array( 'gift-shop' ) );
	$regular     = array_values(
		array_filter(
			$terms,
			static function ( $term ) use ( $collections ) {
				return ! in_array( $term->slug, $collections, true );
			}
		)
	);
	$main = $regular ? $regular[0] : $terms[0];
	return apply_filters( 'woocommerce_breadcrumb_main_term', $main, $terms );
}

/**
 * Breadcrumb trail for template-parts/shop/breadcrumb.php: Category (with ancestors) › Product.
 *
 * @param WC_Product $product Product.
 * @return array<int,array{label:string,url:string}>
 */
function skiff_pdp_crumbs( $product ) {
	$crumbs = array();
	$term   = skiff_pdp_main_category( $product );
	if ( $term ) {
		$chain = array_reverse( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) );
		$chain[] = $term->term_id;
		foreach ( $chain as $term_id ) {
			$t    = get_term( $term_id, 'product_cat' );
			$link = $t ? get_term_link( $t ) : '';
			if ( $t && ! is_wp_error( $link ) ) {
				$crumbs[] = array(
					'label' => $t->name,
					'url'   => $link,
				);
			}
		}
	}
	$crumbs[] = array(
		'label' => $product->get_name(),
		'url'   => '',
	);
	return $crumbs;
}

/* ─────────────────────────── Gallery ─────────────────────────── */

/**
 * Gallery images: featured image first, then the product gallery. Each entry carries what
 * the main image, thumbnails and the PhotoSwipe lightbox need.
 *
 * @param WC_Product $product Product.
 * @return array<int,array{id:int,src:string,srcset:string,sizes:string,full:string,w:int,h:int,thumb:string}>
 */
function skiff_pdp_gallery_images( $product ) {
	$ids    = array_unique( array_filter( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) ) );
	$images = array();
	foreach ( $ids as $id ) {
		$single = wp_get_attachment_image_src( $id, 'woocommerce_single' );
		$full   = wp_get_attachment_image_src( $id, 'full' );
		if ( ! $single || ! $full ) {
			continue;
		}
		$images[] = array(
			'id'     => $id,
			'src'    => $single[0],
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' ),
			'sizes'  => skiff_pdp_main_image_sizes(),
			'full'   => $full[0],
			'w'      => (int) $full[1],
			'h'      => (int) $full[2],
			'thumb'  => (string) wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' ),
		);
	}
	return $images;
}

/**
 * sizes attribute for the main gallery image.
 *
 * @return string
 */
function skiff_pdp_main_image_sizes() {
	return '(max-width: 819.98px) calc(100vw - 32px), (max-width: 1312px) 45vw, 560px';
}

/* ─────────────────────────── Price & stock ─────────────────────────── */

/**
 * Price block markup: current, old and "-X%" (design: .pdp-price). Variable products
 * without a selection show "From" their cheapest variation.
 *
 * @param WC_Product $product Product or variation.
 * @param string     $context 'main' or 'bar' (sticky bar: current + old only).
 * @return string
 */
function skiff_pdp_price_html( $product, $context = 'main' ) {
	$p   = skiff_product_card_prices( $product );
	$now = wc_price( $p['now'] );
	if ( $p['from'] ) {
		/* translators: %s: lowest price. */
		$now = sprintf( __( 'From %s', 'skiff' ), $now );
	}

	if ( 'bar' === $context ) {
		$html = '<span class="sk-strong sk-lg">' . $now . '</span>';
		if ( $p['old'] ) {
			$html .= '<span class="sk-old sk-sm">' . wc_price( $p['old'] ) . '</span>';
		}
		return $html;
	}

	$html = '<span class="sk-pdp-price__now">' . $now . '</span>';
	if ( $p['old'] ) {
		$html .= '<span class="sk-pdp-price__old">' . wc_price( $p['old'] ) . '</span>';
		$html .= '<span class="sk-pdp-price__off">-' . esc_html( $p['discount'] ) . '%</span>';
	}
	return $html;
}

/**
 * Highest quantity the stepper allows: stock when managed (no backorders), otherwise 20.
 *
 * @param WC_Product $product Product or variation.
 * @return int
 */
function skiff_pdp_max_qty( $product ) {
	$max = (int) $product->get_max_purchase_quantity();
	return $max > 0 ? $max : (int) apply_filters( 'skiff_pdp_default_max_qty', 20, $product );
}

/**
 * Stock line under the quantity: in stock / only N left / backorder / out of stock.
 *
 * @param WC_Product $product Product or variation.
 * @return array{text:string,state:string}
 */
function skiff_pdp_stock( $product ) {
	if ( ! $product->is_in_stock() ) {
		return array(
			'text'  => __( 'Out of stock', 'skiff' ),
			'state' => 'out',
		);
	}
	if ( $product->is_on_backorder() ) {
		return array(
			'text'  => __( 'Available on backorder', 'skiff' ),
			'state' => 'low',
		);
	}
	$low = (int) apply_filters( 'skiff_pdp_low_stock', 5, $product );
	$qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
	if ( null !== $qty && $qty > 0 && $qty <= $low && ! $product->backorders_allowed() ) {
		return array(
			/* translators: %s: units left. */
			'text'  => sprintf( _n( 'Only %s left', 'Only %s left', $qty, 'skiff' ), number_format_i18n( $qty ) ),
			'state' => 'low',
		);
	}
	return array(
		'text'  => __( 'In stock', 'skiff' ),
		'state' => 'in',
	);
}

/**
 * Extra data on each variation for single-product.js: our price/stock markup and limits.
 *
 * @param array<string,mixed>  $data      Variation data.
 * @param WC_Product           $parent    Variable product.
 * @param WC_Product_Variation $variation Variation.
 * @return array<string,mixed>
 */
function skiff_pdp_variation_data( $data, $parent, $variation ) {
	$stock                       = skiff_pdp_stock( $variation );
	$data['skiff_price_html']   = skiff_pdp_price_html( $variation );
	$data['skiff_bar_price']    = skiff_pdp_price_html( $variation, 'bar' );
	$data['skiff_stock_text']   = $stock['text'];
	$data['skiff_stock_state']  = $stock['state'];
	$data['skiff_max_qty']      = skiff_pdp_max_qty( $variation );
	$data['skiff_purchasable']  = $variation->is_purchasable() && $variation->is_in_stock();
	return $data;
}
add_filter( 'woocommerce_available_variation', 'skiff_pdp_variation_data', 10, 3 );

/* ─────────────────────────── Colour swatches ─────────────────────────── */

/**
 * Whether a variation attribute is a colour (pa_colour / pa_color, or a custom "Colour"/"Color").
 *
 * @param string $attribute Attribute name (taxonomy or custom name).
 * @return bool
 */
function skiff_is_colour_attribute( $attribute ) {
	$slug = sanitize_title( str_replace( 'pa_', '', $attribute ) );
	$is   = in_array( $slug, array( 'colour', 'color', 'colours', 'colors' ), true )
		|| in_array( sanitize_title( wc_attribute_label( $attribute ) ), array( 'colour', 'color' ), true );
	return (bool) apply_filters( 'skiff_is_colour_attribute', $is, $attribute );
}

/**
 * Fallback swatch colours by name (the design's VARIANTS and COLOURS). Filterable.
 *
 * @return array<string,string> lower-case name => hex.
 */
function skiff_colour_fallbacks() {
	return (array) apply_filters(
		'skiff_colour_fallbacks',
		array(
			'blush'      => '#e8b4b8',
			'lilac mist' => '#d9c6da',
			'amber'      => '#eac7a6',
			'clear'      => '#ffffff',
			'caramel'    => '#c9a27e',
			'cream'      => '#f4ece4',
			'charcoal'   => '#26232a',
			'peach'      => '#eac7a6',
			'rose'       => '#e8b4b8',
		)
	);
}

/**
 * Swatch hex for a colour value: term meta "skiff_colour", else the fallback by name.
 *
 * @param string       $name Display name.
 * @param WP_Term|null $term Attribute term (taxonomy attributes).
 * @return string Hex or ''.
 */
function skiff_colour_hex( $name, $term = null ) {
	if ( $term instanceof WP_Term ) {
		$hex = sanitize_hex_color( (string) get_term_meta( $term->term_id, 'skiff_colour', true ) );
		if ( $hex ) {
			return $hex;
		}
	}
	$map = skiff_colour_fallbacks();
	$key = strtolower( trim( $name ) );
	return isset( $map[ $key ] ) ? $map[ $key ] : '';
}

/**
 * Variation attributes for the form: colour attributes get swatches, others a select.
 *
 * @param WC_Product_Variable $product Variable product.
 * @return array<int,array{name:string,label:string,field:string,colour:bool,swatches:array<int,array{value:string,label:string,hex:string,in_stock:bool}>}>
 */
function skiff_pdp_variation_attributes( $product ) {
	$out        = array();
	$variations = $product->get_available_variations();

	foreach ( $product->get_variation_attributes() as $name => $options ) {
		$field  = 'attribute_' . sanitize_title( $name );
		$colour = skiff_is_colour_attribute( $name );
		$items  = array();

		if ( $colour ) {
			$values = array();
			if ( taxonomy_exists( $name ) ) {
				foreach ( wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) ) as $term ) {
					if ( in_array( $term->slug, $options, true ) ) {
						$values[] = array( $term->slug, $term->name, $term );
					}
				}
			} else {
				foreach ( $options as $option ) {
					$values[] = array( $option, $option, null );
				}
			}
			foreach ( $values as $v ) {
				// In stock if any available variation with this value (or "any") is in stock.
				$in_stock = false;
				foreach ( $variations as $variation ) {
					$attr = isset( $variation['attributes'][ $field ] ) ? $variation['attributes'][ $field ] : '';
					if ( ( '' === $attr || $attr === $v[0] ) && ! empty( $variation['is_in_stock'] ) ) {
						$in_stock = true;
						break;
					}
				}
				$items[] = array(
					'value'    => $v[0],
					'label'    => $v[1],
					'hex'      => skiff_colour_hex( $v[1], $v[2] ),
					'in_stock' => $in_stock,
				);
			}
		}

		$out[] = array(
			'name'     => $name,
			'label'    => wc_attribute_label( $name, $product ),
			'field'    => $field,
			'colour'   => $colour,
			'options'  => $options,
			'swatches' => $items,
		);
	}
	return $out;
}

/**
 * Colour picker on the colour attribute term screens (pa_colour / pa_color).
 */
function skiff_register_colour_term_fields() {
	foreach ( array( 'pa_colour', 'pa_color' ) as $taxonomy ) {
		add_action( "{$taxonomy}_add_form_fields", 'skiff_colour_term_add_field' );
		add_action( "{$taxonomy}_edit_form_fields", 'skiff_colour_term_edit_field' );
		add_action( "created_{$taxonomy}", 'skiff_save_colour_term' );
		add_action( "edited_{$taxonomy}", 'skiff_save_colour_term' );
	}
}
add_action( 'init', 'skiff_register_colour_term_fields', 20 );

/**
 * Add-term screen field.
 */
function skiff_colour_term_add_field() {
	?>
	<div class="form-field">
		<label for="skiff-colour"><?php esc_html_e( 'Swatch colour', 'skiff' ); ?></label>
		<input type="text" id="skiff-colour" name="skiff_colour" class="skiff-colour-field" value="">
		<p><?php esc_html_e( 'Shown as the round colour swatch on product pages. Leave empty to use the default for this colour name.', 'skiff' ); ?></p>
	</div>
	<?php
}

/**
 * Edit-term screen field.
 *
 * @param WP_Term $term Term.
 */
function skiff_colour_term_edit_field( $term ) {
	$value = (string) get_term_meta( $term->term_id, 'skiff_colour', true );
	?>
	<tr class="form-field">
		<th scope="row"><label for="skiff-colour"><?php esc_html_e( 'Swatch colour', 'skiff' ); ?></label></th>
		<td>
			<input type="text" id="skiff-colour" name="skiff_colour" class="skiff-colour-field" value="<?php echo esc_attr( $value ); ?>">
			<p class="description"><?php esc_html_e( 'Shown as the round colour swatch on product pages. Leave empty to use the default for this colour name.', 'skiff' ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Save the swatch colour. Core has already checked the term form nonce at this point.
 *
 * @param int $term_id Term ID.
 */
function skiff_save_colour_term( $term_id ) {
	if ( ! current_user_can( 'edit_term', $term_id ) || ! isset( $_POST['skiff_colour'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by core (add-tag / update-tag).
		return;
	}
	$hex = sanitize_hex_color( wp_unslash( $_POST['skiff_colour'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( $hex ) {
		update_term_meta( $term_id, 'skiff_colour', $hex );
	} else {
		delete_term_meta( $term_id, 'skiff_colour' );
	}
}

/**
 * wp-color-picker on the colour term screens.
 *
 * @param string $hook Admin page hook.
 */
function skiff_colour_term_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) || ! $screen || ! in_array( $screen->taxonomy, array( 'pa_colour', 'pa_color' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".skiff-colour-field").wpColorPicker();});' );
}
add_action( 'admin_enqueue_scripts', 'skiff_colour_term_assets' );

/* ─────────────────────────── Warranty field (product edit) ─────────────────────────── */

/**
 * "Warranty" field in Product data → General (e.g. "1 year brand warranty").
 */
function skiff_warranty_field() {
	woocommerce_wp_text_input(
		array(
			'id'          => '_skiff_warranty',
			'label'       => __( 'Warranty', 'skiff' ),
			'placeholder' => __( 'e.g. 1 year brand warranty', 'skiff' ),
			'desc_tip'    => true,
			'description' => __( 'Shown beside the price and in the Specifications tab. Leave empty to hide.', 'skiff' ),
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'skiff_warranty_field' );

/**
 * Save the "Warranty" field (WooCommerce has verified its meta box nonce before this runs).
 *
 * @param WC_Product $product Product being saved.
 */
function skiff_save_warranty_field( $product ) {
	if ( isset( $_POST['_skiff_warranty'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- woocommerce_meta_nonce checked by WooCommerce.
		$product->update_meta_data( '_skiff_warranty', sanitize_text_field( wp_unslash( $_POST['_skiff_warranty'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
}
add_action( 'woocommerce_admin_process_product_object', 'skiff_save_warranty_field' );

/**
 * Brand name(s): WooCommerce Brands (product_brand), else a "Brand" attribute.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function skiff_pdp_brand( $product ) {
	$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	if ( taxonomy_exists( 'product_brand' ) ) {
		$names = wc_get_product_terms( $id, 'product_brand', array( 'fields' => 'names' ) );
		if ( $names ) {
			return implode( ', ', $names );
		}
	}
	foreach ( array( 'pa_brand', 'brand' ) as $attr ) {
		$value = $product->get_attribute( $attr );
		if ( '' !== $value ) {
			return $value;
		}
	}
	return '';
}

/**
 * Chips under the title (design): stock status, product code, brand, warranty.
 *
 * @param WC_Product $product Product.
 * @return array<int,array{label:string,value:string,tone:string}>
 */
function skiff_pdp_meta_chips( $product ) {
	$chips = array();
	if ( ! skiff_catalogue_mode() ) {
		$chips[] = array(
			'label' => __( 'Status', 'skiff' ),
			'value' => $product->is_in_stock() ? __( 'In stock', 'skiff' ) : __( 'Out of stock', 'skiff' ),
			'tone'  => $product->is_in_stock() ? 'ok' : 'out',
		);
	}
	if ( $product->get_sku() ) {
		$chips[] = array(
			'label' => __( 'Product code', 'skiff' ),
			'value' => $product->get_sku(),
			'tone'  => '',
		);
	}
	$brand = skiff_pdp_brand( $product );
	if ( '' !== $brand ) {
		$chips[] = array(
			'label' => __( 'Brand', 'skiff' ),
			'value' => $brand,
			'tone'  => '',
		);
	}
	$warranty = (string) $product->get_meta( '_skiff_warranty' );
	if ( '' !== $warranty ) {
		$chips[] = array(
			'label' => __( 'Warranty', 'skiff' ),
			'value' => $warranty,
			'tone'  => '',
		);
	}
	return (array) apply_filters( 'skiff_pdp_meta_chips', $chips, $product );
}

/* ─────────────────────────── Tabs ─────────────────────────── */

/**
 * Specifications rows (empty values are dropped).
 *
 * @param WC_Product $product Product.
 * @return array<int,array{0:string,1:string}>
 */
function skiff_pdp_specs( $product ) {
	$cat  = skiff_pdp_main_category( $product );
	$tags = wc_get_product_terms( $product->get_id(), 'product_tag', array( 'fields' => 'names' ) );
	$rows = array(
		array( __( 'Brand', 'skiff' ), skiff_pdp_brand( $product ) ),
		array( __( 'Category', 'skiff' ), $cat ? $cat->name : '' ),
		array( __( 'Type', 'skiff' ), implode( ', ', $tags ) ),
		array( __( 'Product code', 'skiff' ), $product->get_sku() ),
	);

	foreach ( $product->get_attributes() as $attribute ) {
		if ( ! $attribute->get_visible() ) {
			continue;
		}
		$values = $attribute->is_taxonomy()
			? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) )
			: $attribute->get_options();
		$rows[] = array( wc_attribute_label( $attribute->get_name(), $product ), implode( ', ', $values ) );
	}

	if ( $product->has_weight() ) {
		$rows[] = array( __( 'Weight', 'skiff' ), wc_format_weight( $product->get_weight() ) );
	}
	if ( $product->has_dimensions() ) {
		$rows[] = array( __( 'Dimensions', 'skiff' ), wc_format_dimensions( $product->get_dimensions( false ) ) );
	}

	$rows[] = array( __( 'Warranty', 'skiff' ), (string) $product->get_meta( '_skiff_warranty' ) );

	$rows = array_values(
		array_filter(
			$rows,
			static function ( $row ) {
				return '' !== trim( (string) $row[1] );
			}
		)
	);
	return (array) apply_filters( 'skiff_pdp_specs', $rows, $product );
}

/**
 * Note added under every description (design copy). Filter to '' to remove.
 *
 * @return string
 */
function skiff_pdp_description_note() {
	return (string) apply_filters(
		'skiff_product_description_note',
		__( '100% branded product. Bring the invoice to our GEC store, Chattogram, for warranty service.', 'skiff' )
	);
}

/* Delivery texts/fees (skiff_delivery_settings) live in inc/delivery.php. */

/* ─────────────────────────── Reviews ─────────────────────────── */

/**
 * Whether the reviews section shows at all (store setting + product's "Enable reviews").
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function skiff_pdp_reviews_enabled( $product ) {
	return wc_reviews_enabled() && $product->get_reviews_allowed();
}

/**
 * Review summary from WooCommerce's stored rating data (approved reviews only).
 *
 * @param WC_Product $product Product.
 * @return array{average:float,count:int,bars:array<int,array{stars:int,count:int,pct:float}>}
 */
function skiff_pdp_review_summary( $product ) {
	$counts = $product->get_rating_counts();
	$rated  = array_sum( $counts );
	$bars   = array();
	for ( $stars = 5; $stars >= 1; $stars-- ) {
		$n      = isset( $counts[ $stars ] ) ? (int) $counts[ $stars ] : 0;
		$bars[] = array(
			'stars' => $stars,
			'count' => $n,
			'pct'   => $rated ? round( $n / $rated * 100, 1 ) : 0,
		);
	}
	return array(
		'average' => (float) $product->get_average_rating(),
		'count'   => (int) $product->get_review_count(),
		'bars'    => $bars,
	);
}

/**
 * Approved top-level reviews, newest first.
 *
 * @param WC_Product $product Product.
 * @return WP_Comment[]
 */
function skiff_pdp_reviews( $product ) {
	return get_comments(
		array(
			'post_id' => $product->get_id(),
			'status'  => 'approve',
			'type'    => 'review',
			'parent'  => 0,
			'number'  => (int) apply_filters( 'skiff_pdp_reviews_max', 100 ),
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
		)
	);
}

/**
 * Stars markup (gold Material Symbols).
 *
 * @param float  $rating Rating 0–5.
 * @param string $cls    Extra class.
 * @return string
 */
function skiff_stars( $rating, $cls = '' ) {
	$html = '';
	for ( $n = 1; $n <= 5; $n++ ) {
		$html .= skiff_icon( 'star', $n <= round( $rating ) ? 'sk-ms--fill' : '' );
	}
	/* translators: %s: rating out of 5. */
	$label = sprintf( __( 'Rated %s out of 5', 'skiff' ), number_format_i18n( $rating, 1 ) );
	return '<span class="sk-stars' . ( $cls ? ' ' . esc_attr( $cls ) : '' ) . '" role="img" aria-label="' . esc_attr( $label ) . '">' . $html . '</span>';
}

/* ─────────────────────────── Related ─────────────────────────── */

/**
 * "You may also like": 8 related products, same main category first.
 *
 * @param WC_Product $product Product.
 * @return WC_Product[]
 */
function skiff_pdp_related_products( $product ) {
	$limit = (int) apply_filters( 'skiff_pdp_related_limit', 8 );
	$ids   = wc_get_related_products( $product->get_id(), $limit * 2, $product->get_upsell_ids() );
	$main  = skiff_pdp_main_category( $product );

	$same  = array();
	$other = array();
	foreach ( $ids as $id ) {
		if ( $main && has_term( $main->term_id, 'product_cat', $id ) ) {
			$same[] = $id;
		} else {
			$other[] = $id;
		}
	}
	$products = array();
	foreach ( array_slice( array_merge( $same, $other ), 0, $limit ) as $id ) {
		$p = wc_get_product( $id );
		if ( $p && $p->is_visible() ) {
			$products[] = $p;
		}
	}
	return $products;
}

/* ─────────────────────────── Add to cart ─────────────────────────── */

/**
 * "Buy Now" (button name skiff_buy_now): after a successful add, go straight to checkout.
 * Works for the plain form post (no JS) and the JS-submitted form alike.
 *
 * @param string|false $url Redirect URL.
 * @return string|false
 */
function skiff_buy_now_redirect( $url ) {
	if ( ! empty( $_REQUEST['skiff_buy_now'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- same as WooCommerce's add-to-cart form.
		return wc_get_checkout_url();
	}
	return $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'skiff_buy_now_redirect', 20 );

/**
 * wc-ajax=skiff_add_variation: add a variation to the cart and return cart fragments,
 * or { error, notices } with WooCommerce's notice markup.
 */
function skiff_ajax_add_variation() {
	if ( ! check_ajax_referer( 'skiff-pdp', 'nonce', false ) ) {
		wp_send_json(
			array(
				'error'   => true,
				'notices' => wc_print_notice( __( 'Your session expired. Please refresh the page and try again.', 'skiff' ), 'error', array(), true ),
			)
		);
	}

	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
	$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
	$quantity     = isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : 1;
	$posted       = array();
	foreach ( $_POST as $key => $value ) {
		if ( 0 === strpos( (string) $key, 'attribute_' ) ) {
			$posted[ sanitize_title( wp_unslash( $key ) ) ] = wc_clean( wp_unslash( $value ) );
		}
	}
	// phpcs:enable

	$product   = wc_get_product( $product_id );
	$variation = wc_get_product( $variation_id );
	if ( ! $product || ! $product->is_type( 'variable' ) || ! $variation || $variation->get_parent_id() !== $product_id ) {
		wc_add_notice( __( 'Please choose product options before adding this item to your cart.', 'skiff' ), 'error' );
		wp_send_json(
			array(
				'error'   => true,
				'notices' => wc_print_notices( true ),
			)
		);
	}

	// The variation's own attributes win; "any" attributes come from the form.
	$attributes = array();
	foreach ( $variation->get_variation_attributes() as $key => $value ) {
		$attributes[ $key ] = '' !== $value ? $value : ( isset( $posted[ $key ] ) ? $posted[ $key ] : '' );
	}

	$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $attributes );
	if ( $passed && false !== WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $attributes ) ) {
		do_action( 'woocommerce_ajax_added_to_cart', $product_id );
		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			wc_add_to_cart_message( array( $product_id => $quantity ), true );
		}
		WC_AJAX::get_refreshed_fragments(); // Sends JSON and exits.
	}

	wp_send_json(
		array(
			'error'   => true,
			'notices' => wc_print_notices( true ),
		)
	);
}
add_action( 'wc_ajax_skiff_add_variation', 'skiff_ajax_add_variation' );

/**
 * wc-ajax=skiff_cart_notices: return (and clear) pending WooCommerce notices, e.g. the
 * stock-limit error left in the session when wc-ajax=add_to_cart fails.
 */
function skiff_ajax_cart_notices() {
	check_ajax_referer( 'skiff-pdp', 'nonce' );
	wp_send_json( array( 'notices' => wc_print_notices( true ) ) );
}
add_action( 'wc_ajax_skiff_cart_notices', 'skiff_ajax_cart_notices' );

/**
 * Data for assets/js/single-product.js (window.skiffPdp).
 *
 * @param WC_Product $product Product.
 * @return array<string,mixed>
 */
function skiff_pdp_script_data( $product ) {
	$colour = false;
	if ( $product->is_type( 'variable' ) ) {
		foreach ( array_keys( $product->get_variation_attributes() ) as $name ) {
			$colour = $colour || skiff_is_colour_attribute( $name );
		}
	}
	return array(
		'addUrl'       => WC_AJAX::get_endpoint( 'add_to_cart' ),
		'variationUrl' => WC_AJAX::get_endpoint( 'skiff_add_variation' ),
		'noticesUrl'   => WC_AJAX::get_endpoint( 'skiff_cart_notices' ),
		'nonce'        => wp_create_nonce( 'skiff-pdp' ),
		'i18n'         => array(
			'choose'      => $colour ? __( 'Choose a colour first', 'skiff' ) : __( 'Choose an option first', 'skiff' ),
			'error'       => __( 'Something went wrong. Please try again.', 'skiff' ),
			/* translators: 1: current image, 2: total images. */
			'counter'     => __( '%1$s / %2$s', 'skiff' ),
			'unavailable' => __( 'Sorry, this combination is unavailable.', 'skiff' ),
		),
	);
}
