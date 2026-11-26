<?php
/**
 * Legal pages (Privacy Policy, Terms, Returns…) using template-pages/template-legal.php.
 *
 * - Page chrome: full width, no Storefront title / breadcrumb / sidebar.
 * - skiff_legal_prepare_content(): gives every <h2> an anchor id and returns the
 *   "On this page" contents list built from them.
 *
 * The page text itself is edited in the block editor; the template only adds the frame.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request is a page using the legal template.
 *
 * @return bool
 */
function skiff_is_legal_template() {
	return is_page_template( 'template-pages/template-legal.php' );
}

/**
 * Body class for the full-width legal layout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_legal_body_class( $classes ) {
	if ( skiff_is_legal_template() ) {
		$classes[] = 'sk-legal-page';
		$classes   = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_legal_body_class' );

/**
 * Storefront prints a breadcrumb before the content; the template prints its own.
 */
function skiff_legal_remove_breadcrumb() {
	if ( skiff_is_legal_template() ) {
		remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	}
}
add_action( 'wp', 'skiff_legal_remove_breadcrumb' );

/**
 * Adds an id to each <h2> in the rendered content and collects them for the contents list.
 *
 * @param string $html Rendered post content (after the_content filters).
 * @return array{html:string,toc:array<int,array{id:string,label:string}>}
 */
function skiff_legal_prepare_content( $html ) {
	$toc  = array();
	$used = array();

	$html = preg_replace_callback(
		'#<h2(\s[^>]*)?>(.*?)</h2>#is',
		function ( $m ) use ( &$toc, &$used ) {
			$attrs = isset( $m[1] ) ? $m[1] : '';
			$label = trim( wp_strip_all_tags( $m[2] ) );

			if ( preg_match( '#\sid=["\']([^"\']+)["\']#i', $attrs, $id_match ) ) {
				$id = $id_match[1];
			} else {
				// "3. How We Use Your Information" → "how-we-use-your-information".
				$base = sanitize_title( preg_replace( '/^\d+[.)]\s*/', '', $label ) );
				$base = '' !== $base ? $base : 'section';
				$id   = $base;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n++;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$used[ $id ] = true;
			$toc[]       = array(
				'id'    => $id,
				'label' => $label,
			);

			return '<h2' . $attrs . '>' . $m[2] . '</h2>';
		},
		$html
	);

	return array(
		'html' => (string) $html,
		'toc'  => $toc,
	);
}
