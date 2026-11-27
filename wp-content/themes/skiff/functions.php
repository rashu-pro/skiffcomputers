<?php
/**
 * Storefront Child functions and definitions — Skiff.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feature modules live in /inc and are loaded here, one require per file.
 */

/**
 * Header & footer: menu locations (Primary, Footer Shop/Help), Customizer settings
 * (announcement bar, footer text, social links), category helpers, and unhooking
 * Storefront's own header/footer output. Markup: header.php, footer.php, template-parts/.
 */
require_once get_stylesheet_directory() . '/inc/header.php';

/**
 * Fonts: the Material Symbols icon list (SKIFF_ICON_NAMES — add new icons there) and the
 * subsetted icon-font URL built from it, Google Fonts preconnect hints, the self-hosted
 * DejaVu Sans preload, and dropping Storefront's unused Source Sans Pro.
 */
require_once get_stylesheet_directory() . '/inc/fonts.php';

/**
 * Script loading: jQuery, jQuery Migrate and all skiff-* scripts load with `defer` (WordPress
 * keeps them blocking wherever a dependent can't be deferred).
 */
require_once get_stylesheet_directory() . '/inc/script-loading.php';

/**
 * Mini cart drawer: cart count/total, mini-cart contents, WooCommerce cart fragments
 * and the AJAX remove-item endpoint.
 */
require_once get_stylesheet_directory() . '/inc/cart-drawer.php';

/**
 * Mobile bottom tab bar: active tab, visibility and the has-tabbar body class.
 */
require_once get_stylesheet_directory() . '/inc/mobile-tabbar.php';

/**
 * Catalogue mode (Customizer → Skiff Catalogue Mode, off by default): hides prices everywhere,
 * makes products unpurchasable and swaps Add to Cart / Buy Now for "Contact Us" (opens the
 * Contact page with the product enquiry pre-filled).
 */
require_once get_stylesheet_directory() . '/inc/catalogue-mode.php';

/**
 * Product card: price/"New"/CTA helpers and skiff_product_card() for
 * template-parts/product/card.php (homepage now; reusable on shop/category pages).
 */
require_once get_stylesheet_directory() . '/inc/product-card.php';

/**
 * Homepage: cached section queries, Customizer panel (hero slides, category sections,
 * "Seen on you" gallery) and section data for template-pages/template-home.php.
 */
require_once get_stylesheet_directory() . '/inc/home.php';

/**
 * Shop filters used by homepage links: ?on_sale=1 on the shop and product archives.
 */
require_once get_stylesheet_directory() . '/inc/shop-filters.php';

/**
 * Product listing (shop, categories, tags, product search): mode/title/breadcrumb, sort,
 * price filter, active chips, paging and empty states for woocommerce/archive-product.php;
 * 12 per page; unhooks Storefront/WooCommerce's default archive output.
 */
require_once get_stylesheet_directory() . '/inc/shop-archive.php';

/**
 * Attribute filters on the listings (?filter_brand=hp,dell — WooCommerce layered nav, values OR'd)
 * with counts, plus WooCommerce → Shop Filters (which attributes show, order, expanded).
 */
require_once get_stylesheet_directory() . '/inc/shop-attribute-filters.php';

/**
 * Live search: product dropdown under the header search (wc-ajax=skiff_search: cached title/SKU
 * matches + categories) and window.skiffSearch for assets/js/live-search.js.
 */
require_once get_stylesheet_directory() . '/inc/live-search.php';

/**
 * Single product page: unhooks the default WooCommerce/Storefront output (no flexslider/zoom),
 * gallery/price/stock/swatch/spec/review/related data for template-parts/single-product/*,
 * Skiff Delivery Customizer section, "Care" product field, pa_colour swatch colour field,
 * Buy Now redirect and the wc-ajax endpoints for adding variations / returning notices.
 */
require_once get_stylesheet_directory() . '/inc/single-product.php';

/**
 * Delivery (product page, cart, checkout): "Skiff Delivery" Customizer section (Inside / Outside
 * Chattogram), free-delivery threshold + the real free-shipping rule, delivery estimate.
 */
require_once get_stylesheet_directory() . '/inc/delivery.php';

/**
 * Cart page (classic [woocommerce_cart]): unhooks Storefront/WooCommerce defaults, swaps
 * WooCommerce's cart.js for ours, and helpers for woocommerce/cart/* and template-parts/cart/*.
 */
require_once get_stylesheet_directory() . '/inc/cart.php';

/**
 * Checkout fields: Full name (split into first/last), BD phone (+88, validated, normalised),
 * optional email, hidden country (BD), District / Area (district-dependent areas with "Other")
 * / Full address, the order note, and the design's inline error messages.
 */
require_once get_stylesheet_directory() . '/inc/checkout-fields.php';

/**
 * Checkout page (classic [woocommerce_checkout]): unhooks Storefront/WooCommerce defaults, the
 * section renderers, read-only delivery cards (fragment), payment card designs, order summary
 * data, terms line, and window.skiffCheckout. Templates: woocommerce/checkout/*,
 * template-parts/checkout/*.
 */
require_once get_stylesheet_directory() . '/inc/checkout.php';

/**
 * Order confirmation: thank-you page data (summary, details, payment note, Track Order),
 * optional order-number prefix (+ admin/tracking search), and the delivery/ETA lines in emails.
 */
require_once get_stylesheet_directory() . '/inc/order-confirmation.php';

/**
 * Emails: Skiff-branded WooCommerce emails (cream page, logo, charcoal footer) and an order-received
 * email that mirrors the confirmation page. Brand CSS is inlined via woocommerce_email_styles.
 * Templates: woocommerce/emails/email-header.php, email-footer.php, customer-processing-order.php.
 */
require_once get_stylesheet_directory() . '/inc/emails.php';

/**
 * My Account: page chrome, account menu (icons, no Downloads), order cards / status chips /
 * order view data, "Delivery address" wording, +88 phone and the BD phone check on the address
 * form, and the centred sign-in / password screens. Templates: woocommerce/myaccount/*,
 * template-parts/account/*.
 */
require_once get_stylesheet_directory() . '/inc/account.php';

/**
 * Sign in / Create account pages ("Skiff Auth Page" template on Login and Register, created once
 * on first admin load), signed-out My Account → Login redirects (with return-to), post-login /
 * registration redirects, noindex and no-cache. Template: template-pages/template-auth.php,
 * template-parts/account/{login,register}-form.php.
 */
require_once get_stylesheet_directory() . '/inc/auth.php';

/**
 * Email verification for Register-page sign-ups: unverified accounts can't sign in until they
 * click the emailed link (48 h, resend with throttle); the link signs them in and shows the
 * "account is ready" screen. Admin "Email verified" column. Template: template-parts/account/verify-sent.php.
 */
require_once get_stylesheet_directory() . '/inc/email-verification.php';

/**
 * Password strength: 8+ characters, upper + lowercase, a number or symbol, not common, not the
 * email name — enforced on registration, reset, My profile and checkout account creation, with a
 * live meter + checklist (assets/js/password-strength.js) replacing WooCommerce's meter.
 */
require_once get_stylesheet_directory() . '/inc/password-strength.php';

/**
 * Admin login screen: Skiff logo (linking to the shop) instead of the WordPress logo.
 */
require_once get_stylesheet_directory() . '/inc/admin-login.php';

/**
 * Legal pages: chrome for the "Skiff Legal Page" template (Privacy Policy, Terms, Returns)
 * and the anchored "On this page" list built from the page's H2s.
 * Template: template-pages/template-legal.php.
 */
require_once get_stylesheet_directory() . '/inc/legal.php';

/**
 * Contact page: chrome for the "Skiff Contact Page" template, Customizer → Skiff Contact
 * (phone, WhatsApp, email, address, hours), the theme's Contact Form 7 form (created once on
 * first admin load), BD phone check, and CF7 assets on that page only.
 * Template: template-pages/template-contact.php.
 */
require_once get_stylesheet_directory() . '/inc/contact.php';

/**
 * Skiff admin tools (ported from woodmart-child), WooCommerce → Products / Tools screens:
 * stock & price update from the POS CSV (+ WP-CLI), import new products from CSV, find missing
 * products / price mismatches, export / hide products without images.
 */
foreach ( array( 'stock-update-csv', 'import-new-products-from-csv', 'find-missing-products', 'find-price-mismatches', 'export-imageless-products', 'hide-imageless-products' ) as $skiff_tool ) {
	require_once get_stylesheet_directory() . '/inc/admin-tools/' . $skiff_tool . '.php';
}

/**
 * 11.11 Mega Sale campaign (ported from woodmart-child): "11.11 Offer" page template
 * (page-templates/template-offer-1111.php), WooCommerce → 11.11 Campaign settings, AJAX product
 * grid, [skiff_1111_countdown] shortcode and the CSV/WP-CLI tagging helper.
 */
require_once get_stylesheet_directory() . '/inc/offer-1111/offer-1111.php';
require_once get_stylesheet_directory() . '/inc/offer-1111/offer-1111-import.php';

/**
 * Enqueue parent and child theme styles/scripts.
 */
function storefront_child_enqueue_styles() {
	$parent_style = 'storefront-style';

	// Site fonts: Inter + Space Grotesk (inc/fonts.php).
	wp_enqueue_style( 'skiff-fonts', skiff_site_font_url(), array(), null );

	// Icon font for .sk-ms spans, subsetted to the theme's icons (inc/fonts.php). display=block
	// avoids flashing the ligature names while it loads.
	wp_enqueue_style( 'storefront-child-icons', skiff_icon_font_url(), array(), null );

	wp_enqueue_style(
		$parent_style,
		get_template_directory_uri() . '/style.css',
		array(),
		wp_get_theme( 'storefront' )->get( 'Version' )
	);

	wp_enqueue_style(
		'storefront-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( $parent_style ),
		filemtime( get_stylesheet_directory() . '/style.css' )
	);

	$js_dir = get_stylesheet_directory() . '/assets/js/';
	$js_uri = get_stylesheet_directory_uri() . '/assets/js/';

	wp_enqueue_script(
		'skiff-header',
		$js_uri . 'header.js',
		array(),
		filemtime( $js_dir . 'header.js' ),
		array( 'in_footer' => true )
	);

	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_script(
			'skiff-cart-drawer',
			$js_uri . 'cart-drawer.js',
			array( 'skiff-header', 'jquery', 'wc-cart-fragments' ),
			filemtime( $js_dir . 'cart-drawer.js' ),
			array( 'in_footer' => true )
		);
		wp_localize_script( 'skiff-cart-drawer', 'skiffCart', skiff_get_cart_script_data() );
	}

	// Header search on every page: live product dropdown.
	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_script(
			'skiff-live-search',
			$js_uri . 'live-search.js',
			array( 'skiff-header' ),
			filemtime( $js_dir . 'live-search.js' ),
			array( 'in_footer' => true )
		);
		wp_localize_script( 'skiff-live-search', 'skiffSearch', skiff_live_search_script_data() );
	}

	// Homepage template only: slider/countdown plus the product card behaviour.
	if ( skiff_is_home_template() ) {
		wp_enqueue_script(
			'skiff-home',
			$js_uri . 'home.js',
			array(),
			filemtime( $js_dir . 'home.js' ),
			array( 'in_footer' => true )
		);
		if ( class_exists( 'WooCommerce' ) ) {
			skiff_enqueue_product_card_assets();
		}
	}

	// Single product: gallery, swatches, quantity, AJAX add to cart, tabs, reviews, sticky bar.
	if ( class_exists( 'WooCommerce' ) && is_product() ) {
		$pdp_product = wc_get_product( get_queried_object_id() );
		$pdp_deps    = array( 'skiff-header', 'skiff-cart-drawer', 'jquery' );
		if ( $pdp_product && $pdp_product->is_type( 'variable' ) ) {
			$pdp_deps[] = 'wc-add-to-cart-variation';
		}
		skiff_enqueue_product_card_assets();
		wp_enqueue_script(
			'skiff-single-product',
			$js_uri . 'single-product.js',
			$pdp_deps,
			filemtime( $js_dir . 'single-product.js' ),
			array( 'in_footer' => true )
		);
		if ( $pdp_product ) {
			wp_localize_script( 'skiff-single-product', 'skiffPdp', skiff_pdp_script_data( $pdp_product ) );
		}
	}

	// Cart page: AJAX quantity/remove/coupon, save for later, live refresh.
	if ( class_exists( 'WooCommerce' ) && is_cart() ) {
		skiff_enqueue_product_card_assets();
		wp_enqueue_script(
			'skiff-cart-page',
			$js_uri . 'cart.js',
			array( 'skiff-header', 'skiff-cart-drawer', 'jquery', 'wc-cart-fragments' ),
			filemtime( $js_dir . 'cart.js' ),
			array( 'in_footer' => true )
		);
		wp_localize_script( 'skiff-cart-page', 'skiffCartPage', skiff_cart_page_script_data() );
	}

	// Checkout form: district → areas, delivery/payment cards, inline validation.
	if ( class_exists( 'WooCommerce' ) && skiff_is_checkout_form() ) {
		wp_enqueue_script(
			'skiff-checkout',
			$js_uri . 'checkout.js',
			array( 'skiff-header', 'jquery', 'wc-checkout' ),
			filemtime( $js_dir . 'checkout.js' ),
			array( 'in_footer' => true )
		);
		wp_localize_script( 'skiff-checkout', 'skiffCheckout', skiff_checkout_script_data() );
	}

	// Legal pages: close the sticky mobile "On this page" card after a pick.
	if ( skiff_is_legal_template() ) {
		wp_enqueue_script(
			'skiff-legal',
			$js_uri . 'legal.js',
			array(),
			filemtime( $js_dir . 'legal.js' ),
			array( 'in_footer' => true )
		);
	}

	// Contact page: "Message received" panel after Contact Form 7 sends.
	if ( skiff_is_contact_template() ) {
		wp_enqueue_script(
			'skiff-contact',
			$js_uri . 'contact.js',
			array(),
			filemtime( $js_dir . 'contact.js' ),
			array( 'in_footer' => true )
		);
	}

	// Password fields (register, reset, My profile, checkout account): strength meter + checklist.
	if ( class_exists( 'WooCommerce' ) && skiff_password_meter_needed() ) {
		wp_enqueue_script(
			'skiff-password-strength',
			$js_uri . 'password-strength.js',
			array(),
			filemtime( $js_dir . 'password-strength.js' ),
			array( 'in_footer' => true )
		);
		wp_localize_script( 'skiff-password-strength', 'skiffPassword', skiff_password_script_data() );
	}

	// Product listings: filters, sort menus, mobile sheet, load more.
	if ( class_exists( 'WooCommerce' ) && skiff_is_shop_archive() ) {
		skiff_enqueue_product_card_assets();
		wp_enqueue_script(
			'skiff-shop',
			$js_uri . 'shop.js',
			array( 'skiff-header' ),
			filemtime( $js_dir . 'shop.js' ),
			array( 'in_footer' => true )
		);
		wp_localize_script(
			'skiff-shop',
			'skiffShop',
			array(
				'i18n' => array(
					/* translators: 1: first item number, 2: last item number, 3: total. */
					'showingRange' => __( 'Showing %1$s–%2$s of %3$s', 'skiff' ),
					/* translators: 1: number shown, 2: total. */
					'showing'      => __( 'Showing %1$s of %2$s', 'skiff' ),
					/* translators: 1: number seen, 2: total. */
					'seen'         => __( 'You’ve seen %1$s of %2$s finds', 'skiff' ),
					'loadError'    => __( 'Could not load more products. Please try again.', 'skiff' ),
				),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'storefront_child_enqueue_styles', 20 );

/**
 * Add custom functionality below this line.
 */
