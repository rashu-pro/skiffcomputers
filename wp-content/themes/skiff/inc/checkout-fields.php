<?php
/**
 * Checkout fields (classic [woocommerce_checkout]), matched to designs/checkout.html.
 *
 * - Contact: "Full name" (billing_first_name, split into first/last on save), phone with the
 *   required email, optional phone with the +88 prefix (BD mobile regex when filled, saved as
 *   01XXXXXXXXX).
 * - Delivery address: country fixed to Bangladesh (hidden), District = billing_state,
 *   Area / Thana = billing_city as a district-dependent select with an "Other" fallback
 *   (skiff_checkout_areas()), Full address = billing_address_1 as a 2-row textarea.
 * - Order notes / delivery instructions = order_comments.
 * - Design error messages for required/invalid fields (shown inline by WooCommerce's checkout.js
 *   and assets/js/checkout.js).
 *
 * Sections and markup: inc/checkout.php, template-parts/checkout/*.
 *
 * @package skiff
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Select value meaning "my area isn't listed" (the typed value is posted as billing_city_other).
 */
const SKIFF_AREA_OTHER = '__other';

/**
 * BD mobile number pattern (design): 01[3-9] + 8 digits, leading 0 optional.
 */
const SKIFF_BD_PHONE_REGEX = '/^0?1[3-9]\d{8}$/';

/* ─────────────────────────── Data ─────────────────────────── */

/**
 * Area / Thana lists per district, keyed by WooCommerce's BD state code. Starting data from the
 * design (DISTRICTS in designs/assets/js/main.js); districts without a list get a free-text field.
 *
 * @return array<string,string[]>
 */
function skiff_checkout_areas() {
	return (array) apply_filters(
		'skiff_checkout_areas',
		array(
			'BD-13' => array( 'Dhanmondi', 'Gulshan', 'Banani', 'Mirpur', 'Uttara', 'Mohammadpur', 'Bashundhara', 'Motijheel' ), // Dhaka.
			'BD-10' => array( 'GEC', 'Panchlaish', 'Agrabad', 'Halishahar', 'Nasirabad', 'Khulshi', 'Chawkbazar', 'Muradpur', 'Bahaddarhat', 'Kotwali', 'Double Mooring', 'Pahartali', 'Bayazid', 'Patenga' ), // Chattogram.
			'BD-18' => array( 'Tongi', 'Gazipur Sadar', 'Kaliakair' ), // Gazipur.
			'BD-40' => array( 'Narayanganj Sadar', 'Siddhirganj', 'Rupganj' ), // Narayanganj.
			'BD-60' => array( 'Zindabazar', 'Ambarkhana', 'Upashahar' ), // Sylhet.
			'BD-54' => array( 'Boalia', 'Motihar', 'Shah Makhdum' ), // Rajshahi.
			'BD-27' => array( 'Sonadanga', 'Khalishpur', 'Daulatpur' ), // Khulna.
			'BD-08' => array( 'Kandirpar', 'Cumilla Sadar' ), // Cumilla.
			'BD-34' => array( 'Mymensingh Sadar', 'Trishal' ), // Mymensingh.
			'BD-55' => array( 'Rangpur Sadar', 'Pirgacha' ), // Rangpur.
			'BD-06' => array( 'Barishal Sadar', 'Bakerganj' ), // Barishal.
		)
	);
}

/**
 * Areas for one district.
 *
 * @param string $state BD state code.
 * @return string[]
 */
function skiff_checkout_areas_for( $state ) {
	$areas = skiff_checkout_areas();
	return isset( $areas[ $state ] ) ? array_values( (array) $areas[ $state ] ) : array();
}

/**
 * Normalise a BD mobile number to 01XXXXXXXXX (accepts spaces, dashes, +88 / 88 prefixes).
 *
 * @param string $raw Phone as typed.
 * @return string Normalised number, or '' when it isn't a valid BD mobile number.
 */
function skiff_normalize_bd_phone( $raw ) {
	$digits = preg_replace( '/\D+/', '', (string) $raw );
	if ( 13 === strlen( $digits ) && 0 === strpos( $digits, '880' ) ) {
		$digits = substr( $digits, 2 );
	}
	if ( ! preg_match( SKIFF_BD_PHONE_REGEX, $digits ) ) {
		return '';
	}
	return 10 === strlen( $digits ) ? '0' . $digits : $digits;
}

/**
 * Display format: "+88 01712 345 678".
 *
 * @param string $phone Phone (normalised or not).
 * @return string
 */
function skiff_format_bd_phone( $phone ) {
	$n = skiff_normalize_bd_phone( $phone );
	if ( '' === $n ) {
		return (string) $phone;
	}
	return '+88 ' . substr( $n, 0, 5 ) . ' ' . substr( $n, 5, 3 ) . ' ' . substr( $n, 8 );
}

/**
 * Design error messages per field.
 *
 * @return array<string,string>
 */
function skiff_checkout_field_messages() {
	return (array) apply_filters(
		'skiff_checkout_field_messages',
		array(
			'billing_first_name' => __( 'Please enter your full name', 'skiff' ),
			'billing_phone'      => __( 'Enter a valid 11-digit mobile number, e.g. 01712 345 678', 'skiff' ),
			'billing_email'      => __( 'Please enter a valid email address', 'skiff' ),
			'billing_state'      => __( 'Please choose your district', 'skiff' ),
			'billing_city'       => __( 'Please choose or type your area / thana', 'skiff' ),
			'billing_address_1'  => __( 'Please enter your full delivery address', 'skiff' ),
		)
	);
}

/* ─────────────────────────── Field definitions ─────────────────────────── */

/**
 * Address fields shared by checkout and My Account: no company, address line 2 or postcode;
 * design labels for District / Area / Full address (these also feed the country locale that
 * WooCommerce's address-i18n.js applies in the browser).
 *
 * @param array<string,array> $fields Default address fields.
 * @return array<string,array>
 */
function skiff_default_address_fields( $fields ) {
	unset( $fields['company'], $fields['address_2'], $fields['postcode'] );

	if ( isset( $fields['state'] ) ) {
		$fields['state']['label']    = __( 'District', 'skiff' );
		$fields['state']['priority'] = 45;
	}
	if ( isset( $fields['city'] ) ) {
		$fields['city']['label']       = __( 'Area / Thana', 'skiff' );
		$fields['city']['placeholder'] = '';
		$fields['city']['priority']    = 50;
	}
	if ( isset( $fields['address_1'] ) ) {
		$fields['address_1']['label']       = __( 'Full address', 'skiff' );
		$fields['address_1']['placeholder'] = __( 'House, road, flat / landmark', 'skiff' );
		$fields['address_1']['priority']    = 60;
	}
	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'skiff_default_address_fields', 20 );

/**
 * The BD locale ships its own District label; keep it in step with ours.
 *
 * @param array<string,array> $locale Country locales.
 * @return array<string,array>
 */
function skiff_bd_country_locale( $locale ) {
	$locale['BD']['state']['label'] = __( 'District', 'skiff' );
	return $locale;
}
add_filter( 'woocommerce_get_country_locale', 'skiff_bd_country_locale' );

/**
 * Checkout fields in the design's order, labels, placeholders and hints.
 * `skiff_section` places each field in "contact" (1) or "address" (2); the order note goes to (4).
 *
 * @param array<string,array> $fields Checkout fields.
 * @return array<string,array>
 */
function skiff_checkout_fields( $fields ) {
	$billing = isset( $fields['billing'] ) ? $fields['billing'] : array();

	unset( $billing['billing_last_name'], $billing['billing_company'], $billing['billing_address_2'], $billing['billing_postcode'] );

	if ( isset( $billing['billing_first_name'] ) ) {
		$billing['billing_first_name'] = array_merge(
			$billing['billing_first_name'],
			array(
				'label'          => __( 'Full name', 'skiff' ),
				'placeholder'    => __( 'e.g. Rahim Uddin', 'skiff' ),
				'autocomplete'   => 'name',
				'required'       => true,
				'class'          => array( 'sk-field' ),
				'priority'       => 10,
				'skiff_section' => 'contact',
			)
		);
	}

	$billing['billing_phone'] = array_merge(
		isset( $billing['billing_phone'] ) ? $billing['billing_phone'] : array(),
		array(
			'type'           => 'tel',
			'label'          => __( 'Phone number', 'skiff' ),
			'placeholder'    => __( '01712 345 678', 'skiff' ),
			'description'    => __( 'Add it if you’d like a call or SMS about your delivery', 'skiff' ),
			'autocomplete'   => 'tel-national',
			'required'       => false,
			'validate'       => array(), // BD mobile check: skiff_checkout_validate().
			'class'          => array( 'sk-field', 'sk-field--phone' ),
			'priority'       => 20,
			'skiff_section' => 'contact',
		)
	);
	$billing['billing_phone']['custom_attributes'] = array_merge(
		isset( $billing['billing_phone']['custom_attributes'] ) ? (array) $billing['billing_phone']['custom_attributes'] : array(),
		array( 'inputmode' => 'tel' )
	);

	$billing['billing_email'] = array_merge(
		isset( $billing['billing_email'] ) ? $billing['billing_email'] : array(),
		array(
			'type'           => 'email',
			'label'          => __( 'Email', 'skiff' ),
			'placeholder'    => __( 'you@example.com', 'skiff' ),
			'description'    => __( 'We’ll send your order confirmation and updates here', 'skiff' ),
			'required'       => true,
			'validate'       => array( 'email' ),
			'autocomplete'   => 'email',
			'class'          => array( 'sk-field', 'sk-field--full' ),
			'priority'       => 30,
			'skiff_section' => 'contact',
		)
	);

	if ( isset( $billing['billing_country'] ) ) {
		$billing['billing_country']['class']          = array( 'sk-field', 'sk-field--hidden', 'address-field', 'update_totals_on_change' );
		$billing['billing_country']['priority']       = 35;
		$billing['billing_country']['skiff_section'] = 'address';
	}
	if ( isset( $billing['billing_state'] ) ) {
		$billing['billing_state']['class']          = array( 'sk-field', 'address-field' );
		$billing['billing_state']['autocomplete']   = 'address-level1';
		$billing['billing_state']['required']       = true;
		$billing['billing_state']['skiff_section'] = 'address';
	}
	if ( isset( $billing['billing_city'] ) ) {
		$billing['billing_city']['type']           = 'skiff_area';
		$billing['billing_city']['class']          = array( 'sk-field' );
		$billing['billing_city']['autocomplete']   = 'address-level2';
		$billing['billing_city']['required']       = true;
		$billing['billing_city']['skiff_section'] = 'address';
	}
	if ( isset( $billing['billing_address_1'] ) ) {
		$billing['billing_address_1']['type']              = 'textarea';
		$billing['billing_address_1']['class']             = array( 'sk-field', 'sk-field--full', 'address-field' );
		$billing['billing_address_1']['autocomplete']      = 'street-address';
		$billing['billing_address_1']['custom_attributes'] = array( 'rows' => 2 );
		$billing['billing_address_1']['skiff_section']    = 'address';
	}

	// Anything a plugin adds goes in the address section, after ours.
	foreach ( $billing as $key => $field ) {
		if ( empty( $field['skiff_section'] ) ) {
			$billing[ $key ]['skiff_section'] = 'address';
		}
	}
	$fields['billing'] = $billing;

	// Ship to the billing address only: no separate shipping fieldset on the form.
	$fields['shipping'] = isset( $fields['shipping'] ) ? $fields['shipping'] : array();
	unset( $fields['shipping']['shipping_last_name'], $fields['shipping']['shipping_company'], $fields['shipping']['shipping_address_2'], $fields['shipping']['shipping_postcode'] );

	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments'] = array_merge(
			$fields['order']['order_comments'],
			array(
				'label'       => __( 'Order notes or delivery instructions', 'skiff' ),
				'placeholder' => __( 'e.g. Call before delivery', 'skiff' ),
				'class'       => array( 'notes', 'sk-field', 'sk-field--full', 'sk-field--note' ),
			)
		);
	}

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'skiff_checkout_fields', 20 );

/* ─────────────────────────── Rendering ─────────────────────────── */

/**
 * Area / Thana: a select of the district's areas plus "Other", and a text input for areas that
 * aren't listed (shown for "Other", or alone when the district has no list). The select posts
 * billing_city; "Other" posts the typed value as billing_city_other (see skiff_checkout_area_value()).
 *
 * @param string              $field Field HTML (empty for custom types).
 * @param string              $key   Field key.
 * @param array<string,mixed> $args  Field args.
 * @param string              $value Current value.
 * @return string
 */
function skiff_form_field_area( $field, $key, $args, $value ) {
	$state    = WC()->checkout()->get_value( 'billing_state' );
	$areas    = skiff_checkout_areas_for( (string) $state );
	$value    = (string) $value;
	$is_other = ! $areas || ( '' !== $value && ! in_array( $value, $areas, true ) );
	$other_id = $args['id'] . '_other';
	$required = ! empty( $args['required'] );
	$classes  = array_merge( array( 'form-row' ), (array) $args['class'], $required ? array( 'validate-required' ) : array() );

	$label = esc_html( $args['label'] );
	$label .= $required
		? '&nbsp;<span class="required" aria-hidden="true">*</span>'
		: '&nbsp;<span class="optional">(' . esc_html__( 'optional', 'skiff' ) . ')</span>';

	$options = '';
	foreach ( $areas as $area ) {
		$options .= sprintf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $area ), selected( $value, $area, false ), esc_html( $area ) );
	}
	$options .= sprintf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( SKIFF_AREA_OTHER ), selected( $is_other, true, false ), esc_html__( 'Other (type it)', 'skiff' ) );

	ob_start();
	?>
	<p class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" id="<?php echo esc_attr( $args['id'] ); ?>_field" data-priority="<?php echo esc_attr( $args['priority'] ); ?>" data-area-field>
		<label for="<?php echo esc_attr( $areas ? $args['id'] : $other_id ); ?>"><?php echo $label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></label>
		<span class="woocommerce-input-wrapper">
			<select name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $args['id'] ); ?>" class="sk-co-input sk-co-select" autocomplete="<?php echo esc_attr( $args['autocomplete'] ); ?>"<?php echo $required ? ' aria-required="true"' : ''; ?><?php echo $areas ? '' : ' hidden'; ?> data-area-select>
				<?php echo $options; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			</select>
			<input type="text" name="<?php echo esc_attr( $key ); ?>_other" id="<?php echo esc_attr( $other_id ); ?>" class="sk-co-input sk-co-other" value="<?php echo esc_attr( $is_other ? $value : '' ); ?>" placeholder="<?php esc_attr_e( 'Type your area / thana', 'skiff' ); ?>" autocomplete="<?php echo esc_attr( $args['autocomplete'] ); ?>"<?php echo $is_other ? '' : ' hidden'; ?> aria-label="<?php esc_attr_e( 'Area / Thana', 'skiff' ); ?>" data-area-other>
		</span>
	</p>
	<?php
	return ob_get_clean();
}
add_filter( 'woocommerce_form_field_skiff_area', 'skiff_form_field_area', 10, 4 );

/**
 * Field HTML tweaks: the design's +88 phone prefix, and "(optional, for your receipt)" on email.
 *
 * @param string              $field Field HTML.
 * @param string              $key   Field key.
 * @param array<string,mixed> $args  Field args.
 * @return string
 */
function skiff_form_field_markup( $field, $key, $args ) {
	if ( 'billing_phone' === $key && is_checkout() ) {
		$field = preg_replace( '/(<input[^>]+>)/', '<span class="sk-phone"><span class="sk-phone__pre" aria-hidden="true">+88</span>$1</span>', $field, 1 );
	}
	if ( 'billing_email' === $key && empty( $args['required'] ) ) {
		$field = preg_replace( '#<span class="optional">\([^<]*\)</span>#', '<span class="optional">' . esc_html__( '(optional, for your receipt)', 'skiff' ) . '</span>', $field, 1 );
	}
	return $field;
}
add_filter( 'woocommerce_form_field_tel', 'skiff_form_field_markup', 10, 3 );
add_filter( 'woocommerce_form_field_email', 'skiff_form_field_markup', 10, 3 );

/**
 * Inputs get the theme's checkout input class.
 *
 * @param array<string,mixed> $args Field args.
 * @param string              $key  Field key.
 * @return array<string,mixed>
 */
function skiff_form_field_args( $args, $key ) {
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url() ) {
		$args['input_class'] = array_merge( (array) $args['input_class'], array( 'sk-co-input' ) );
		if ( 'billing_state' === $key ) {
			$args['input_class'][] = 'sk-co-select';
		}
	}
	return $args;
}
add_filter( 'woocommerce_form_field_args', 'skiff_form_field_args', 10, 2 );

/**
 * Pre-fill "Full name" with first + last for returning customers (saved split on the order).
 *
 * @param mixed  $value Value (null = let WooCommerce decide).
 * @param string $input Field key.
 * @return mixed
 */
function skiff_checkout_full_name_value( $value, $input ) {
	if ( 'billing_first_name' !== $input || null !== $value || ! WC()->customer ) {
		return $value;
	}
	$full = trim( WC()->customer->get_billing_first_name() . ' ' . WC()->customer->get_billing_last_name() );
	return '' !== $full ? $full : $value;
}
add_filter( 'woocommerce_checkout_get_value', 'skiff_checkout_full_name_value', 10, 2 );

/**
 * Bangladesh is the only country: preselect it for the hidden country field.
 *
 * @return string
 */
function skiff_checkout_default_country() {
	return 'BD';
}
add_filter( 'default_checkout_billing_country', 'skiff_checkout_default_country' );

/**
 * New customers start in Chattogram (design default; it also makes the cart's delivery estimate
 * "Inside Chattogram"). A customer's own saved/typed district always wins.
 *
 * @param string $location "CC:STATE" default location.
 * @return string
 */
function skiff_customer_default_location( $location ) {
	return (string) apply_filters( 'skiff_default_location', 'BD:BD-10', $location );
}
add_filter( 'woocommerce_customer_default_location', 'skiff_customer_default_location' );

/* ─────────────────────────── Posted data & validation ─────────────────────────── */

/**
 * Area: "Other" posts the typed value.
 *
 * @param string $value Posted billing_city.
 * @return string
 */
function skiff_checkout_area_value( $value ) {
	if ( SKIFF_AREA_OTHER === $value ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the checkout nonce before reading posted data.
		$value = isset( $_POST['billing_city_other'] ) ? wc_clean( wp_unslash( $_POST['billing_city_other'] ) ) : '';
	}
	return $value;
}
add_filter( 'woocommerce_process_checkout_field_billing_city', 'skiff_checkout_area_value' );

/**
 * Phone: save normalised (01XXXXXXXXX) when valid; invalid input is kept for the error message.
 *
 * @param string $value Posted phone.
 * @return string
 */
function skiff_checkout_phone_value( $value ) {
	$normalised = skiff_normalize_bd_phone( $value );
	return '' !== $normalised ? $normalised : $value;
}
add_filter( 'woocommerce_process_checkout_field_billing_phone', 'skiff_checkout_phone_value' );

/**
 * Split "Full name" into first/last for the order, customer, emails and admin.
 * Shipping mirrors billing (ship to billing address only).
 *
 * @param array<string,mixed> $data Posted data.
 * @return array<string,mixed>
 */
function skiff_checkout_split_name( $data ) {
	if ( ! isset( $data['billing_first_name'] ) ) {
		return $data;
	}
	$full  = trim( preg_replace( '/\s+/u', ' ', (string) $data['billing_first_name'] ) );
	$parts = '' === $full ? array( '' ) : explode( ' ', $full, 2 );

	$data['billing_first_name']  = $parts[0];
	$data['billing_last_name']   = isset( $parts[1] ) ? $parts[1] : '';
	$data['shipping_first_name'] = $data['billing_first_name'];
	$data['shipping_last_name']  = $data['billing_last_name'];
	$data['skiff_full_name']    = $full;
	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'skiff_checkout_split_name' );

/**
 * Required-field notices in the design's words.
 *
 * @param string $notice Notice HTML.
 * @param string $label  Field label.
 * @param string $key    Field key.
 * @return string
 */
function skiff_checkout_required_notice( $notice, $label = '', $key = '' ) {
	$messages = skiff_checkout_field_messages();
	return isset( $messages[ $key ] ) ? esc_html( $messages[ $key ] ) : $notice;
}
add_filter( 'woocommerce_checkout_required_field_notice', 'skiff_checkout_required_notice', 10, 3 );

/**
 * Server-side checks on top of WooCommerce's own: BD mobile number, name and address length
 * (design minimums), a district from the list. Errors carry the field id so they show inline.
 *
 * @param array<string,mixed> $data   Posted data.
 * @param WP_Error            $errors Errors.
 */
function skiff_checkout_validate( $data, $errors ) {
	$messages = skiff_checkout_field_messages();
	$has      = function ( $key ) use ( $errors ) {
		return (bool) array_intersect( array( $key . '_required', $key . '_validation' ), $errors->get_error_codes() );
	};

	$name = isset( $data['skiff_full_name'] ) ? $data['skiff_full_name'] : '';
	if ( '' !== $name && mb_strlen( $name ) < 2 && ! $has( 'billing_first_name' ) ) {
		$errors->add( 'billing_first_name_validation', esc_html( $messages['billing_first_name'] ), array( 'id' => 'billing_first_name' ) );
	}

	$phone = isset( $data['billing_phone'] ) ? (string) $data['billing_phone'] : '';
	if ( '' !== $phone && ! preg_match( '/^01[3-9]\d{8}$/', $phone ) && ! $has( 'billing_phone' ) ) {
		$errors->add( 'billing_phone_validation', esc_html( $messages['billing_phone'] ), array( 'id' => 'billing_phone' ) );
	}

	$address = isset( $data['billing_address_1'] ) ? trim( (string) $data['billing_address_1'] ) : '';
	if ( '' !== $address && mb_strlen( $address ) < 6 && ! $has( 'billing_address_1' ) ) {
		$errors->add( 'billing_address_1_validation', esc_html( $messages['billing_address_1'] ), array( 'id' => 'billing_address_1' ) );
	}

	// WooCommerce reports a bad email with its own wording; use the design's.
	if ( $errors->get_error_messages( 'billing_email_validation' ) ) {
		$errors->remove( 'billing_email_validation' );
		$errors->add( 'billing_email_validation', esc_html( $messages['billing_email'] ), array( 'id' => 'billing_email' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'skiff_checkout_validate', 10, 2 );
