<?php
/**
 * Branded WooCommerce emails: logo helpers, brand tokens for inline email CSS, data for the
 * order-received email and the styles WooCommerce inlines into every HTML email.
 * Templates: woocommerce/emails/email-header.php, email-footer.php, customer-processing-order.php.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Brand tokens for emails. Email clients don't support CSS variables, so the values from
 * style.css :root are mirrored here (source of truth: branding/brandbook.md).
 *
 * @return array<string,string>
 */
function skiff_email_tokens() {
	return (array) apply_filters(
		'skiff_email_tokens',
		array(
			'charcoal'     => '#26232a',
			'gold'         => '#c9a24b',
			'mauve_rose'   => '#a9707e',
			'blush'        => '#f7e7e9',
			'cream'        => '#fbf6f1',
			'white'        => '#ffffff',
			'muted'        => '#6b6470',
			'ink_3'        => '#8a8590',
			'border'       => '#ece3dc',
			'cream_muted'  => '#e6ddd5',
			'font_display' => "'DejaVu Sans', Verdana, Arial, sans-serif",
			'font_body'    => "'DejaVu Sans', Verdana, Arial, sans-serif",
			'font_ui'      => "'DejaVu Sans', Verdana, Arial, sans-serif",
		)
	);
}

/**
 * Absolute logo URL for emails ('light' for cream/white backgrounds, 'dark' for charcoal).
 * Uses the Customizer logo for the light variant when one is set, like skiff_get_logo().
 *
 * @param string $variant 'light' or 'dark'.
 * @return string
 */
function skiff_email_logo_url( $variant = 'light' ) {
	if ( 'light' === $variant && has_custom_logo() ) {
		$url = wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
		if ( $url ) {
			return $url;
		}
	}
	$file = 'dark' === $variant ? 'logo-dark.png' : 'logo.png';
	return get_stylesheet_directory_uri() . '/assets/images/' . $file;
}

/**
 * Emails that render their own hero instead of the plain heading in email-header.php.
 *
 * @param WC_Email|null $email Email.
 * @return bool
 */
function skiff_email_has_hero( $email ) {
	$ids = (array) apply_filters( 'skiff_email_hero_ids', array( 'customer_processing_order' ) );
	return is_object( $email ) && isset( $email->id ) && in_array( $email->id, $ids, true );
}

/**
 * Order lines for the email ("Your Order"), with absolute thumbnail URLs.
 *
 * @param WC_Order $order Order.
 * @return array<int,array{name:string,meta:string,qty:int,total:string,img:string}>
 */
function skiff_email_order_items( $order ) {
	$lines = array();
	foreach ( skiff_order_summary_items( $order ) as $line ) {
		$item    = $order->get_item( (int) $line['key'] );
		$product = $item instanceof WC_Order_Item_Product ? $item->get_product() : null;
		$img_id  = $product ? (int) $product->get_image_id() : 0;
		if ( ! $img_id && $product && $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			$img_id = $parent ? (int) $parent->get_image_id() : 0;
		}
		$img = $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_gallery_thumbnail' ) : '';

		$lines[] = array(
			'name'  => $line['name'],
			'meta'  => $line['meta'],
			'qty'   => $line['qty'],
			'total' => $line['total'],
			'img'   => $img ? $img : wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ),
		);
	}
	return $lines;
}

/**
 * The order-received email shows delivery, ETA, gift wrap and the payment note in its own
 * layout, so drop the generic versions (order meta block / note above the table) there.
 *
 * @param array<string,array> $fields        Fields.
 * @param bool                $sent_to_admin Admin email.
 * @param WC_Order            $order         Order.
 * @return array<string,array>
 */
function skiff_email_hero_meta_fields( $fields, $sent_to_admin, $order ) {
	if ( ! $sent_to_admin && ! empty( $GLOBALS['skiff_email_hero_rendering'] ) ) {
		unset( $fields['skiff_delivery'], $fields['skiff_eta'] );
	}
	return $fields;
}
add_filter( 'woocommerce_email_order_meta_fields', 'skiff_email_hero_meta_fields', 20, 3 );

/**
 * Brand styles. WooCommerce inlines these into every HTML email (after its own styles), so they
 * apply to the default order tables in the other emails too.
 *
 * @param string $css Existing CSS.
 * @return string
 */
function skiff_email_styles( $css ) {
	$t = skiff_email_tokens();

	$css .= "
	body, .sk-e-body { background-color:{$t['cream']}; margin:0; padding:0; -webkit-text-size-adjust:none; }
	.sk-e-outer { background-color:{$t['cream']}; }
	.sk-e-container { width:600px; max-width:600px; }

	.sk-e-brand { padding:12px 0 24px; text-align:center; }
	.sk-e-brand img { width:180px; height:auto; border:0; display:inline-block; }

	.sk-e-card { background-color:{$t['white']}; border:1px solid {$t['border']}; border-radius:16px; }
	.sk-e-content { padding:36px 36px 32px; color:{$t['charcoal']}; font-family:{$t['font_ui']}; font-size:15px; line-height:1.6; text-align:left; }
	.sk-e-content p { margin:0 0 14px; }
	.sk-e-content a { color:{$t['mauve_rose']}; }
	.sk-e-content h2 { color:{$t['charcoal']}; font-family:{$t['font_ui']}; font-size:13px; font-weight:600; letter-spacing:2px; text-transform:uppercase; }
	.sk-e-heading { color:{$t['charcoal']}; font-family:{$t['font_display']}; font-size:34px; font-weight:400; line-height:1.15; margin:0 0 20px; text-align:center; }

	/* Hero */
	.sk-e-hero { text-align:center; padding:0 0 4px; }
	.sk-e-tagline { color:{$t['gold']}; font-family:{$t['font_ui']}; font-size:11px; font-weight:500; letter-spacing:4px; text-transform:uppercase; margin:0 0 12px !important; }
	.sk-e-title { color:{$t['charcoal']}; font-family:{$t['font_display']}; font-size:42px; font-weight:400; line-height:1.1; margin:0 0 14px; }
	.sk-e-lead { color:{$t['muted']}; font-family:{$t['font_body']}; font-size:19px; line-height:1.5; margin:0 auto 20px !important; max-width:440px; }
	.sk-e-no { display:inline-block; background-color:{$t['blush']}; color:{$t['charcoal']}; font-family:{$t['font_ui']}; font-size:13px; letter-spacing:0.5px; padding:7px 18px; border-radius:999px; }
	.sk-e-rule { width:56px; height:1px; line-height:1px; font-size:1px; background-color:{$t['gold']}; margin:24px auto 0; }

	/* ETA strip + payment note */
	.sk-e-eta { margin:28px 0 0; }
	.sk-e-eta-cell { background-color:{$t['cream']}; border:1px solid {$t['border']}; border-radius:12px; padding:16px 20px; font-family:{$t['font_ui']}; }
	.sk-e-label { display:block; color:{$t['ink_3']}; font-size:11px; font-weight:500; letter-spacing:1.5px; text-transform:uppercase; }
	.sk-e-eta-date { display:block; color:{$t['charcoal']}; font-size:17px; font-weight:600; padding-top:2px; }
	.sk-e-eta-zone { display:block; color:{$t['muted']}; font-size:13px; padding-top:2px; }
	.sk-e-pay { color:{$t['muted']}; font-family:{$t['font_body']}; font-size:18px; font-style:italic; line-height:1.45; text-align:center; margin:20px 0 0 !important; }

	/* Section titles */
	.sk-e-sec { margin:32px 0 0; }
	.sk-e-sec-title { color:{$t['charcoal']}; font-family:{$t['font_ui']}; font-size:12px; font-weight:600; letter-spacing:2px; text-transform:uppercase; padding:0 0 10px; border-bottom:1px solid {$t['gold']}; }

	/* Items + totals */
	.sk-e-item td { padding:14px 0; border-bottom:1px solid {$t['border']}; vertical-align:middle; font-family:{$t['font_ui']}; }
	.sk-e-thumb { width:64px; }
	.sk-e-thumb img { width:52px; height:52px; border-radius:10px; border:0; display:block; }
	.sk-e-name { color:{$t['charcoal']}; font-size:15px; font-weight:500; line-height:1.35; }
	.sk-e-meta { display:block; color:{$t['ink_3']}; font-size:13px; font-weight:400; }
	.sk-e-qty { display:block; color:{$t['ink_3']}; font-size:13px; font-weight:400; }
	.sk-e-price { color:{$t['charcoal']}; font-size:15px; font-weight:500; text-align:right; white-space:nowrap; }
	.sk-e-row td { padding:6px 0; font-family:{$t['font_ui']}; font-size:14px; color:{$t['muted']}; }
	.sk-e-row .sk-e-val { color:{$t['charcoal']}; text-align:right; }
	.sk-e-row-detail { color:{$t['ink_3']}; font-size:12px; }
	.sk-e-rows { padding-top:10px; }
	.sk-e-total td { padding:14px 0 0; border-top:1px solid {$t['border']}; font-family:{$t['font_ui']}; color:{$t['charcoal']}; font-size:16px; font-weight:600; }
	.sk-e-total .sk-e-val { font-size:22px; text-align:right; }

	/* Details */
	.sk-e-kv td { padding:9px 0; border-bottom:1px solid {$t['border']}; font-family:{$t['font_ui']}; font-size:14px; vertical-align:top; }
	.sk-e-k { color:{$t['ink_3']}; width:38%; }
	.sk-e-v { color:{$t['charcoal']}; }

	/* Buttons */
	.sk-e-actions { padding:32px 0 4px; text-align:center; }
	.sk-e-btn { display:inline-block; font-family:{$t['font_ui']}; font-size:14px; font-weight:500; letter-spacing:0.5px; text-decoration:none; padding:13px 28px; border-radius:999px; margin:0 4px 8px; }
	.sk-e-btn-dark { background-color:{$t['charcoal']}; color:{$t['cream']} !important; border:1px solid {$t['charcoal']}; }
	.sk-e-help { color:{$t['muted']}; font-family:{$t['font_body']}; font-size:17px; text-align:center; padding-top:16px; }
	.sk-e-help p { margin:0 0 6px; }

	/* WooCommerce's default blocks (other emails) */
	.sk-e-content .email-order-detail-heading { color:{$t['charcoal']}; font-family:{$t['font_ui']}; font-size:13px; font-weight:600; letter-spacing:2px; text-transform:uppercase; }
	.sk-e-content .email-order-details th, .sk-e-content .email-order-details td, .sk-e-content .td { color:{$t['charcoal']}; font-family:{$t['font_ui']}; }
	.sk-e-content .order-totals-total td { color:{$t['charcoal']}; }
	.sk-e-content .email-order-details img { border-radius:10px; }
	.sk-e-content address, .sk-e-content .address { background-color:{$t['cream']}; border:1px solid {$t['border']}; border-radius:12px; padding:14px 16px; font-style:normal; color:{$t['charcoal']}; }

	/* Footer */
	.sk-e-foot { padding:20px 0 0; }
	.sk-e-foot-cell { background-color:{$t['charcoal']}; border-top:2px solid {$t['gold']}; border-radius:16px; padding:28px 24px 24px; text-align:center; font-family:{$t['font_ui']}; color:{$t['cream_muted']}; font-size:12px; line-height:1.7; }
	.sk-e-foot-cell img { width:150px; height:auto; border:0; display:inline-block; margin-bottom:12px; }
	.sk-e-foot-cell p { margin:0; color:{$t['cream_muted']}; }
	.sk-e-foot-cell a { color:{$t['cream']}; }
	.sk-e-copy { padding:16px 0 8px; text-align:center; color:{$t['ink_3']}; font-family:{$t['font_ui']}; font-size:11px; letter-spacing:0.5px; }

	@media screen and (max-width:620px) {
		.sk-e-container { width:100% !important; }
		.sk-e-content { padding:24px 20px !important; }
		.sk-e-title { font-size:34px !important; }
		.sk-e-k { width:42% !important; }
	}
	";

	return $css;
}
add_filter( 'woocommerce_email_styles', 'skiff_email_styles', 20 );
