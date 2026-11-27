<?php
/**
 * Homepage data layer.
 *
 * Product queries for the homepage sections (cached in short transients that are
 * invalidated whenever a product changes), the Customizer settings for the hero,
 * the two category sections and the "Seen on you" gallery, and small helpers used
 * by template-pages/template-home.php and template-parts/home/*.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request renders the Skiff Homepage template: a page using it, or the
 * static front page (front-page.php always renders it).
 *
 * @return bool
 */
function skiff_is_home_template() {
	return is_page_template( 'template-pages/template-home.php' )
		|| ( is_front_page() && 'page' === get_option( 'show_on_front' ) );
}

/**
 * Body class for the homepage template (lets it break out of Storefront's .col-full).
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_home_body_class( $classes ) {
	if ( skiff_is_home_template() ) {
		$classes[] = 'sk-home';
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_home_body_class' );

/**
 * Storefront prints a breadcrumb before the content; the homepage design has none.
 */
function skiff_home_remove_breadcrumb() {
	if ( skiff_is_home_template() ) {
		remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	}
}
add_action( 'wp', 'skiff_home_remove_breadcrumb' );

/* ─────────────────────────── Product queries ─────────────────────────── */

/**
 * Cache generation number. Bumping it invalidates every homepage transient at once;
 * stale ones expire on their own.
 *
 * @return int
 */
function skiff_home_cache_generation() {
	return (int) get_option( 'skiff_home_cache_gen', 1 );
}

/**
 * Invalidate the homepage product caches (hooked to product changes).
 */
function skiff_home_flush_cache() {
	update_option( 'skiff_home_cache_gen', skiff_home_cache_generation() + 1, false );
}
add_action( 'woocommerce_update_product', 'skiff_home_flush_cache' );
add_action( 'woocommerce_new_product', 'skiff_home_flush_cache' );
add_action( 'woocommerce_update_product_variation', 'skiff_home_flush_cache' );
add_action( 'woocommerce_product_set_stock_status', 'skiff_home_flush_cache' );
add_action( 'woocommerce_variation_set_stock_status', 'skiff_home_flush_cache' );
add_action( 'woocommerce_scheduled_sales', 'skiff_home_flush_cache', 20 );
add_action( 'woocommerce_delete_product_transients', 'skiff_home_flush_cache' );
add_action( 'trashed_post', 'skiff_home_flush_cache' );
add_action( 'untrashed_post', 'skiff_home_flush_cache' );
add_action( 'customize_save_after', 'skiff_home_flush_cache' );

/**
 * Product IDs for a homepage section, cached for a few minutes.
 *
 * @param string   $key      Cache key (unique per section + parameters).
 * @param callable $callback Returns int[] product IDs.
 * @return int[]
 */
function skiff_home_cached_ids( $key, $callback ) {
	$transient = 'skiff_home_' . md5( $key . '|' . skiff_home_cache_generation() );
	$ids       = get_transient( $transient );
	if ( false === $ids ) {
		$ids = array_map( 'intval', (array) call_user_func( $callback ) );
		set_transient( $transient, $ids, (int) apply_filters( 'skiff_home_cache_ttl', 15 * MINUTE_IN_SECONDS ) );
	}
	return $ids;
}

/**
 * Base wc_get_products() args shared by every section: published, visible in the
 * catalogue, and in stock when the store hides out-of-stock items.
 *
 * @param array<string,mixed> $args Section-specific args.
 * @return array<string,mixed>
 */
function skiff_home_query_args( array $args ) {
	$base = array(
		'status'     => 'publish',
		'visibility' => 'catalog',
		'return'     => 'ids',
	);
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$base['stock_status'] = 'instock';
	}
	return array_merge( $base, $args );
}

/**
 * Turn IDs into product objects, dropping anything that no longer exists or is not visible.
 *
 * @param int[] $ids Product IDs.
 * @return WC_Product[]
 */
function skiff_home_products( array $ids ) {
	$products = array();
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_visible() ) {
			$products[] = $product;
		}
	}
	return $products;
}

/**
 * Flash Deals: on-sale products, max 8.
 *
 * @return WC_Product[]
 */
function skiff_home_get_flash_products() {
	$limit = (int) apply_filters( 'skiff_home_flash_limit', 8 );
	$ids   = skiff_home_cached_ids(
		'flash|' . $limit,
		function () use ( $limit ) {
			$on_sale = wc_get_product_ids_on_sale();
			if ( empty( $on_sale ) ) {
				return array();
			}
			return wc_get_products(
				skiff_home_query_args(
					array(
						'include' => $on_sale,
						'limit'   => $limit,
						'orderby' => array(
							'menu_order' => 'ASC',
							'title'      => 'ASC',
						),
					)
				)
			);
		}
	);
	return skiff_home_products( $ids );
}

/**
 * When the flash deal countdown ends: the nearest future sale end date among the
 * given products (variations included), or the end of today in the store timezone.
 *
 * @param WC_Product[] $products Flash deal products.
 * @return int Unix timestamp.
 */
function skiff_home_get_flash_end( array $products ) {
	$now     = time();
	$nearest = 0;

	foreach ( $products as $product ) {
		$candidates = array( $product );
		if ( $product->is_type( 'variable' ) ) {
			$candidates = array_filter( array_map( 'wc_get_product', $product->get_children() ) );
		}
		foreach ( $candidates as $candidate ) {
			$to = $candidate->get_date_on_sale_to();
			if ( $to && $to->getTimestamp() > $now && ( ! $nearest || $to->getTimestamp() < $nearest ) ) {
				$nearest = $to->getTimestamp();
			}
		}
	}

	if ( ! $nearest ) {
		$nearest = ( new DateTimeImmutable( 'today 23:59:59', wp_timezone() ) )->getTimestamp();
	}
	return (int) apply_filters( 'skiff_home_flash_end', $nearest, $products );
}

/**
 * New Arrivals: the latest published products.
 *
 * @return WC_Product[]
 */
function skiff_home_get_new_products() {
	$limit = (int) apply_filters( 'skiff_home_new_limit', 10 );
	$ids   = skiff_home_cached_ids(
		'new|' . $limit,
		function () use ( $limit ) {
			return wc_get_products(
				skiff_home_query_args(
					array(
						'limit'   => $limit,
						'orderby' => array(
							'date' => 'DESC',
							'ID'   => 'DESC',
						),
					)
				)
			);
		}
	);
	return skiff_home_products( $ids );
}

/**
 * Products from one category, in the store's catalogue order.
 *
 * @param string $slug  product_cat slug.
 * @param int    $limit Max products.
 * @return WC_Product[]
 */
function skiff_home_get_category_products( $slug, $limit = 5 ) {
	if ( '' === $slug || ! term_exists( $slug, 'product_cat' ) ) {
		return array();
	}
	$ids = skiff_home_cached_ids(
		'cat|' . $slug . '|' . $limit,
		function () use ( $slug, $limit ) {
			return wc_get_products(
				skiff_home_query_args(
					array(
						'category' => array( $slug ),
						'limit'    => $limit,
						'orderby'  => array(
							'menu_order' => 'ASC',
							'title'      => 'ASC',
						),
					)
				)
			);
		}
	);
	return skiff_home_products( $ids );
}

/**
 * Best Sellers: top products by total_sales; ties break by ID like WooCommerce's
 * "Sort by popularity", so "View all" continues the same list.
 *
 * @return WC_Product[]
 */
function skiff_home_get_best_sellers() {
	$limit = (int) apply_filters( 'skiff_home_best_limit', 10 );
	$ids   = skiff_home_cached_ids(
		'best|' . $limit,
		function () use ( $limit ) {
			return wc_get_products(
				skiff_home_query_args(
					array(
						'limit'    => $limit,
						'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'orderby'  => array(
							'meta_value_num' => 'DESC',
							'ID'             => 'DESC',
						),
					)
				)
			);
		}
	);
	return skiff_home_products( $ids );
}

/* ─────────────────────────── Links ─────────────────────────── */

/**
 * Shop page URL with optional query args.
 *
 * @param array<string,string> $args Query args.
 * @return string
 */
function skiff_shop_url( array $args = array() ) {
	$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * Product category link by slug, falling back to the shop page when the term doesn't exist.
 *
 * @param string $slug product_cat slug.
 * @return string
 */
function skiff_category_url( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	$url  = $term ? get_term_link( $term ) : '';
	return ( $url && ! is_wp_error( $url ) ) ? $url : skiff_shop_url();
}

/* ─────────────────────────── Customizer ─────────────────────────── */

/**
 * Max number of hero slides editable in the Customizer.
 */
const SKIFF_HERO_SLIDES = 3;

/**
 * Number of category tabs in the homepage "Featured Products" section (plus "All").
 */
const SKIFF_HOME_TABS = 4;

/**
 * Homepage side banners (right of the slider): Customizer key => defaults. The first is the
 * emphasised (red tint) banner, the second the subdued one.
 *
 * @return array<string,array<string,string>>
 */
function skiff_home_side_banner_defaults() {
	return array(
		'side_1' => array(
			'kicker' => __( 'New arrival', 'skiff' ),
			'title'  => __( 'Ugreen Power Banks', 'skiff' ),
			'cta'    => __( 'Shop now', 'skiff' ),
			'url'    => '',
			'icon'   => 'battery_charging_full',
		),
		'side_2' => array(
			'kicker' => __( 'Visit our store', 'skiff' ),
			'title'  => __( 'Central Shopping Complex, GEC', 'skiff' ),
			'cta'    => __( 'Get directions', 'skiff' ),
			'url'    => '',
			'icon'   => 'location_on',
		),
	);
}

/**
 * Sanitize a product_cat slug from the Customizer select.
 *
 * @param string $value Submitted slug.
 * @return string
 */
function skiff_sanitize_product_cat( $value ) {
	$value = sanitize_title( $value );
	return ( '' === $value || term_exists( $value, 'product_cat' ) ) ? $value : '';
}

/**
 * Default homepage H1.
 *
 * @return string
 */
function skiff_home_h1_default() {
	return __( 'Skiff Computers — computer accessories, components, laptops and monitors in Chattogram', 'skiff' );
}

/**
 * Homepage H1 text (Customizer → Skiff Homepage → Hero slider).
 *
 * @return string
 */
function skiff_home_h1() {
	$text = trim( (string) get_theme_mod( 'skiff_home_h1', skiff_home_h1_default() ) );
	return '' !== $text ? $text : skiff_home_h1_default();
}

/**
 * Customizer: "Skiff Homepage" panel with hero, category sections and gallery.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function skiff_home_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'skiff_home',
		array(
			'title'       => __( 'Skiff Homepage', 'skiff' ),
			'description' => __( 'Content for the page using the "Skiff Homepage" template.', 'skiff' ),
			'priority'    => 31,
		)
	);

	// Hero slides.
	$wp_customize->add_section(
		'skiff_home_hero',
		array(
			'title'       => __( 'Hero slider', 'skiff' ),
			'panel'       => 'skiff_home',
			'description' => __( 'Up to 3 slides; a slide without an image is skipped. Recommended size 1600 × 550 px (mobile image: about 800 × 450 px). With no slides set, the theme\'s default banners are shown.', 'skiff' ),
		)
	);
	// Page heading (H1): the hero is image-only, so the heading is for screen readers and search engines.
	$wp_customize->add_setting(
		'skiff_home_h1',
		array(
			'default'           => skiff_home_h1_default(),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'skiff_home_h1',
		array(
			'section'     => 'skiff_home_hero',
			'label'       => __( 'Homepage heading (H1)', 'skiff' ),
			'description' => __( 'Not shown on screen (the slides carry the visual message), but read by screen readers and search engines. Describe the shop in one line.', 'skiff' ),
			'type'        => 'text',
			'priority'    => 1,
		)
	);

	for ( $n = 1; $n <= SKIFF_HERO_SLIDES; $n++ ) {
		$fields = array(
			'image'        => array( __( 'Slide %d image', 'skiff' ), 'media' ),
			'image_mobile' => array( __( 'Slide %d mobile image (optional)', 'skiff' ), 'media' ),
			'alt'          => array( __( 'Slide %d alt text', 'skiff' ), 'text' ),
			'link'         => array( __( 'Slide %d link', 'skiff' ), 'url' ),
		);
		foreach ( $fields as $field => $def ) {
			$id = "skiff_hero_{$n}_{$field}";
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => '',
					'sanitize_callback' => 'media' === $def[1] ? 'absint' : ( 'url' === $def[1] ? 'esc_url_raw' : 'sanitize_text_field' ),
				)
			);
			/* translators: %d: slide number. */
			$label = sprintf( $def[0], $n );
			if ( 'media' === $def[1] ) {
				$wp_customize->add_control(
					new WP_Customize_Media_Control(
						$wp_customize,
						$id,
						array(
							'section'   => 'skiff_home_hero',
							'label'     => $label,
							'mime_type' => 'image',
						)
					)
				);
			} else {
				$wp_customize->add_control(
					$id,
					array(
						'section' => 'skiff_home_hero',
						'label'   => $label,
						'type'    => $def[1],
					)
				);
			}
		}
	}

	// Side banners.
	$wp_customize->add_section(
		'skiff_home_side',
		array(
			'title'       => __( 'Side banners', 'skiff' ),
			'panel'       => 'skiff_home',
			'description' => __( 'The two banners beside the slider (below it on phones). Icon: a Material Symbols name, e.g. battery_charging_full, location_on, local_offer. Leave a title empty to hide that banner.', 'skiff' ),
		)
	);
	$side_labels = array(
		'side_1' => __( 'Banner 1 (highlighted)', 'skiff' ),
		'side_2' => __( 'Banner 2 (subtle)', 'skiff' ),
	);
	$side_fields = array(
		'kicker' => array( __( '%s: small label', 'skiff' ), 'text', 'sanitize_text_field' ),
		'title'  => array( __( '%s: title', 'skiff' ), 'text', 'sanitize_text_field' ),
		'cta'    => array( __( '%s: link text', 'skiff' ), 'text', 'sanitize_text_field' ),
		'url'    => array( __( '%s: link URL', 'skiff' ), 'url', 'esc_url_raw' ),
		'icon'   => array( __( '%s: icon', 'skiff' ), 'text', 'sanitize_key' ),
	);
	foreach ( skiff_home_side_banner_defaults() as $key => $def ) {
		foreach ( $side_fields as $field => $f ) {
			$id = "skiff_home_{$key}_{$field}";
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $def[ $field ],
					'sanitize_callback' => $f[2],
				)
			);
			$wp_customize->add_control(
				$id,
				array(
					'section' => 'skiff_home_side',
					/* translators: %s: banner name. */
					'label'   => sprintf( $f[0], $side_labels[ $key ] ),
					'type'    => $f[1],
				)
			);
		}
	}

	// Featured Products tabs.
	$wp_customize->add_section(
		'skiff_home_tabs',
		array(
			'title'       => __( 'Featured Products', 'skiff' ),
			'panel'       => 'skiff_home',
			'description' => __( '"All" shows products marked Featured (★ in Products) first, then fills up with products from the category tabs (or the newest products when there are no tabs). Each tab shows one category. With no tabs chosen, the four biggest categories are used.', 'skiff' ),
		)
	);
	$choices = array( '' => __( '— None —', 'skiff' ) );
	$terms   = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$choices[ $term->slug ] = $term->name;
		}
	}
	for ( $n = 1; $n <= SKIFF_HOME_TABS; $n++ ) {
		$wp_customize->add_setting(
			"skiff_home_tab_{$n}",
			array(
				'default'           => '',
				'sanitize_callback' => 'skiff_sanitize_product_cat',
			)
		);
		$wp_customize->add_control(
			"skiff_home_tab_{$n}",
			array(
				'section' => 'skiff_home_tabs',
				/* translators: %d: tab number. */
				'label'   => sprintf( __( 'Tab %d category', 'skiff' ), $n ),
				'type'    => 'select',
				'choices' => $choices,
			)
		);
	}
}
add_action( 'customize_register', 'skiff_home_customize_register' );

/* ─────────────────────────── Section data ─────────────────────────── */

/**
 * Hero slides from the Customizer, or the theme's default banner.
 *
 * @return array<int,array{image:int,image_mobile:int,src:string,alt:string,link:string}>
 */
function skiff_home_get_hero_slides() {
	$slides = array();
	for ( $n = 1; $n <= SKIFF_HERO_SLIDES; $n++ ) {
		$image = (int) get_theme_mod( "skiff_hero_{$n}_image", 0 );
		if ( ! $image || ! wp_attachment_is_image( $image ) ) {
			continue;
		}
		$mobile   = (int) get_theme_mod( "skiff_hero_{$n}_image_mobile", 0 );
		$slides[] = array(
			'image'        => $image,
			'image_mobile' => wp_attachment_is_image( $mobile ) ? $mobile : 0,
			'src'          => '',
			'alt'          => (string) get_theme_mod( "skiff_hero_{$n}_alt", '' ),
			'link'         => (string) get_theme_mod( "skiff_hero_{$n}_link", '' ),
		);
	}

	if ( ! $slides ) {
		// Theme default banners (assets/images/hero/) until slides are set in the Customizer.
		$img_uri = get_stylesheet_directory_uri() . '/assets/images/hero/';
		$slides  = array(
			array(
				'image'        => 0,
				'image_mobile' => 0,
				'src'          => $img_uri . 'hikvision-monitor.jpg',
				'webp_srcset'  => $img_uri . 'hikvision-monitor-800.webp 800w, ' . $img_uri . 'hikvision-monitor.webp 1600w',
				'width'        => 1600,
				'height'       => 582,
				'alt'          => __( 'Hikvision DS-D5022F2 CBD 21.5 inch FHD monitor — offer price 8,500 BDT', 'skiff' ),
				'link'         => skiff_shop_url( array( 's' => 'Hikvision monitor', 'post_type' => 'product' ) ),
			),
			array(
				'image'        => 0,
				'image_mobile' => 0,
				'src'          => $img_uri . 'ugreen-power-bank.jpg',
				'webp_srcset'  => $img_uri . 'ugreen-power-bank-800.webp 800w, ' . $img_uri . 'ugreen-power-bank.webp 1600w',
				'width'        => 1600,
				'height'       => 582,
				'alt'          => __( 'Ugreen 95670B 165W 20000mAh power bank with retractable cable', 'skiff' ),
				'link'         => skiff_shop_url( array( 's' => 'Ugreen power bank', 'post_type' => 'product' ) ),
			),
			array(
				'image'        => 0,
				'image_mobile' => 0,
				'src'          => $img_uri . 'havit-h2002p.jpg',
				'webp_srcset'  => $img_uri . 'havit-h2002p-800.webp 800w, ' . $img_uri . 'havit-h2002p.webp 1600w',
				'width'        => 1600,
				'height'       => 582,
				'alt'          => __( 'Havit Gamenote H2002P USB 7.1 gaming headphone', 'skiff' ),
				'link'         => skiff_shop_url( array( 's' => 'Havit H2002P', 'post_type' => 'product' ) ),
			),
		);
	}
	return (array) apply_filters( 'skiff_home_hero_slides', $slides );
}

/**
 * `sizes` for hero images: the slide fills .sk-wrap (max 1312px) minus its side gutters.
 * Shared by the <img> and the preload so the browser reuses the preloaded file.
 *
 * @return string
 */
function skiff_home_hero_sizes() {
	return '(min-width: 1320px) 940px, (min-width: 900px) 72vw, calc(100vw - 32px)';
}

/**
 * Preload the first hero slide (the mobile LCP element) with the same srcset/sizes as its
 * markup, so the image request starts while the stylesheets are still loading.
 *
 * @param array $resources Resources to preload.
 * @return array
 */
function skiff_home_preload_hero( $resources ) {
	if ( ! skiff_is_home_template() ) {
		return $resources;
	}
	$slides = skiff_home_get_hero_slides();
	$slide  = $slides ? reset( $slides ) : null;
	if ( ! $slide ) {
		return $resources;
	}

	if ( ! empty( $slide['image'] ) ) {
		$desktop = array(
			'as'            => 'image',
			'href'          => (string) wp_get_attachment_image_url( $slide['image'], 'full' ),
			'imagesrcset'   => (string) wp_get_attachment_image_srcset( $slide['image'], 'full' ),
			'imagesizes'    => skiff_home_hero_sizes(),
			'fetchpriority' => 'high',
		);
		if ( '' === $desktop['imagesrcset'] ) {
			unset( $desktop['imagesrcset'], $desktop['imagesizes'] );
		}
		if ( ! empty( $slide['image_mobile'] ) ) {
			// Matches the <source media> in template-parts/home/hero.php.
			$desktop['media'] = '(min-width: 820px)';
			$resources[]      = array(
				'as'            => 'image',
				'href'          => (string) wp_get_attachment_image_url( $slide['image_mobile'], 'full' ),
				'media'         => '(max-width: 819.98px)',
				'fetchpriority' => 'high',
			);
		}
		$resources[] = $desktop;
	} elseif ( ! empty( $slide['webp_srcset'] ) ) {
		$resources[] = array(
			'as'            => 'image',
			'type'          => 'image/webp',
			'imagesrcset'   => $slide['webp_srcset'],
			'imagesizes'    => skiff_home_hero_sizes(),
			'fetchpriority' => 'high',
		);
	} elseif ( ! empty( $slide['src'] ) ) {
		$resources[] = array(
			'as'            => 'image',
			'href'          => $slide['src'],
			'fetchpriority' => 'high',
		);
	}
	return $resources;
}
add_filter( 'wp_preload_resources', 'skiff_home_preload_hero' );

/**
 * Category circles: top-level product categories with thumbnail and tone.
 *
 * @return array<int,array{name:string,url:string,thumb:int,icon:string,tone:string}>
 */
function skiff_home_get_category_circles() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => (int) apply_filters( 'skiff_home_category_limit', 16 ),
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$tones   = (array) apply_filters( 'skiff_category_tones', array( 'peach', 'blush' ) );
	$circles = array();
	foreach ( array_values( $terms ) as $i => $term ) {
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$circles[] = array(
			'name'  => $term->name,
			'url'   => $url,
			'thumb' => (int) get_term_meta( $term->term_id, 'thumbnail_id', true ),
			'icon'  => skiff_get_category_icon( $term->slug ),
			'tone'  => $tones[ $i % count( $tones ) ],
		);
	}
	return $circles;
}

/**
 * Featured products for the "All" tab: products marked Featured, else the newest.
 *
 * @return WC_Product[]
 */
function skiff_home_get_featured_products() {
	$limit = (int) apply_filters( 'skiff_home_featured_limit', 10 );
	$ids   = skiff_home_cached_ids(
		'featured|' . $limit,
		function () use ( $limit ) {
			$ids = wc_get_products(
				skiff_home_query_args(
					array(
						'featured' => true,
						'limit'    => $limit,
						'orderby'  => array(
							'menu_order' => 'ASC',
							'date'       => 'DESC',
						),
					)
				)
			);
			return $ids ? $ids : wc_get_products(
				skiff_home_query_args(
					array(
						'limit'   => $limit,
						'orderby' => array(
							'date' => 'DESC',
							'ID'   => 'DESC',
						),
					)
				)
			);
		}
	);
	return skiff_home_products( $ids );
}

/**
 * Featured Products tabs: "All" plus up to SKIFF_HOME_TABS category tabs (Customizer, else the
 * biggest top-level categories). Tabs without products are dropped.
 *
 * @return array<int,array{key:string,label:string,url:string,products:WC_Product[]}>
 */
function skiff_home_get_featured_tabs() {
	$tabs = array(
		array(
			'key'      => 'all',
			'label'    => __( 'All', 'skiff' ),
			'url'      => skiff_shop_url(),
			'products' => skiff_home_get_featured_products(),
		),
	);

	$slugs = array();
	for ( $n = 1; $n <= SKIFF_HOME_TABS; $n++ ) {
		$slug = (string) get_theme_mod( "skiff_home_tab_{$n}", '' );
		if ( '' !== $slug ) {
			$slugs[] = $slug;
		}
	}
	if ( ! $slugs ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => SKIFF_HOME_TABS,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				'fields'     => 'id=>slug',
			)
		);
		$slugs = is_wp_error( $terms ) ? array() : array_values( $terms );
	}

	foreach ( array_unique( $slugs ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$products = skiff_home_get_category_products( $slug, (int) apply_filters( 'skiff_home_featured_limit', 10 ) );
		if ( $products ) {
			$tabs[] = array(
				'key'      => $slug,
				'label'    => $term->name,
				'url'      => skiff_category_url( $slug ),
				'products' => $products,
			);
		}
	}
	// Top "All" up to the limit with products from the category tabs, taken in turn.
	$limit = (int) apply_filters( 'skiff_home_featured_limit', 10 );
	$all   = $tabs[0]['products'];
	$seen  = array();
	foreach ( $all as $product ) {
		$seen[ $product->get_id() ] = true;
	}
	$pools = array();
	foreach ( array_slice( $tabs, 1 ) as $tab ) {
		$pools[] = $tab['products'];
	}
	while ( count( $all ) < $limit && $pools ) {
		foreach ( array_keys( $pools ) as $i ) {
			$product = array_shift( $pools[ $i ] );
			if ( null === $product ) {
				unset( $pools[ $i ] );
				continue;
			}
			if ( count( $all ) < $limit && ! isset( $seen[ $product->get_id() ] ) ) {
				$seen[ $product->get_id() ] = true;
				$all[]                      = $product;
			}
		}
	}
	$tabs[0]['products'] = $all;

	return empty( $tabs[0]['products'] ) && 1 === count( $tabs ) ? array() : $tabs;
}

/**
 * Side banners with Customizer values; a banner without a title is left out.
 *
 * @return array<int,array{key:string,kicker:string,title:string,cta:string,url:string,icon:string}>
 */
function skiff_home_get_side_banners() {
	$banners = array();
	foreach ( skiff_home_side_banner_defaults() as $key => $def ) {
		$b = array( 'key' => $key );
		foreach ( $def as $field => $default ) {
			$b[ $field ] = (string) get_theme_mod( "skiff_home_{$key}_{$field}", $default );
		}
		if ( '' === $b['title'] ) {
			continue;
		}
		if ( '' === $b['url'] ) {
			$b['url'] = 'side_2' === $key
				? skiff_find_page_url( array( 'contact-us', 'contact' ) )
				: skiff_shop_url( array( 's' => 'power bank', 'post_type' => 'product' ) );
		}
		if ( '' === $b['icon'] ) {
			$b['icon'] = 'arrow_forward';
		}
		$banners[] = $b;
	}
	return (array) apply_filters( 'skiff_home_side_banners', $banners );
}

/**
 * Trust badges. Filter `skiff_trust_badges` to change them.
 *
 * @return array<int,array{icon:string,title:string,text:string}>
 */
function skiff_get_trust_badges() {
	return (array) apply_filters(
		'skiff_trust_badges',
		array(
			array(
				'icon'  => 'verified',
				'title' => __( '100% Branded', 'skiff' ),
				'text'  => __( 'Genuine products only', 'skiff' ),
			),
			array(
				'icon'  => 'support_agent',
				'title' => __( 'Warranty Support', 'skiff' ),
				'text'  => __( 'Hassle-free service in store', 'skiff' ),
			),
			array(
				'icon'  => 'local_shipping',
				'title' => __( 'Fast Delivery', 'skiff' ),
				'text'  => __( 'Across Bangladesh', 'skiff' ),
			),
			array(
				'icon'  => 'payments',
				'title' => __( 'Cash on Delivery', 'skiff' ),
				'text'  => __( 'Pay when it arrives', 'skiff' ),
			),
		)
	);
}
