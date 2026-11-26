<?php
/**
 * Fonts: Inter + Space Grotesk (site fonts), the subsetted Material Symbols icon font, resource
 * hints for Google Fonts and dropping Storefront's unused Source Sans Pro.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every Material Symbols ligature the theme prints, from any source: skiff_icon() calls,
 * 'icon' values in PHP data (header, home, contact, account menu, category map, product card),
 * icons set from JS (toasts, live search, add-to-cart state, password checklist) and CSS
 * `content:` icons (notices, stars, password eye, lock).
 *
 * Why: the full variable font is ~3 MB and was starving the hero image on mobile. Google Fonts
 * only serves the glyphs listed in `icon_names`, so the font drops to ~26 KB. A name missing
 * from this list renders as plain text (e.g. "shopping_bag"), so ADD NEW ICONS HERE — one line,
 * any order (the URL builder sorts them, which Google requires).
 */
const SKIFF_ICON_NAMES = array(
	'battery_charging_full',
	'build',
	'compare_arrows',
	'desktop_windows',
	'headphones',
	'keyboard',
	'laptop',
	'local_offer',
	'memory',
	'monitor',
	'mouse',
	'print',
	'router',
	'shield',
	'speaker',
	'sports_esports',
	'storefront',
	'support_agent',
	'usb',
	'videocam',
	'bolt',
	'power',
	'hard_drive',
	'inventory_2',
	'headset_mic',
	'category',
	'percent',
	'flash_on',
	'schedule',
	'phone_in_talk',
	'shopping_cart',
	'dock',
	'settings_input_hdmi',
	'add',
	'add_shopping_cart',
	'arrow_back',
	'arrow_forward',
	'arrow_outward',
	'assignment_return',
	'auto_awesome',
	'autorenew',
	'block',
	'cable',
	'call',
	'chat',
	'check',
	'check_circle',
	'chevron_left',
	'chevron_right',
	'child_care',
	'close',
	'coffee',
	'credit_card',
	'delete',
	'download',
	'edit_note',
	'error',
	'expand_more',
	'face_4',
	'favorite',
	'filter_alt_off',
	'grid_view',
	'help',
	'home',
	'info',
	'local_shipping',
	'location_city',
	'location_on',
	'lock',
	'logout',
	'luggage',
	'mail',
	'manage_accounts',
	'mark_email_unread',
	'menu',
	'package_2',
	'palette',
	'payments',
	'person',
	'radio_button_unchecked',
	'redeem',
	'remove',
	'school',
	'search',
	'search_off',
	'sell',
	'shopping_bag',
	'star',
	'swap_vert',
	'tune',
	'verified',
	'visibility',
	'visibility_off',
);

/**
 * Icon names for the font request: the list above plus anything added through the
 * `skiff_icon_names` filter, de-duplicated and alphabetically sorted.
 *
 * @return string[]
 */
function skiff_icon_names() {
	$names = (array) apply_filters( 'skiff_icon_names', SKIFF_ICON_NAMES );
	$names = array_unique( array_filter( array_map( 'sanitize_key', $names ) ) );
	sort( $names, SORT_STRING );
	return $names;
}

/**
 * Google Fonts URL for the subsetted Material Symbols Rounded.
 *
 * Axes: opsz pinned to 24 (pinning halves the file; no CSS sets opsz explicitly), wght 300..500
 * (CSS uses 300/400; a ::before icon can inherit a 500 parent weight, and the range costs
 * nothing extra), FILL 0..1 (.sk-ms--fill, stars), GRAD 0. display=block so ligature names
 * never flash as text while the font loads.
 *
 * @return string
 */
function skiff_icon_font_url() {
	return 'https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,300..500,0..1,0'
		. '&icon_names=' . implode( ',', skiff_icon_names() )
		. '&display=block';
}

/**
 * Preconnect to Google Fonts (CSS host, and the font file host with crossorigin) so the icon
 * font's connections are open before the stylesheet is parsed.
 *
 * @param array  $urls          URLs for the relation type.
 * @param string $relation_type dns-prefetch, preconnect, prefetch or prerender.
 * @return array
 */
function skiff_font_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && ! is_admin() ) {
		$urls[] = array( 'href' => 'https://fonts.googleapis.com' );
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'skiff_font_resource_hints', 10, 2 );

/**
 * Drop Storefront's Google Fonts stylesheet (Source Sans Pro): the child theme sets its own
 * fonts on body and form controls, so it was a render-blocking request for an unused font.
 * Dequeued (not emptied via storefront_google_font_families, which would still request
 * "?family=") after Storefront enqueues it at priority 10.
 */
function skiff_dequeue_storefront_fonts() {
	wp_dequeue_style( 'storefront-fonts' );
}
add_action( 'wp_enqueue_scripts', 'skiff_dequeue_storefront_fonts', 20 );

/**
 * Google Fonts URL for the site fonts: Inter (body/UI, 400–700) and Space Grotesk (headings,
 * 500–700). Enqueued in functions.php.
 *
 * @return string
 */
function skiff_site_font_url() {
	return 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap';
}
