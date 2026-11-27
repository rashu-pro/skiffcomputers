<?php
/**
 * Header & footer data layer.
 *
 * Menu locations, Customizer settings, category/menu helpers and the removal
 * of Storefront's own header/footer output. Markup lives in template-parts/.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu locations. When a location has no menu assigned, the templates fall back
 * to product categories (primary / footer shop) or the design's default links.
 */
function skiff_register_menus() {
	register_nav_menus(
		array(
			'primary'        => __( 'Primary Menu', 'skiff' ),
			'footer_shop'    => __( 'Footer Shop', 'skiff' ),
			'footer_help'    => __( 'Footer Help', 'skiff' ),
		)
	);
}
add_action( 'after_setup_theme', 'skiff_register_menus', 20 );

/**
 * Storefront's header/footer actions are replaced by our own header.php / footer.php.
 * Unhook them (and the handheld footer bar) so nothing duplicates if they are ever fired.
 * Runs on init because the parent theme registers its hooks after this file loads.
 */
function skiff_unhook_storefront_chrome() {
	$header_hooks = array(
		'storefront_header_container'                 => 0,
		'storefront_skip_links'                       => 5,
		'storefront_site_branding'                    => 20,
		'storefront_secondary_navigation'             => 30,
		'storefront_header_container_close'           => 41,
		'storefront_primary_navigation_wrapper'       => 42,
		'storefront_primary_navigation'               => 50,
		'storefront_primary_navigation_wrapper_close' => 68,
		'storefront_social_icons'                     => 10,
		'storefront_product_search'                   => 40,
		'storefront_header_cart'                      => 60,
	);
	foreach ( $header_hooks as $callback => $priority ) {
		remove_action( 'storefront_header', $callback, $priority );
	}

	remove_action( 'storefront_footer', 'storefront_footer_widgets', 10 );
	remove_action( 'storefront_footer', 'storefront_credit', 20 );
	// Replaced by the Skiff bottom tab bar.
	remove_action( 'storefront_footer', 'storefront_handheld_footer_bar', 999 );
}
add_action( 'init', 'skiff_unhook_storefront_chrome', 20 );

/* ─────────────────────────── Customizer ─────────────────────────── */

/**
 * Default copy from the design prototype.
 *
 * @return array<string,string>
 */
function skiff_header_footer_defaults() {
	return array(
		'announcement_text' => '',
		'footer_text'       => __( 'Reliable computer store in Chattogram. 100% branded products, quality guaranteed.', 'skiff' ),
		'offers_url'        => '',
		'pc_builder_url'    => '',
		'newsletter_form'   => '',
	);
}

/**
 * Social networks shown in the footer, in order. Key => label.
 *
 * @return array<string,string>
 */
function skiff_social_networks() {
	return array(
		'facebook'  => __( 'Facebook', 'skiff' ),
		'instagram' => __( 'Instagram', 'skiff' ),
		'tiktok'    => __( 'TikTok', 'skiff' ),
		'whatsapp'  => __( 'WhatsApp', 'skiff' ),
	);
}

/**
 * Customizer section: announcement bar text, footer text and social links.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function skiff_customize_register( $wp_customize ) {
	$defaults = skiff_header_footer_defaults();

	$wp_customize->add_section(
		'skiff_header_footer',
		array(
			'title'    => __( 'Skiff Header & Footer', 'skiff' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'skiff_announcement_text',
		array(
			'default'           => $defaults['announcement_text'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'skiff_announcement_text',
		array(
			'section'     => 'skiff_header_footer',
			'label'       => __( 'Announcement bar text', 'skiff' ),
			'description' => __( 'Shown above the header on desktop. Leave empty to hide the bar.', 'skiff' ),
			'type'        => 'text',
		)
	);

	foreach (
		array(
			'offers_url'     => array( __( 'Header "Offers" link', 'skiff' ), __( 'Leave empty to link to products on sale.', 'skiff' ) ),
			'pc_builder_url' => array( __( 'Header "PC Builder" link', 'skiff' ), __( 'Leave empty to hide the PC Builder link.', 'skiff' ) ),
		) as $key => $def
	) {
		$wp_customize->add_setting(
			'skiff_' . $key,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'skiff_' . $key,
			array(
				'section'     => 'skiff_header_footer',
				'label'       => $def[0],
				'description' => $def[1],
				'type'        => 'url',
			)
		);
	}

	$wp_customize->add_setting(
		'skiff_newsletter_form',
		array(
			'default'           => '',
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'skiff_newsletter_form',
		array(
			'section'     => 'skiff_header_footer',
			'label'       => __( 'Newsletter form (Mailchimp for WP form ID)', 'skiff' ),
			'description' => __( 'Shown in the red strip above the footer. Leave empty to hide the strip.', 'skiff' ),
			'type'        => 'number',
		)
	);

	$wp_customize->add_setting(
		'skiff_footer_text',
		array(
			'default'           => $defaults['footer_text'],
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'skiff_footer_text',
		array(
			'section' => 'skiff_header_footer',
			'label'   => __( 'Footer intro text', 'skiff' ),
			'type'    => 'textarea',
		)
	);

	foreach ( skiff_social_networks() as $key => $label ) {
		$wp_customize->add_setting(
			'skiff_social_' . $key,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'skiff_social_' . $key,
			array(
				'section'     => 'skiff_header_footer',
				/* translators: %s: social network name. */
				'label'       => sprintf( __( '%s URL', 'skiff' ), $label ),
				'description' => 'whatsapp' === $key ? __( 'e.g. https://wa.me/8801XXXXXXXXX', 'skiff' ) : '',
				'type'        => 'url',
			)
		);
	}
}
add_action( 'customize_register', 'skiff_customize_register' );

/**
 * Announcement bar text (empty string hides the bar).
 *
 * @return string
 */
function skiff_get_announcement_text() {
	$defaults = skiff_header_footer_defaults();
	return (string) get_theme_mod( 'skiff_announcement_text', $defaults['announcement_text'] );
}

/**
 * Header "Offers" link: the Customizer URL, else the shop filtered to products on sale.
 *
 * @return string
 */
function skiff_get_offers_url() {
	$url = (string) get_theme_mod( 'skiff_offers_url', '' );
	if ( '' !== $url ) {
		return $url;
	}
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	return add_query_arg( 'on_sale', '1', $shop );
}

/**
 * Header "PC Builder" link ('' hides it).
 *
 * @return string
 */
function skiff_get_pc_builder_url() {
	return (string) get_theme_mod( 'skiff_pc_builder_url', '' );
}

/**
 * Newsletter strip above the footer: the Mailchimp for WP form markup, or '' when no form is set
 * or the plugin is inactive.
 *
 * @return string
 */
function skiff_get_newsletter_form() {
	$id = absint( get_theme_mod( 'skiff_newsletter_form', 0 ) );
	if ( ! $id || ! shortcode_exists( 'mc4wp_form' ) ) {
		return '';
	}
	return do_shortcode( '[mc4wp_form id="' . $id . '"]' );
}

/**
 * Footer payment chips: the titles of the enabled WooCommerce payment methods (filterable, e.g.
 * to add card brands).
 *
 * @return string[]
 */
function skiff_get_payment_chips() {
	$chips = array();
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
			if ( 'yes' === $gateway->enabled ) {
				$chips[] = wp_strip_all_tags( $gateway->get_title() );
			}
		}
	}
	return (array) apply_filters( 'skiff_payment_chips', $chips );
}

/**
 * Footer intro text.
 *
 * @return string
 */
function skiff_get_footer_text() {
	$defaults = skiff_header_footer_defaults();
	return (string) get_theme_mod( 'skiff_footer_text', $defaults['footer_text'] );
}

/**
 * Configured social links.
 *
 * @return array<string,array{label:string,url:string}>
 */
function skiff_get_social_links() {
	$links = array();
	foreach ( skiff_social_networks() as $key => $label ) {
		$url = (string) get_theme_mod( 'skiff_social_' . $key, '' );
		if ( '' !== $url ) {
			$links[ $key ] = array(
				'label' => $label,
				'url'   => $url,
			);
		}
	}
	return $links;
}

/* ─────────────────────────── Links & categories ─────────────────────────── */

/**
 * Account link: the Login page when signed out (inc/auth.php), My Account when signed in (falls
 * back to home when WooCommerce is inactive).
 *
 * @return string
 */
function skiff_get_account_url() {
	if ( ! is_user_logged_in() && function_exists( 'skiff_auth_page_id' ) && skiff_auth_page_id( 'login' ) ) {
		return skiff_get_login_url();
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );
}

/**
 * Track-order link: the account "Orders" endpoint.
 *
 * @return string
 */
function skiff_get_track_order_url() {
	return function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'orders' ) : skiff_get_account_url();
}

/**
 * Material Symbols icon per category slug (from the design). Filterable.
 *
 * @param string $slug Term slug.
 * @return string
 */
function skiff_get_category_icon( $slug ) {
	// First matching fragment of the slug wins (Skiff's categories: monitor, laptop, mouse, …).
	$icons = array(
		'monitor'    => 'desktop_windows',
		'laptop'     => 'laptop',
		'mouse'      => 'mouse',
		'keyboard'   => 'keyboard',
		'headphone'  => 'headphones',
		'earphone'   => 'headphones',
		'speaker'    => 'speaker',
		'webcam'     => 'videocam',
		'web-camera' => 'videocam',
		'camera'     => 'videocam',
		'dvr'        => 'videocam',
		'pen-drive'  => 'usb',
		'pendrive'   => 'usb',
		'router'     => 'router',
		'network'    => 'router',
		'ups'        => 'battery_charging_full',
		'power-bank' => 'battery_charging_full',
		'charger'    => 'power',
		'adapter'    => 'power',
		'cable'      => 'cable',
		'hdmi'       => 'settings_input_hdmi',
		'gamepad'    => 'sports_esports',
		'gaming'     => 'sports_esports',
		'printer'    => 'print',
		'component'  => 'memory',
		'ram'        => 'memory',
		'ssd'        => 'hard_drive',
		'hard-disk'  => 'hard_drive',
		'enclosure'  => 'hard_drive',
		'hub'        => 'dock',
		'dock'       => 'dock',
		'kvm'        => 'dock',
		'office'     => 'inventory_2',
		'gadget'     => 'bolt',
		'accessories'=> 'category',
	);
	$icon = 'sell';
	foreach ( $icons as $fragment => $name ) {
		if ( false !== strpos( (string) $slug, $fragment ) ) {
			$icon = $name;
			break;
		}
	}
	return (string) apply_filters( 'skiff_category_icon', $icon, $slug );
}

/**
 * Whether the current request is inside the given product category (or one of its descendants).
 *
 * @param WP_Term $term Product category.
 * @return bool
 */
function skiff_is_current_category( $term ) {
	if ( ! is_tax( 'product_cat' ) && ! is_singular( 'product' ) ) {
		return false;
	}
	if ( is_tax( 'product_cat' ) ) {
		$current = get_queried_object();
		return $current instanceof WP_Term
			&& ( (int) $current->term_id === (int) $term->term_id || term_is_ancestor_of( $term->term_id, $current->term_id, 'product_cat' ) );
	}
	return false;
}

/**
 * Top-level product categories as link arrays (ordered, empty ones included for now).
 *
 * @return array<int,array<string,mixed>>
 */
function skiff_get_category_links() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => false,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$links = array();
	foreach ( $terms as $i => $term ) {
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$links[] = array(
			'title'  => $term->name,
			'url'    => $url,
			'active' => skiff_is_current_category( $term ),
			'icon'   => skiff_get_category_icon( $term->slug ),
			'tone'   => 0 === $i % 2 ? 'peach' : 'blush',
			'count'  => (int) $term->count,
		);
	}
	return $links;
}

/**
 * Top-level items of the menu assigned to a location, or an empty array when none is assigned.
 *
 * @param string $location Registered menu location.
 * @return array<int,array<string,mixed>>
 */
function skiff_get_menu_links( $location ) {
	$locations = get_nav_menu_locations();
	if ( empty( $locations[ $location ] ) ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $locations[ $location ] );
	if ( empty( $items ) ) {
		return array();
	}

	$current_url = trailingslashit( set_url_scheme( home_url( add_query_arg( array() ) ) ) );
	$links       = array();
	$i           = 0;

	// Sub-items by parent ID, for the category bar dropdowns.
	$by_parent = array();
	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent ) {
			$by_parent[ (int) $item->menu_item_parent ][] = $item;
		}
	}

	foreach ( $items as $item ) {
		if ( (int) $item->menu_item_parent ) {
			continue;
		}

		$active = false;
		if ( 'taxonomy' === $item->type && 'product_cat' === $item->object ) {
			$term   = get_term( (int) $item->object_id, 'product_cat' );
			$active = $term instanceof WP_Term && skiff_is_current_category( $term );
		} elseif ( 'post_type' === $item->type ) {
			$active = is_singular() && (int) get_queried_object_id() === (int) $item->object_id;
		} else {
			$active = trailingslashit( set_url_scheme( $item->url ) ) === $current_url;
		}

		$slug = '';
		if ( 'taxonomy' === $item->type ) {
			$term = get_term( (int) $item->object_id, $item->object );
			$slug = $term instanceof WP_Term ? $term->slug : '';
		}

		$links[] = array(
			'title'    => $item->title,
			'url'      => $item->url,
			'active'   => $active,
			'icon'     => skiff_get_category_icon( $slug ),
			'tone'     => 0 === $i % 2 ? 'peach' : 'blush',
			'children' => skiff_get_menu_children( (int) $item->ID, $by_parent ),
		);
		++$i;
	}
	return $links;
}

/**
 * Nested sub-items of a menu item (title, url, children), for the category bar dropdowns.
 *
 * @param int                       $parent_id Menu item ID.
 * @param array<int,WP_Post[]>      $by_parent Menu items grouped by parent ID.
 * @param int                       $depth     Current depth (stops at 3 levels below the bar).
 * @return array<int,array{title:string,url:string,children:array}>
 */
function skiff_get_menu_children( $parent_id, array $by_parent, $depth = 1 ) {
	if ( empty( $by_parent[ $parent_id ] ) || $depth > 3 ) {
		return array();
	}
	$children = array();
	foreach ( $by_parent[ $parent_id ] as $item ) {
		$children[] = array(
			'title'    => $item->title,
			'url'      => $item->url,
			'children' => skiff_get_menu_children( (int) $item->ID, $by_parent, $depth + 1 ),
		);
	}
	return $children;
}

/**
 * Links for the main navigation and the mobile drawer: Primary Menu if assigned, else categories.
 *
 * @return array<int,array<string,mixed>>
 */
function skiff_get_primary_links() {
	$links = skiff_get_menu_links( 'primary' );
	if ( $links ) {
		return $links;
	}
	// No Primary Menu: the biggest top-level categories, so the bar stays on one line.
	$cats = skiff_get_category_links();
	usort(
		$cats,
		function ( $a, $b ) {
			return $b['count'] <=> $a['count'];
		}
	);
	return array_slice( $cats, 0, (int) apply_filters( 'skiff_nav_category_limit', 12 ) );
}

/**
 * First published page matching one of the given slugs, as a URL ('#' if none exists yet).
 *
 * @param string[] $slugs Candidate page slugs.
 * @return string
 */
function skiff_find_page_url( array $slugs ) {
	foreach ( $slugs as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			return get_permalink( $page );
		}
	}
	return '#';
}

/**
 * Footer column links used when the column's menu location is empty (the design's links).
 *
 * @param string $location footer_shop|footer_help.
 * @return array<int,array<string,mixed>>
 */
function skiff_get_footer_fallback_links( $location ) {
	if ( 'footer_shop' === $location ) {
		// Popular Categories: the top-level categories with the most products.
		$links = array_filter(
			skiff_get_category_links(),
			static function ( $link ) {
				return $link['count'] > 0;
			}
		);
		usort(
			$links,
			static function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);
		return array_slice( $links, 0, (int) apply_filters( 'skiff_footer_category_limit', 10 ) );
	}

	if ( 'footer_help' === $location ) {
		$defs = array(
			array( __( 'Track Order', 'skiff' ), skiff_get_track_order_url() ),
			array( __( 'Shipping Policy', 'skiff' ), skiff_find_page_url( array( 'shipping-policy', 'shipping', 'delivery' ) ) ),
			array( __( 'Returns & Refunds', 'skiff' ), skiff_find_page_url( array( 'returns-refunds', 'returns-and-refunds', 'refund_returns', 'returns' ) ) ),
			array( __( 'Privacy Policy', 'skiff' ), get_privacy_policy_url() ? get_privacy_policy_url() : '#' ),
			array( __( 'Terms & Conditions', 'skiff' ), function_exists( 'wc_terms_and_conditions_page_id' ) && wc_terms_and_conditions_page_id() ? get_permalink( wc_terms_and_conditions_page_id() ) : skiff_find_page_url( array( 'terms-conditions', 'terms-and-conditions', 'terms' ) ) ),
			array( __( 'Contact Us', 'skiff' ), skiff_find_page_url( array( 'contact-us', 'contact' ) ) ),
		);
	} else {
		return array();
	}

	$links = array();
	foreach ( $defs as $def ) {
		$links[] = array(
			'title'  => $def[0],
			'url'    => $def[1],
			'active' => false,
		);
	}
	return $links;
}

/**
 * Footer column links: the assigned menu, else the fallback.
 *
 * @param string $location footer_shop|footer_help.
 * @return array<int,array<string,mixed>>
 */
function skiff_get_footer_links( $location ) {
	$links = skiff_get_menu_links( $location );
	return $links ? $links : skiff_get_footer_fallback_links( $location );
}

/**
 * Footer "Company" column: phone, email and address from the "Skiff Contact"
 * Customizer section (inc/contact.php). Empty details are left out.
 *
 * @return array<int,array{icon:string,value:string,url:string}>
 */
function skiff_get_footer_contact_items() {
	$items    = array();
	$channels = function_exists( 'skiff_get_contact_channels' ) ? skiff_get_contact_channels() : array();

	foreach ( array( 'phone', 'email' ) as $key ) {
		if ( isset( $channels[ $key ] ) ) {
			$items[] = array(
				'icon'  => $channels[ $key ]['icon'],
				'value' => $channels[ $key ]['value'],
				'url'   => $channels[ $key ]['url'],
			);
		}
	}

	$address = function_exists( 'skiff_get_contact_setting' ) ? skiff_get_contact_setting( 'address' ) : '';
	if ( '' !== $address ) {
		$items[] = array(
			'icon'  => 'location_on',
			'value' => $address,
			'url'   => '',
		);
	}

	return $items;
}


/* ─────────────────────────── Rendering helpers ─────────────────────────── */

/**
 * Material Symbols icon span.
 *
 * @param string $name Ligature name.
 * @param string $cls  Extra classes.
 * @return string
 */
function skiff_icon( $name, $cls = '' ) {
	return '<span class="sk-ms' . ( $cls ? ' ' . esc_attr( $cls ) : '' ) . '" aria-hidden="true">' . esc_html( $name ) . '</span>';
}

/**
 * Logo <img>. Uses the Customizer custom logo (light variant only) when set,
 * otherwise the theme artwork.
 *
 * @param string $class   CSS class for the image.
 * @param string $variant 'light' (for cream backgrounds) or 'dark' (for charcoal backgrounds).
 * @return string
 */
function skiff_get_logo( $class, $variant = 'light' ) {
	$alt = __( 'Skiff Computers', 'skiff' );

	if ( 'light' === $variant && has_custom_logo() ) {
		return wp_get_attachment_image(
			(int) get_theme_mod( 'custom_logo' ),
			'full',
			false,
			array(
				'class' => $class,
				'alt'   => $alt,
			)
		);
	}

	$file = 'dark' === $variant ? 'logo-dark.png' : 'logo.png';
	$size = 'dark' === $variant ? array( 731, 200 ) : array( 1596, 450 );

	return sprintf(
		'<img class="%1$s" src="%2$s" width="%3$d" height="%4$d" alt="%5$s">',
		esc_attr( $class ),
		esc_url( get_stylesheet_directory_uri() . '/assets/images/' . $file ),
		$size[0],
		$size[1],
		esc_attr( $alt )
	);
}

/**
 * Social icon SVGs (from the design).
 *
 * @param string $key Network key.
 * @return string Trusted static markup.
 */
function skiff_get_social_svg( $key ) {
	$svgs = array(
		'facebook'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21h3.1z"/></svg>',
		'instagram' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor" stroke="none"/></svg>',
		'tiktok'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 3h-3.2v12.2a2.7 2.7 0 1 1-2.7-2.7c.3 0 .6 0 .8.1V9.3a6 6 0 1 0 5.1 5.9V9.1a7.6 7.6 0 0 0 4.4 1.4V7.3a4.4 4.4 0 0 1-4.4-4.3z"/></svg>',
		'whatsapp'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.4l-4.5 1.1z"/><path d="M9 8.2c.2-.4.5-.4.8-.4h.5c.2 0 .4.1.5.4l.7 1.6c.1.2 0 .5-.1.7l-.5.6c.6 1.2 1.6 2.2 2.8 2.8l.6-.5c.2-.2.5-.2.7-.1l1.6.7c.3.1.4.3.4.5v.5c0 .3 0 .6-.4.8-.6.4-1.4.6-2.2.4-2.6-.7-4.6-2.7-5.3-5.3-.2-.8 0-1.6.4-2.2z" fill="currentColor" stroke="none"/></svg>',
	);
	return isset( $svgs[ $key ] ) ? $svgs[ $key ] : '';
}

/**
 * Allowed-HTML list for the static social SVGs.
 *
 * @return array<string,array<string,bool>>
 */
function skiff_svg_kses() {
	$attrs = array(
		'width'           => true,
		'height'          => true,
		'viewbox'         => true,
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linejoin' => true,
		'aria-hidden'     => true,
		'd'               => true,
		'x'               => true,
		'y'               => true,
		'rx'              => true,
		'cx'              => true,
		'cy'              => true,
		'r'               => true,
	);
	return array(
		'svg'    => $attrs,
		'path'   => $attrs,
		'rect'   => $attrs,
		'circle' => $attrs,
	);
}
