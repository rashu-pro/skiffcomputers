<?php
/**
 * Contact page (template-pages/template-contact.php) with a Contact Form 7 form.
 *
 * - Page chrome: full width, no Storefront title / breadcrumb / sidebar.
 * - "Skiff Contact" Customizer section: phone, WhatsApp, email, address, hours, reply note.
 *   Empty details are simply not shown.
 * - The theme creates its own CF7 form ("Skiff — Contact") once, on the first admin load
 *   with CF7 active; its id is kept in the skiff_contact_form_id option. After that the form
 *   is edited in Contact → Contact Forms like any other (keep the sk-cf classes).
 * - CF7 CSS/JS load on the contact page only; no auto <p>/<br> in forms; BD mobile check
 *   on the form's phone field.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request is a page using the contact template.
 *
 * @return bool
 */
function skiff_is_contact_template() {
	return is_page_template( 'template-pages/template-contact.php' );
}

/**
 * Body class for the full-width contact layout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function skiff_contact_body_class( $classes ) {
	if ( skiff_is_contact_template() ) {
		$classes[] = 'sk-contact-page';
		$classes   = array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
	return $classes;
}
add_filter( 'body_class', 'skiff_contact_body_class' );

/**
 * Storefront prints a breadcrumb before the content; the template prints its own.
 */
function skiff_contact_remove_breadcrumb() {
	if ( skiff_is_contact_template() ) {
		remove_action( 'storefront_before_content', 'woocommerce_breadcrumb', 10 );
	}
}
add_action( 'wp', 'skiff_contact_remove_breadcrumb' );

/* ─────────────────────────── Customizer ─────────────────────────── */

/**
 * Contact settings: key => [ label, description, control type, sanitize callback, default ].
 *
 * @return array<string,array{0:string,1:string,2:string,3:string,4:string}>
 */
function skiff_contact_settings() {
	return array(
		'phone'    => array( __( 'Phone number', 'skiff' ), __( 'Shown as a call link, e.g. 01712 345678.', 'skiff' ), 'text', 'sanitize_text_field', '01671-687243' ),
		'whatsapp' => array( __( 'WhatsApp number', 'skiff' ), __( 'BD mobile number, e.g. 01712 345678. Leave empty to use the WhatsApp URL from Header & Footer.', 'skiff' ), 'text', 'sanitize_text_field', '' ),
		'email'    => array( __( 'Email address', 'skiff' ), __( 'Shown on the page. Form messages go to the CF7 form’s Mail settings.', 'skiff' ), 'email', 'sanitize_email', '' ),
		'address'  => array( __( 'Address', 'skiff' ), __( 'Leave empty for an online-only shop.', 'skiff' ), 'textarea', 'sanitize_textarea_field', 'Shop No 37, 562/A, Central Shopping Complex (2nd Floor), GEC, Chattogram' ),
		'hours'    => array( __( 'Opening hours', 'skiff' ), __( 'One line per row, e.g. "Sat – Thu · 10am – 8pm".', 'skiff' ), 'textarea', 'sanitize_textarea_field', '' ),
		'reply'    => array( __( 'Reply-time note', 'skiff' ), __( 'Shown under the page title.', 'skiff' ), 'text', 'sanitize_text_field', __( 'We read every message and reply as soon as we can.', 'skiff' ) ),
	);
}

/**
 * "Skiff Contact" Customizer section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function skiff_contact_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'skiff_contact',
		array(
			'title'       => __( 'Skiff Contact', 'skiff' ),
			'description' => __( 'Details for the Contact page (template “Skiff Contact Page”).', 'skiff' ),
			'priority'    => 31,
		)
	);

	foreach ( skiff_contact_settings() as $key => $def ) {
		$wp_customize->add_setting(
			'skiff_contact_' . $key,
			array(
				'default'           => $def[4],
				'sanitize_callback' => $def[3],
			)
		);
		$wp_customize->add_control(
			'skiff_contact_' . $key,
			array(
				'section'     => 'skiff_contact',
				'label'       => $def[0],
				'description' => $def[1],
				'type'        => $def[2],
			)
		);
	}
}
add_action( 'customize_register', 'skiff_contact_customize_register' );

/**
 * One contact setting (trimmed).
 *
 * @param string $key phone|whatsapp|email|address|hours|reply.
 * @return string
 */
function skiff_get_contact_setting( $key ) {
	$settings = skiff_contact_settings();
	$default  = isset( $settings[ $key ] ) ? $settings[ $key ][4] : '';
	return trim( (string) get_theme_mod( 'skiff_contact_' . $key, $default ) );
}

/**
 * Contact channels for the page, in display order; only the configured ones.
 *
 * @return array<string,array{icon:string,label:string,value:string,url:string,note:string,external:bool}>
 */
function skiff_get_contact_channels() {
	$channels = array();

	$whatsapp = skiff_get_contact_setting( 'whatsapp' );
	$wa_phone = function_exists( 'skiff_normalize_bd_phone' ) ? skiff_normalize_bd_phone( $whatsapp ) : '';
	$wa_url   = '';
	if ( '' !== $wa_phone ) {
		$wa_url = 'https://wa.me/88' . $wa_phone;
	} else {
		$social = skiff_get_social_links();
		$wa_url = isset( $social['whatsapp'] ) ? $social['whatsapp']['url'] : '';
	}
	if ( '' !== $wa_url ) {
		$channels['whatsapp'] = array(
			'icon'     => 'chat',
			'label'    => __( 'WhatsApp', 'skiff' ),
			'value'    => '' !== $wa_phone ? skiff_format_bd_phone( $wa_phone ) : __( 'Chat with us', 'skiff' ),
			'url'      => $wa_url,
			'note'     => __( 'Quickest for order questions', 'skiff' ),
			'external' => true,
		);
	}

	$phone = skiff_get_contact_setting( 'phone' );
	if ( '' !== $phone ) {
		$bd_phone          = function_exists( 'skiff_normalize_bd_phone' ) ? skiff_normalize_bd_phone( $phone ) : '';
		$tel               = '' !== $bd_phone ? '+88' . $bd_phone : preg_replace( '/[^\d+]/', '', $phone );
		$channels['phone'] = array(
			'icon'     => 'call',
			'label'    => __( 'Call us', 'skiff' ),
			'value'    => '' !== $bd_phone ? skiff_format_bd_phone( $bd_phone ) : $phone,
			'url'      => 'tel:' . $tel,
			'note'     => '',
			'external' => false,
		);
	}

	$email = skiff_get_contact_setting( 'email' );
	if ( is_email( $email ) ) {
		$channels['email'] = array(
			'icon'     => 'mail',
			'label'    => __( 'Email', 'skiff' ),
			'value'    => $email,
			'url'      => 'mailto:' . $email,
			'note'     => '',
			'external' => false,
		);
	}

	return $channels;
}

/**
 * "Quick help" links shown beside the form: only pages that exist.
 *
 * @return array<int,array{icon:string,label:string,url:string}>
 */
function skiff_get_contact_help_links() {
	$defs = array(
		array( 'local_shipping', __( 'Track your order', 'skiff' ), skiff_get_track_order_url() ),
		array( 'assignment_return', __( 'Returns & refunds', 'skiff' ), skiff_find_page_url( array( 'returns-refunds', 'returns-and-refunds', 'refund_returns', 'returns' ) ) ),
		array( 'package_2', __( 'Shipping & delivery', 'skiff' ), skiff_find_page_url( array( 'shipping-delivery', 'shipping-and-delivery', 'shipping' ) ) ),
		array( 'help', __( 'FAQ', 'skiff' ), skiff_find_page_url( array( 'faq', 'faqs' ) ) ),
	);

	$links = array();
	foreach ( $defs as $def ) {
		if ( '#' !== $def[2] && '' !== $def[2] ) {
			$links[] = array(
				'icon'  => $def[0],
				'label' => $def[1],
				'url'   => $def[2],
			);
		}
	}
	return $links;
}

/* ─────────────────────────── Contact Form 7 ─────────────────────────── */

/**
 * Topics for the form's "What's it about?" menu.
 *
 * @return string[]
 */
function skiff_contact_topics() {
	return array(
		__( 'An order I placed', 'skiff' ),
		__( 'Returns & exchanges', 'skiff' ),
		__( 'A product question', 'skiff' ),
		__( 'Bulk or corporate orders', 'skiff' ),
		__( 'Something else', 'skiff' ),
	);
}

/**
 * The CF7 form template (classes are styled in style.css → "Contact page").
 *
 * @return string
 */
function skiff_contact_form_markup() {
	$topics = array_map(
		function ( $topic ) {
			return '"' . str_replace( '"', '', $topic ) . '"';
		},
		skiff_contact_topics()
	);

	return '<div class="sk-cf">
<div class="sk-cf__field">
<label class="sk-cf__label" for="sk-cf-name">' . esc_html__( 'Your name', 'skiff' ) . '</label>
[text* your-name id:sk-cf-name autocomplete:name placeholder "' . esc_attr__( 'e.g. Rahim Uddin', 'skiff' ) . '"]
</div>
<div class="sk-cf__field">
<label class="sk-cf__label" for="sk-cf-phone">' . esc_html__( 'Phone number', 'skiff' ) . '</label>
<div class="sk-cf__tel"><span class="sk-cf__cc" aria-hidden="true">+88</span>[tel* your-phone id:sk-cf-phone autocomplete:tel-national placeholder "01XXXXXXXXX"]</div>
</div>
<div class="sk-cf__field">
<label class="sk-cf__label" for="sk-cf-email">' . esc_html__( 'Email', 'skiff' ) . ' <span class="sk-cf__opt">' . esc_html__( '(optional)', 'skiff' ) . '</span></label>
[email your-email id:sk-cf-email autocomplete:email placeholder "you@example.com"]
</div>
<div class="sk-cf__field">
<label class="sk-cf__label" for="sk-cf-order">' . esc_html__( 'Order number', 'skiff' ) . ' <span class="sk-cf__opt">' . esc_html__( '(if you have one)', 'skiff' ) . '</span></label>
[text your-order id:sk-cf-order placeholder "SK-1234"]
</div>
<div class="sk-cf__field sk-cf__field--full">
<label class="sk-cf__label" for="sk-cf-topic">' . esc_html__( 'What’s it about?', 'skiff' ) . '</label>
[select* your-topic id:sk-cf-topic first_as_label "' . esc_attr__( 'Choose a topic', 'skiff' ) . '" ' . implode( ' ', $topics ) . ']
</div>
<div class="sk-cf__field sk-cf__field--full">
<label class="sk-cf__label" for="sk-cf-message">' . esc_html__( 'Your message', 'skiff' ) . '</label>
[textarea* your-message id:sk-cf-message x5 maxlength:2000 placeholder "' . esc_attr__( 'Tell us a little about it — we’re listening.', 'skiff' ) . '"]
</div>
<div class="sk-cf__captcha sk-cf__field--full">[turnstile theme:light size:flexible]</div>
<div class="sk-cf__foot sk-cf__field--full">
[submit class:sk-btn class:sk-btn--dark class:sk-cf__submit "' . esc_attr__( 'Send message', 'skiff' ) . '"]
<p class="sk-cf__privacy">' . esc_html__( 'We only use your details to reply to you.', 'skiff' ) . '</p>
</div>
</div>';
}

/**
 * Creates the theme's CF7 form once (first admin load with CF7 active).
 */
function skiff_contact_ensure_form() {
	if ( ! function_exists( 'wpcf7_save_contact_form' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$id = (int) get_option( 'skiff_contact_form_id', 0 );
	if ( $id && 'wpcf7_contact_form' === get_post_type( $id ) ) {
		return;
	}

	$mail = class_exists( 'WPCF7_ContactFormTemplate' ) ? WPCF7_ContactFormTemplate::mail() : array();
	$mail = array_merge(
		$mail,
		array(
			'recipient'          => '[_site_admin_email]',
			/* translators: [your-topic] and [your-name] are form mail-tags. */
			'subject'            => __( 'Skiff contact: [your-topic] — [your-name]', 'skiff' ),
			'body'               => __( "Name: [your-name]\nPhone: +88 [your-phone]\nEmail: [your-email]\nOrder: [your-order]\nTopic: [your-topic]\n\n[your-message]\n\n--\nSent from the contact form on [_site_title] ([_site_url])", 'skiff' ),
			'additional_headers' => 'Reply-To: [your-email]',
			'exclude_blank'      => true,
		)
	);

	$form = wpcf7_save_contact_form(
		array(
			'title'    => __( 'Skiff — Contact', 'skiff' ),
			'locale'   => get_user_locale(),
			'form'     => skiff_contact_form_markup(),
			'mail'     => $mail,
			'messages' => array(
				'mail_sent_ok'             => __( 'Thank you — your message is on its way. We’ll get back to you soon.', 'skiff' ),
				'mail_sent_ng'             => __( 'Sorry, your message couldn’t be sent. Please try again, or reach us on WhatsApp.', 'skiff' ),
				'validation_error'         => __( 'Please check the highlighted fields.', 'skiff' ),
				'spam'                     => __( 'Sorry, your message couldn’t be sent. Please try again, or reach us on WhatsApp.', 'skiff' ),
				'invalid_required'         => __( 'Please fill this in.', 'skiff' ),
				'invalid_too_long'         => __( 'That’s a little too long.', 'skiff' ),
				'invalid_email'            => __( 'Please enter a valid email address.', 'skiff' ),
				'invalid_tel'              => __( 'Please enter a valid BD mobile number (01XXXXXXXXX).', 'skiff' ),
			),
		)
	);

	if ( $form ) {
		update_option( 'skiff_contact_form_id', (int) $form->id(), false );
	}
}
add_action( 'admin_init', 'skiff_contact_ensure_form' );

/**
 * The contact form's CF7 id (0 when CF7 is inactive or the form doesn't exist yet).
 *
 * @return int
 */
function skiff_get_contact_form_id() {
	if ( ! function_exists( 'wpcf7_contact_form' ) ) {
		return 0;
	}
	$id = (int) apply_filters( 'skiff_contact_form_id', (int) get_option( 'skiff_contact_form_id', 0 ) );
	return $id && wpcf7_contact_form( $id ) ? $id : 0;
}

/**
 * The contact form's markup ('' when unavailable).
 *
 * @return string
 */
function skiff_get_contact_form_html() {
	$id = skiff_get_contact_form_id();
	if ( ! $id ) {
		return '';
	}
	return do_shortcode( sprintf( '[contact-form-7 id="%d" html_class="sk-cf-form"]', $id ) );
}

/**
 * Our form markup carries its own structure — no automatic <p>/<br> from CF7.
 */
add_filter( 'wpcf7_autop_or_not', '__return_false' );

/**
 * CF7 assets only where a form is shown (the contact page). Other pages that embed a CF7
 * shortcode still work: CF7 enqueues on demand when the shortcode renders.
 *
 * @param bool $load Whether to load.
 * @return bool
 */
function skiff_contact_cf7_assets( $load ) {
	return is_admin() || skiff_is_contact_template() ? $load : false;
}
add_filter( 'wpcf7_load_js', 'skiff_contact_cf7_assets' );
add_filter( 'wpcf7_load_css', 'skiff_contact_cf7_assets' );

/**
 * CF7 enqueues Cloudflare Turnstile on every page once its keys are set; keep it to the
 * contact page (the [turnstile] tag sits at the bottom of the contact form).
 */
function skiff_contact_turnstile_assets() {
	if ( ! skiff_is_contact_template() ) {
		wp_dequeue_script( 'cloudflare-turnstile' );
	}
}
add_action( 'wp_enqueue_scripts', 'skiff_contact_turnstile_assets', 20 );

/**
 * BD mobile check on the contact form's phone field (accepts spaces, dashes, +88).
 *
 * @param WPCF7_Validation $result Validation result.
 * @param WPCF7_FormTag    $tag    Field.
 * @return WPCF7_Validation
 */
function skiff_contact_validate_phone( $result, $tag ) {
	if ( 'your-phone' !== $tag->name || ! function_exists( 'skiff_normalize_bd_phone' ) ) {
		return $result;
	}
	$contact_form = function_exists( 'wpcf7_get_current_contact_form' ) ? wpcf7_get_current_contact_form() : null;
	if ( ! $contact_form || (int) $contact_form->id() !== skiff_get_contact_form_id() ) {
		return $result;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 verifies the submission.
	$value = isset( $_POST['your-phone'] ) ? sanitize_text_field( wp_unslash( $_POST['your-phone'] ) ) : '';
	if ( '' !== $value && '' === skiff_normalize_bd_phone( $value ) ) {
		$result->invalidate( $tag, wpcf7_get_message( 'invalid_tel' ) );
	}
	return $result;
}
add_filter( 'wpcf7_validate_tel', 'skiff_contact_validate_phone', 20, 2 );
add_filter( 'wpcf7_validate_tel*', 'skiff_contact_validate_phone', 20, 2 );

/**
 * Stores the phone as 01XXXXXXXXX for the mail (so "+88 [your-phone]" reads right).
 *
 * @param string|string[] $value      Posted value.
 * @param string|string[] $value_orig Original value.
 * @param WPCF7_FormTag   $tag        Field.
 * @return string|string[]
 */
function skiff_contact_normalize_phone( $value, $value_orig, $tag ) {
	if ( 'your-phone' !== $tag->name || ! is_string( $value ) || ! function_exists( 'skiff_normalize_bd_phone' ) ) {
		return $value;
	}
	$normal = skiff_normalize_bd_phone( $value );
	return '' !== $normal ? $normal : $value;
}
add_filter( 'wpcf7_posted_data_tel', 'skiff_contact_normalize_phone', 10, 3 );
add_filter( 'wpcf7_posted_data_tel*', 'skiff_contact_normalize_phone', 10, 3 );
