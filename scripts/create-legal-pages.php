<?php
/**
 * Creates (or updates) the legal / policy pages for Skiff Computers, all published with the
 * "Skiff Legal Page" template (template-pages/template-legal.php):
 *
 *   privacy   /privacy-policy/         → Settings → Privacy → Privacy Policy page
 *   terms     /terms-and-conditions/   → WooCommerce → Settings → Advanced → Terms page
 *   returns   /returns-refunds/        → Customizer → Skiff Delivery → Returns policy page
 *   shipping  /shipping-policy/
 *
 * The footer links and the checkout terms line read those settings / slugs. Existing pages
 * (by setting, then slug) are updated in place; the old text stays in the page revisions.
 * Contact details come from Customizer → Skiff Contact; delivery fees, times, the free-delivery
 * rule and payment methods from Customizer → Skiff Delivery and WooCommerce → Payments.
 *
 * Run (with the Skiff theme active):
 *   wp eval-file scripts/create-legal-pages.php                     all four pages
 *   wp eval-file scripts/create-legal-pages.php returns shipping    only the pages named
 *   php scripts/create-legal-pages.php [returns shipping]           local, loads WordPress itself
 *
 * It overwrites the pages it creates: after editing a page's text in the block editor,
 * don't re-run it for that page.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}
	$_SERVER['HTTP_HOST']      = $_SERVER['HTTP_HOST'] ?? 'skiffcomputers.test';
	$_SERVER['REQUEST_SCHEME'] = $_SERVER['REQUEST_SCHEME'] ?? 'http';
	require dirname( __DIR__ ) . '/wp-load.php';
}

/* ---------------------------------------------------------------------------
 * Block markup helpers
 * ------------------------------------------------------------------------- */

/**
 * @param string $text Heading text (plain).
 * @param int    $level 2 or 3.
 */
function skiff_lp_h( $text, $level = 2 ) {
	$attrs = 2 === $level ? '' : ' {"level":' . (int) $level . '}';
	return "<!-- wp:heading{$attrs} -->\n<h{$level} class=\"wp-block-heading\">" . esc_html( $text ) . "</h{$level}>\n<!-- /wp:heading -->\n\n";
}

/**
 * @param string $html Paragraph HTML (already safe).
 */
function skiff_lp_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>{$html}</p>\n<!-- /wp:paragraph -->\n\n";
}

/**
 * @param string[] $items List items as HTML (already safe).
 */
function skiff_lp_ul( array $items ) {
	$li = '';
	foreach ( $items as $item ) {
		$li .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $li . "</ul>\n<!-- /wp:list -->\n\n";
}

/* ---------------------------------------------------------------------------
 * Shared details
 * ------------------------------------------------------------------------- */

$skiff_contact = function ( $key, $fallback = '' ) {
	return function_exists( 'skiff_get_contact_setting' ) ? skiff_get_contact_setting( $key ) : $fallback;
};

$skiff_lp_site    = esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) );
$skiff_lp_phone   = $skiff_contact( 'phone', '01671-687243' );
$skiff_lp_email   = $skiff_contact( 'email' );
$skiff_lp_address = $skiff_contact( 'address', 'Shop No 37, 562/A, Central Shopping Complex (2nd Floor), GEC, Chattogram' );

$skiff_lp_contact_items = array( '<strong>Skiff Computers</strong> (SKIFF Technologies)' );
if ( $skiff_lp_address ) {
	$skiff_lp_contact_items[] = 'Address: ' . esc_html( $skiff_lp_address ) . ', Bangladesh';
}
if ( $skiff_lp_phone ) {
	$skiff_lp_contact_items[] = 'Phone: <a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $skiff_lp_phone ) ) . '">' . esc_html( $skiff_lp_phone ) . '</a>';
}
if ( is_email( $skiff_lp_email ) ) {
	$skiff_lp_contact_items[] = 'Email: <a href="mailto:' . esc_attr( $skiff_lp_email ) . '">' . esc_html( $skiff_lp_email ) . '</a>';
}
$skiff_lp_contact_page = function_exists( 'skiff_find_page_url' ) ? skiff_find_page_url( array( 'contact', 'contact-us' ) ) : '#';
if ( '#' !== $skiff_lp_contact_page ) {
	$skiff_lp_contact_items[] = 'Contact form: <a href="' . esc_url( $skiff_lp_contact_page ) . '">' . esc_html( wp_parse_url( $skiff_lp_contact_page, PHP_URL_PATH ) ) . '</a>';
}

$skiff_lp_privacy_url  = home_url( '/privacy-policy/' );
$skiff_lp_terms_url    = home_url( '/terms-and-conditions/' );
$skiff_lp_returns_url  = home_url( '/returns-refunds/' );
$skiff_lp_shipping_url = home_url( '/shipping-policy/' );

// Delivery fees / times from Customizer → Skiff Delivery (defaults when the theme isn't loaded).
$skiff_lp_delivery = function_exists( 'skiff_delivery_settings' ) ? skiff_delivery_settings() : array(
	'inside_fee'   => '60',
	'inside_time'  => '1–2 days',
	'outside_fee'  => '120',
	'outside_time' => '3–5 days',
);
$skiff_lp_taka     = function ( $amount ) {
	return '৳' . number_format( (float) $amount );
};
$skiff_lp_free_at  = function_exists( 'skiff_free_delivery_threshold' ) ? skiff_free_delivery_threshold() : 3;

// Payment methods enabled in WooCommerce (e.g. "Cash on Delivery, bKash or Nagad").
$skiff_lp_methods = function_exists( 'skiff_payment_method_names' ) ? array_values( skiff_payment_method_names() ) : array();
$skiff_lp_methods = $skiff_lp_methods ? ( function_exists( 'skiff_list_with_or' ) ? skiff_list_with_or( $skiff_lp_methods ) : implode( ', ', $skiff_lp_methods ) ) : '';

/* ---------------------------------------------------------------------------
 * Privacy Policy
 * ------------------------------------------------------------------------- */

$skiff_lp_privacy =
	skiff_lp_p( 'This Privacy Policy explains what information Skiff Computers (“Skiff”, “we”, “us”) collects when you visit <strong>' . $skiff_lp_site . '</strong>, shop with us online or in our store, or contact us — and how we use and protect it. By using our website you agree to this policy.' )

	. skiff_lp_h( '1. Who We Are' )
	. skiff_lp_p( 'Skiff Computers is a computer and electronics retailer based in Chattogram, Bangladesh, operated by SKIFF Technologies. We are responsible for the personal information described in this policy.' )

	. skiff_lp_h( '2. Key Terms' )
	. skiff_lp_ul(
		array(
			'<strong>Personal Data</strong> — information that identifies you, such as your name, phone number or address.',
			'<strong>Usage Data</strong> — information collected automatically when you use the website, such as the pages you visit and how long you stay.',
			'<strong>Cookies</strong> — small files stored on your device that help the website work and remember your choices.',
			'<strong>You / User</strong> — the person using our website or buying from us.',
		)
	)

	. skiff_lp_h( '3. Information We Collect' )
	. skiff_lp_h( 'Information you give us', 3 )
	. skiff_lp_ul(
		array(
			'<strong>Account and orders:</strong> name, mobile number, email address, delivery address (district, area, street) and order notes.',
			'<strong>Payments:</strong> the payment method you choose and the transaction reference. Card and mobile-wallet payments are handled by the payment provider — we do not see or store your full card number or PIN.',
			'<strong>Messages:</strong> what you send us through the contact form, phone, WhatsApp, email or social media, including warranty and service requests.',
			'<strong>Newsletter:</strong> your email address if you subscribe to offers and updates.',
		)
	)
	. skiff_lp_h( 'Information collected automatically', 3 )
	. skiff_lp_ul(
		array(
			'IP address, browser type and version, device type and operating system.',
			'Pages and products you view, searches, time spent on pages and the site that referred you.',
			'Cart contents and recently viewed products, so your cart is kept between visits.',
		)
	)

	. skiff_lp_h( '4. Cookies' )
	. skiff_lp_p( 'We use cookies and similar technologies to:' )
	. skiff_lp_ul(
		array(
			'<strong>Run the shop (essential):</strong> keep you signed in, remember your cart and complete checkout. The website does not work properly without these.',
			'<strong>Keep the site secure:</strong> detect spam, bots and suspicious log-in attempts.',
			'<strong>Understand how the site is used (analytics):</strong> tools such as Google Analytics show us which pages and products are popular so we can improve the shop. This information is aggregated and does not tell us who you are.',
		)
	)
	. skiff_lp_p( 'You can block or delete cookies in your browser settings. If you block essential cookies, you may not be able to sign in, add products to your cart or check out.' )

	. skiff_lp_h( '5. How We Use Your Information' )
	. skiff_lp_ul(
		array(
			'To process, confirm, deliver and track your orders, including calling or messaging you to confirm an order or delivery.',
			'To provide warranty support, servicing, returns and refunds.',
			'To manage your account and answer your questions.',
			'To send order updates by SMS, email or WhatsApp.',
			'To send offers and newsletters — only if you have subscribed. You can unsubscribe at any time.',
			'To keep stock, prices and orders in step between our website and our store.',
			'To prevent fraud, protect our customers and keep the website secure.',
			'To improve our website, products and service.',
			'To meet our legal, tax and accounting obligations.',
		)
	)

	. skiff_lp_h( '6. Sharing Your Information' )
	. skiff_lp_p( 'We do <strong>not</strong> sell or rent your personal information. We share it only when needed to serve you:' )
	. skiff_lp_ul(
		array(
			'<strong>Delivery partners</strong> — your name, phone number and address, so they can deliver your order.',
			'<strong>Payment providers</strong> — to process online and mobile-wallet payments.',
			'<strong>Brands and authorised service centres</strong> — product and purchase details when a warranty claim needs them.',
			'<strong>Service providers</strong> — website hosting, email delivery, analytics and security services that help us run the shop. They may use your data only to do that work for us.',
			'<strong>Authorities</strong> — when required by law or to protect our rights, customers or the public.',
		)
	)

	. skiff_lp_h( '7. How Long We Keep Your Information' )
	. skiff_lp_p( 'We keep order and invoice records for as long as needed for warranty support and for our legal, tax and accounting obligations. Account information is kept while your account is open. Messages and newsletter subscriptions are kept until they are no longer needed or you ask us to remove them.' )

	. skiff_lp_h( '8. How We Protect Your Information' )
	. skiff_lp_p( 'Our website uses an encrypted (HTTPS) connection, and access to customer data is limited to staff who need it. No method of storage or transmission over the internet is completely secure, but we take reasonable steps to protect your information. Please keep your account password private.' )

	. skiff_lp_h( '9. Your Rights' )
	. skiff_lp_p( 'You can ask us to:' )
	. skiff_lp_ul(
		array(
			'Show you the personal information we hold about you.',
			'Correct information that is wrong or out of date — you can also update most details yourself under <em>My Account</em>.',
			'Delete your account and personal information, unless we need to keep it for an open order, warranty or legal reason.',
			'Stop sending you marketing messages.',
		)
	)
	. skiff_lp_p( 'To make a request, contact us using the details below. We may need to confirm your identity first.' )

	. skiff_lp_h( '10. Links to Other Websites' )
	. skiff_lp_p( 'Our website may link to other sites, such as brand websites, payment pages or social media. We are not responsible for their content or privacy practices, so please read their privacy policies.' )

	. skiff_lp_h( '11. Children' )
	. skiff_lp_p( 'Our website is not meant for children under 13, and we do not knowingly collect their personal information. If you believe a child has given us personal information, please contact us and we will delete it.' )

	. skiff_lp_h( '12. Changes to This Policy' )
	. skiff_lp_p( 'We may update this policy from time to time. Changes are posted on this page with a new “Last updated” date. Please check it occasionally.' )

	. skiff_lp_h( '13. Contact Us' )
	. skiff_lp_p( 'For questions about this policy or your personal information, contact us:' )
	. skiff_lp_ul( $skiff_lp_contact_items );

/* ---------------------------------------------------------------------------
 * Terms & Conditions
 * ------------------------------------------------------------------------- */

$skiff_lp_terms =
	skiff_lp_p( 'Welcome to Skiff Computers. These Terms &amp; Conditions apply to your use of <strong>' . $skiff_lp_site . '</strong> and to every order you place with us online. Please read them before ordering.' )

	. skiff_lp_h( '1. Agreement to Terms' )
	. skiff_lp_p( 'By using this website or placing an order, you agree to these Terms &amp; Conditions and to our <a href="' . esc_url( $skiff_lp_privacy_url ) . '">Privacy Policy</a>. If you do not agree, please do not use the website. The website is operated by Skiff Computers (SKIFF Technologies), Chattogram, Bangladesh.' )

	. skiff_lp_h( '2. Intellectual Property' )
	. skiff_lp_p( 'The content on this website — text, graphics, logos, photos, design and code — belongs to Skiff Computers or is used with permission. Brand names, logos and product images belong to their respective owners. You may not copy, reproduce or use our content for commercial purposes without our written permission.' )

	. skiff_lp_h( '3. Using the Website' )
	. skiff_lp_p( 'When you use this website, you confirm that:' )
	. skiff_lp_ul(
		array(
			'The information you give us is true, accurate and up to date.',
			'You are at least 18 years old, or are using the website with the permission of a parent or guardian.',
			'You will not use bots, scrapers or other automated means to access the website.',
			'You will not use the website for any unlawful or fraudulent purpose, or try to disrupt or gain unauthorised access to it.',
		)
	)

	. skiff_lp_h( '4. Your Account' )
	. skiff_lp_p( 'You are responsible for keeping your password private and for all activity on your account. Tell us straight away if you think someone else is using it. We may suspend or close accounts that break these terms.' )

	. skiff_lp_h( '5. Products and Pricing' )
	. skiff_lp_ul(
		array(
			'We try to show products, specifications and prices accurately, but manufacturers may change specifications, and colours on screen may differ from the actual product. Photos are for illustration.',
			'All prices are in Bangladeshi Taka (৳). Prices and availability can change at any time without notice.',
			'Stock is shared with our physical store, so an item may sell out after you order. If that happens we will contact you to offer an alternative, a later delivery or a full refund.',
			'If a product is listed at a wrong price because of an error, we may cancel the order and refund any amount paid, even after the order is confirmed.',
			'We may limit quantities per customer or per order, especially for offers.',
		)
	)

	. skiff_lp_h( '6. Orders' )
	. skiff_lp_p( 'Your order is an offer to buy. It is accepted when we confirm it — usually by phone, SMS or email. We may decline or cancel an order, for example if the item is unavailable, the price was wrong, the details cannot be verified or we suspect fraud. If you have already paid, we will refund you in full.' )

	. skiff_lp_h( '7. Payment' )
	. skiff_lp_ul(
		array(
			'You can pay using the methods shown at checkout, such as cash on delivery or online payment.',
			'For high-value or pre-order items, we may ask for full or partial advance payment before dispatch.',
			'Online payments are processed securely by the payment provider. We do not store your card or wallet PIN details.',
		)
	)

	. skiff_lp_h( '8. Delivery' )
	. skiff_lp_ul(
		array(
			'We deliver across Bangladesh. Delivery charges and estimated times are shown on the product page, in the cart and at checkout, and depend on whether you are inside or outside Chattogram.',
			'Delivery times are estimates and may be affected by holidays, weather, courier delays or other events outside our control.',
			'Please check the package in front of the delivery person. If it is damaged, opened or the wrong item, do not accept it and contact us straight away.',
			'Once you have received and accepted the order, the responsibility for the products passes to you.',
			'Full details are in our <a href="' . esc_url( $skiff_lp_shipping_url ) . '">Shipping &amp; Delivery Policy</a>.',
		)
	)

	. skiff_lp_h( '9. Returns, Refunds and Cancellations' )
	. skiff_lp_ul(
		array(
			'You can cancel an order before it is dispatched by contacting us.',
			'Unused products in their original, undamaged packaging with all accessories, manuals, gifts and the invoice can be returned within 7 days of delivery.',
			'Products that are damaged by misuse, have broken seals or missing parts, or software, licences and consumables that have been opened or activated cannot be returned unless they are faulty.',
			'If a product arrives faulty or is not what you ordered, we will repair, replace or refund it after inspection.',
			'Approved refunds are paid using the original payment method or another method we agree with you. Delivery charges are non-refundable unless the mistake was ours.',
			'Full details are in our <a href="' . esc_url( $skiff_lp_returns_url ) . '">Return &amp; Refund Policy</a>.',
		)
	)

	. skiff_lp_h( '10. Warranty' )
	. skiff_lp_ul(
		array(
			'Warranty periods are shown on each product page and on your invoice. Most warranties are provided by the manufacturer or its authorised distributor and follow their terms.',
			'Please keep your invoice and the original box — they are needed for warranty claims.',
			'Warranty does not cover physical damage, liquid damage, burn marks or damage from power fluctuations, unauthorised repairs or opening, removed or tampered warranty stickers, or software issues and data loss.',
			'Please back up your data before handing in a device for service. We are not responsible for data lost during servicing.',
			'Warranty service time depends on the manufacturer or service centre.',
		)
	)

	. skiff_lp_h( '11. Limitation of Liability' )
	. skiff_lp_p( 'To the extent allowed by law, Skiff Computers is not liable for indirect or consequential losses — such as loss of data, profit or business — arising from the use of this website or the products we sell. Our total liability for any order is limited to the amount you paid for that order.' )

	. skiff_lp_h( '12. Corrections' )
	. skiff_lp_p( 'The website may contain errors in descriptions, prices, offers or availability. We may correct errors and update information at any time without notice.' )

	. skiff_lp_h( '13. Governing Law' )
	. skiff_lp_p( 'These terms are governed by the laws of Bangladesh. Any dispute will be handled by the courts of Chattogram, Bangladesh. We always try to resolve problems directly with you first, so please contact us.' )

	. skiff_lp_h( '14. Miscellaneous' )
	. skiff_lp_ul(
		array(
			'These terms, together with our Privacy Policy, are the entire agreement between you and us about the use of this website.',
			'If we do not enforce a right, we have not given it up.',
			'If any part of these terms is found invalid, the rest still applies.',
			'We are not responsible for delays or failures caused by events outside our reasonable control, such as natural disasters, strikes, network outages or government action.',
			'We may update these terms at any time. Changes apply from the date they are posted on this page.',
		)
	)

	. skiff_lp_h( '15. Contact Us' )
	. skiff_lp_p( 'Questions about these terms or an order? Contact us:' )
	. skiff_lp_ul( $skiff_lp_contact_items );

/* ---------------------------------------------------------------------------
 * Return & Refund Policy
 * ------------------------------------------------------------------------- */

$skiff_lp_returns =
	skiff_lp_p( 'We want you to be happy with every product you buy from Skiff Computers. This policy explains when you can return a product, how refunds work and how to cancel an order. Please read it together with our <a href="' . esc_url( $skiff_lp_terms_url ) . '">Terms &amp; Conditions</a>.' )

	. skiff_lp_h( '1. Check Your Order at Delivery' )
	. skiff_lp_ul(
		array(
			'Please open and check your parcel <strong>in front of the delivery person</strong> before you pay or accept it.',
			'If the product is damaged, defective, incomplete or not what you ordered, <strong>do not accept it</strong> — return it to the delivery person and contact us straight away.',
			'Once you have accepted the parcel and the delivery person has left, we cannot accept claims for physical damage, broken parts or missing items.',
			'We recommend recording a short video while opening the parcel. It helps us resolve any problem quickly.',
		)
	)

	. skiff_lp_h( '2. Returns Within 7 Days' )
	. skiff_lp_p( 'You can return a product within <strong>7 days of delivery</strong> if all of the following apply:' )
	. skiff_lp_ul(
		array(
			'It is unused, undamaged and in the same condition you received it.',
			'It is in its original packaging, with all accessories, manuals, cables, free gifts and the warranty card.',
			'Seals, serial number and warranty stickers are intact and match our records.',
			'You have the invoice or order number.',
		)
	)
	. skiff_lp_p( 'If you are returning a product you no longer want (not a fault on our side), you pay the cost of sending it back to us.' )

	. skiff_lp_h( '3. Faulty or Wrong Products' )
	. skiff_lp_ul(
		array(
			'If a product does not work properly or is not what you ordered, tell us within <strong>7 days of delivery</strong>.',
			'We will check and test the product. If the fault is confirmed, we will replace it, repair it or refund you — and we cover the return delivery cost.',
			'After 7 days, faults are handled under the product’s warranty (see section 8).',
		)
	)

	. skiff_lp_h( '4. Items That Cannot Be Returned' )
	. skiff_lp_p( 'Unless they are faulty, the following cannot be returned:' )
	. skiff_lp_ul(
		array(
			'Software, operating systems, antivirus, licence keys and digital codes that have been opened, activated or revealed.',
			'Consumables such as ink, toner, cartridges and thermal paper once opened.',
			'Products with physical damage, liquid damage or burn marks, or that have been opened or repaired by someone else.',
			'Products with broken seals, removed or tampered warranty stickers, or a serial number that does not match our records.',
			'Products with missing accessories, packaging or free gifts.',
			'Custom PC builds, special orders and pre-ordered items made or sourced for you.',
			'Items sold as clearance, open-box or marked as non-returnable on the product page.',
		)
	)

	. skiff_lp_h( '5. How to Return a Product' )
	. skiff_lp_ul(
		array(
			'<strong>Contact us</strong> within 7 days of delivery with your order number, the product and the reason. Photos or a video of the problem help.',
			'<strong>Wait for approval.</strong> We will confirm whether the return is accepted and how to send it back.',
			'<strong>Send or bring the product</strong> to our shop, packed safely with everything that came with it and the invoice.',
			'<strong>Inspection.</strong> We check the product, usually within 2–3 working days of receiving it, and let you know the result.',
		)
	)
	. skiff_lp_p( 'Products sent back without contacting us first may not be accepted.' )

	. skiff_lp_h( '6. Refunds' )
	. skiff_lp_ul(
		array(
			'Approved refunds are processed within <strong>7–10 working days</strong> after the inspection.',
			'We refund using the original payment method. For cash on delivery orders, we refund by bKash, Nagad or bank transfer to an account in your name.',
			'Delivery charges are not refundable, unless the product was faulty or wrong because of our mistake.',
			'If a product comes back with missing parts or gifts, we may deduct their value from the refund.',
			'Your bank or payment provider may take a few extra days to show the money in your account.',
		)
	)

	. skiff_lp_h( '7. Cancelling an Order' )
	. skiff_lp_ul(
		array(
			'You can cancel an order free of charge <strong>before it is dispatched</strong>. Contact us as soon as possible — orders are usually packed and dispatched quickly after confirmation.',
			'After dispatch, the order can no longer be cancelled. If you refuse a parcel without a valid reason, we may charge the delivery cost or deduct it from any refund.',
			'If you paid in advance for a cancelled order, we refund you as described in section 6.',
			'We may cancel an order if the item is out of stock, the price was listed wrongly or the order cannot be verified. Any payment is refunded in full.',
		)
	)

	. skiff_lp_h( '8. Warranty Claims' )
	. skiff_lp_p( 'Problems that appear after the 7-day return period are handled under the product’s warranty, not as a return. The warranty period is shown on the product page and your invoice. Bring or send the product with its invoice and box to our shop and we will handle the claim with the manufacturer or service centre. See the warranty section of our <a href="' . esc_url( $skiff_lp_terms_url ) . '">Terms &amp; Conditions</a> for what is covered.' )

	. skiff_lp_h( '9. Contact Us' )
	. skiff_lp_p( 'For returns, refunds, cancellations or warranty help, contact us:' )
	. skiff_lp_ul( $skiff_lp_contact_items )

	. skiff_lp_h( '10. Changes to This Policy' )
	. skiff_lp_p( 'We may update this policy from time to time. Changes are posted on this page with a new “Last updated” date and apply to orders placed after that date.' );

/* ---------------------------------------------------------------------------
 * Shipping & Delivery Policy
 * ------------------------------------------------------------------------- */

$skiff_lp_fee_inside  = $skiff_lp_taka( $skiff_lp_delivery['inside_fee'] );
$skiff_lp_fee_outside = $skiff_lp_taka( $skiff_lp_delivery['outside_fee'] );

$skiff_lp_charges = array(
	'<strong>Inside Chattogram:</strong> ' . esc_html( $skiff_lp_fee_inside ) . ' per order.',
	'<strong>Outside Chattogram:</strong> ' . esc_html( $skiff_lp_fee_outside ) . ' per order.',
);
if ( $skiff_lp_free_at > 0 ) {
	$skiff_lp_charges[] = '<strong>Free delivery</strong> when your order has ' . (int) $skiff_lp_free_at . ' or more items.';
}
$skiff_lp_charges[] = 'The exact delivery charge is shown in your cart and at checkout before you place the order.';
$skiff_lp_charges[] = 'Large or heavy items (such as desktop PCs, monitors, UPS and printers) may have an extra charge. We will tell you before dispatch if this applies.';

$skiff_lp_pay_items = array();
if ( $skiff_lp_methods ) {
	$skiff_lp_pay_items[] = 'You can pay by ' . esc_html( $skiff_lp_methods ) . ' — the available methods are shown at checkout.';
} else {
	$skiff_lp_pay_items[] = 'The available payment methods are shown at checkout.';
}
$skiff_lp_pay_items[] = 'For cash on delivery, please have the exact amount ready for the delivery person.';
$skiff_lp_pay_items[] = 'For high-value or pre-order items, we may ask for full or partial advance payment before dispatch.';

$skiff_lp_shipping =
	skiff_lp_p( 'This policy explains where we deliver, how long it takes, what it costs and what to do when your order arrives. Please read it together with our <a href="' . esc_url( $skiff_lp_returns_url ) . '">Return &amp; Refund Policy</a> and <a href="' . esc_url( $skiff_lp_terms_url ) . '">Terms &amp; Conditions</a>.' )

	. skiff_lp_h( '1. Where We Deliver' )
	. skiff_lp_p( 'We deliver to all 64 districts of Bangladesh through our own delivery team and trusted courier partners. Delivery to remote areas may take longer, depending on the courier’s coverage.' )

	. skiff_lp_h( '2. Order Confirmation and Processing' )
	. skiff_lp_ul(
		array(
			'After you place an order, we confirm it by phone, SMS or email. Please keep your phone reachable — unconfirmed orders may be delayed or cancelled.',
			'Confirmed orders are usually packed and dispatched on the same or next working day.',
			'Friday is our weekly holiday. Orders are not dispatched on Fridays or government holidays.',
		)
	)

	. skiff_lp_h( '3. Delivery Time' )
	. skiff_lp_ul(
		array(
			'<strong>Inside Chattogram:</strong> ' . esc_html( $skiff_lp_delivery['inside_time'] ) . ' after dispatch.',
			'<strong>Outside Chattogram:</strong> ' . esc_html( $skiff_lp_delivery['outside_time'] ) . ' after dispatch.',
		)
	)
	. skiff_lp_p( 'These are estimates. Deliveries may take longer during sales campaigns, Eid and other holidays, bad weather, strikes or other events outside our control. Pre-order items are delivered when the stock arrives — we will tell you the expected date.' )

	. skiff_lp_h( '4. Delivery Charges' )
	. skiff_lp_ul( $skiff_lp_charges )

	. skiff_lp_h( '5. Payment' )
	. skiff_lp_ul( $skiff_lp_pay_items )

	. skiff_lp_h( '6. Tracking Your Order' )
	. skiff_lp_p( 'We keep you updated by SMS, phone or email as your order moves. If you have an account, you can see the status of your orders under <em>My Account → Orders</em>. For any update, contact us with your order number.' )

	. skiff_lp_h( '7. Receiving Your Order' )
	. skiff_lp_ul(
		array(
			'Check the parcel <strong>in front of the delivery person</strong> before accepting it.',
			'If it is damaged, opened, incomplete or the wrong product, do not accept it — contact us straight away and we will sort it out.',
			'Once you accept the parcel, claims for physical damage or missing items cannot be accepted. See our <a href="' . esc_url( $skiff_lp_returns_url ) . '">Return &amp; Refund Policy</a>.',
		)
	)

	. skiff_lp_h( '8. Address and Missed Deliveries' )
	. skiff_lp_ul(
		array(
			'Please give a full, correct address and a reachable phone number. To change the address, contact us before the order is dispatched.',
			'The delivery person will call before arriving. If they cannot reach you after repeated attempts, the order may be returned to us and cancelled.',
			'If an order is returned because the address was wrong, nobody could be reached or the parcel was refused without a valid reason, the delivery and return charges may be deducted from any refund or added to your next order.',
		)
	)

	. skiff_lp_h( '9. Contact Us' )
	. skiff_lp_p( 'Questions about delivery or your order? Contact us:' )
	. skiff_lp_ul( $skiff_lp_contact_items )

	. skiff_lp_h( '10. Changes to This Policy' )
	. skiff_lp_p( 'We may update this policy, including delivery charges and times, from time to time. Changes are posted on this page with a new “Last updated” date.' );

/* ---------------------------------------------------------------------------
 * Create / update the pages
 * ------------------------------------------------------------------------- */
/**
 * Finds the page to update: the ID saved in the option / theme mod (if it's a page), else the slug.
 *
 * @param array $page Page definition from $skiff_lp_pages.
 * @return int Page ID or 0.
 */
function skiff_lp_find_page( $page ) {
	$id = 0;
	if ( ! empty( $page['option'] ) ) {
		$id = absint( get_option( $page['option'], 0 ) );
	} elseif ( ! empty( $page['theme_mod'] ) ) {
		$id = absint( get_theme_mod( $page['theme_mod'], 0 ) );
	}
	if ( $id && 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
		return $id;
	}
	foreach ( $page['slugs'] as $slug ) {
		$found = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $found && 'trash' !== $found->post_status ) {
			return (int) $found->ID;
		}
	}
	return 0;
}

// Footer links find these pages by slug (inc/header.php); the options feed WordPress / WooCommerce / checkout.
$skiff_lp_pages = array(
	'privacy'  => array(
		'title'   => 'Privacy Policy',
		'slug'    => 'privacy-policy',
		'slugs'   => array( 'privacy-policy', 'privacy' ),
		'option'  => 'wp_page_for_privacy_policy',
		'content' => $skiff_lp_privacy,
		'excerpt' => 'How Skiff Computers collects, uses and protects your personal information.',
	),
	'terms'    => array(
		'title'   => 'Terms & Conditions',
		'slug'    => 'terms-and-conditions',
		'slugs'   => array( 'terms-and-conditions', 'terms-conditions', 'terms' ),
		'option'  => 'woocommerce_terms_page_id',
		'content' => $skiff_lp_terms,
		'excerpt' => 'The terms for using skiffcomputers.com and ordering from Skiff Computers.',
	),
	'returns'  => array(
		'title'     => 'Return & Refund Policy',
		'slug'      => 'returns-refunds',
		'slugs'     => array( 'returns-refunds', 'returns-and-refunds', 'return-refund-policy', 'refund_returns', 'returns' ),
		'theme_mod' => 'skiff_returns_page_id', // Customizer → Skiff Delivery → Returns policy page (checkout terms line).
		'content'   => $skiff_lp_returns,
		'excerpt'   => 'How to return a product, get a refund or cancel an order at Skiff Computers.',
	),
	'shipping' => array(
		'title'   => 'Shipping & Delivery Policy',
		'slug'    => 'shipping-policy',
		'slugs'   => array( 'shipping-policy', 'shipping-delivery-policy', 'shipping', 'delivery' ),
		'content' => $skiff_lp_shipping,
		'excerpt' => 'Where Skiff Computers delivers, delivery times and charges.',
	),
);

// Optional page keys as arguments: `wp eval-file scripts/create-legal-pages.php returns shipping`.
$skiff_lp_only = array();
if ( ! empty( $args ) && is_array( $args ) ) {
	$skiff_lp_only = $args;
} elseif ( 'cli' === PHP_SAPI && ! empty( $argv ) && is_array( $argv ) && realpath( $argv[0] ) === realpath( __FILE__ ) ) {
	$skiff_lp_only = array_slice( $argv, 1 );
}
$skiff_lp_only = array_intersect( array_map( 'strtolower', $skiff_lp_only ), array_keys( $skiff_lp_pages ) );
if ( $skiff_lp_only ) {
	$skiff_lp_pages = array_intersect_key( $skiff_lp_pages, array_flip( $skiff_lp_only ) );
}

foreach ( $skiff_lp_pages as $skiff_lp_page ) {
	$existing = skiff_lp_find_page( $skiff_lp_page );

	$postarr = array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'post_title'     => $skiff_lp_page['title'],
		'post_name'      => $skiff_lp_page['slug'],
		'post_content'   => $skiff_lp_page['content'],
		'post_excerpt'   => $skiff_lp_page['excerpt'],
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
	);
	if ( $existing ) {
		$postarr['ID'] = $existing;
		wp_save_post_revision( $existing ); // Keep the previous text in the revisions.
	}

	$page_id = $existing ? wp_update_post( wp_slash( $postarr ), true ) : wp_insert_post( wp_slash( $postarr ), true );
	if ( is_wp_error( $page_id ) ) {
		echo 'Error (' . $skiff_lp_page['title'] . '): ' . $page_id->get_error_message() . PHP_EOL; // phpcs:ignore
		continue;
	}

	update_post_meta( $page_id, '_wp_page_template', 'template-pages/template-legal.php' );
	if ( ! empty( $skiff_lp_page['option'] ) ) {
		update_option( $skiff_lp_page['option'], $page_id );
	}
	if ( ! empty( $skiff_lp_page['theme_mod'] ) ) {
		set_theme_mod( $skiff_lp_page['theme_mod'], $page_id ); // Saved for the active theme — run with Skiff active.
	}

	// Elementor leftovers from the Woodmart site would otherwise replace the content.
	delete_post_meta( $page_id, '_elementor_edit_mode' );
	delete_post_meta( $page_id, '_elementor_data' );

	echo ( $existing ? 'Updated' : 'Created' ) . ': ' . $skiff_lp_page['title'] . ' (#' . $page_id . ') ' . get_permalink( $page_id ) . PHP_EOL; // phpcs:ignore
}

if ( function_exists( 'wp_cache_clear_cache' ) ) {
	wp_cache_clear_cache();
}
