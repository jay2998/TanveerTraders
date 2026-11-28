<?php
/**
 * WhatsApp: link builder, settings page, floating button.
 *
 * @package TT_Products
 */

/**
 * Current language code ('en' or 'ur').
 * Uses the theme helper when available, then Polylang, then the switcher cookie.
 *
 * @return string
 */
function tt_products_current_lang() {
	if ( function_exists( 'tanveer_traders_is_urdu' ) ) {
		return tanveer_traders_is_urdu() ? 'ur' : 'en';
	}

	if ( function_exists( 'pll_current_language' ) ) {
		$code = pll_current_language( 'slug' );
		if ( $code ) {
			return $code;
		}
	}

	if ( defined( 'ICL_LANGUAGE_CODE' ) && ICL_LANGUAGE_CODE ) {
		return ICL_LANGUAGE_CODE;
	}

	if ( isset( $_GET['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- language switch, not an action.
		$code = sanitize_key( wp_unslash( $_GET['lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $code, array( 'en', 'ur' ), true ) ) {
			return $code;
		}
	}

	if ( isset( $_COOKIE['tt_lang'] ) ) {
		$code = sanitize_key( wp_unslash( $_COOKIE['tt_lang'] ) );
		if ( in_array( $code, array( 'en', 'ur' ), true ) ) {
			return $code;
		}
	}

	$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
	return ( 0 === strpos( (string) $locale, 'ur' ) ) ? 'ur' : 'en';
}

/**
 * Default WhatsApp messages.
 *
 * @return array<string, string>
 */
function tt_whatsapp_default_messages() {
	return array(
		'en' => 'Hello Tanveer Traders, I am interested in this product. Please share its price and availability.',
		'ur' => 'ہیلو تنویر ٹریڈرز، میں اس پروڈکٹ میں دلچسپی رکھتا ہوں۔ براہ کرم اس کی قیمت اور دستیابی بتا دیں۔',
	);
}

/**
 * Default general (non-product) messages.
 *
 * @return array<string, string>
 */
function tt_whatsapp_default_general_messages() {
	return array(
		'en' => 'Hello Tanveer Traders, I would like to know about your products and repair services.',
		'ur' => 'ہیلو تنویر ٹریڈرز، میں آپ کی مصنوعات اور مرمت کی خدمات کے بارے میں جاننا چاہتا ہوں۔',
	);
}

/**
 * Saved settings (merged with defaults).
 *
 * @return array{number:string,message:string,message_ur:string}
 */
function tt_whatsapp_settings() {
	$saved = get_option( 'tt_whatsapp_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$defaults = tt_whatsapp_default_messages();

	return array(
		'number'     => isset( $saved['number'] ) && '' !== $saved['number'] ? (string) $saved['number'] : '923079492059',
		'message'    => isset( $saved['message'] ) && '' !== $saved['message'] ? (string) $saved['message'] : $defaults['en'],
		'message_ur' => isset( $saved['message_ur'] ) && '' !== $saved['message_ur'] ? (string) $saved['message_ur'] : $defaults['ur'],
	);
}

/**
 * Normalise a number to the international format WhatsApp needs (923079492059).
 *
 * @param string $number Raw number from settings.
 * @return string
 */
function tt_whatsapp_normalize_number( $number ) {
	$digits = preg_replace( '/[^0-9]/', '', (string) $number );

	if ( '' === $digits ) {
		return '923079492059';
	}
	if ( 0 === strpos( $digits, '00' ) ) {
		$digits = substr( $digits, 2 );
	} elseif ( 0 === strpos( $digits, '0' ) ) {
		// Local format 0307... -> 92307...
		$digits = '92' . substr( $digits, 1 );
	} elseif ( 11 === strlen( $digits ) && 0 === strpos( $digits, '3' ) ) {
		$digits = '92' . $digits;
	}

	return $digits;
}

/**
 * The WhatsApp number in wa.me format.
 *
 * @return string
 */
function tt_whatsapp_number() {
	$settings = tt_whatsapp_settings();
	return tt_whatsapp_normalize_number( $settings['number'] );
}

/**
 * Build a wa.me link.
 *
 * @param string $message Plain text message (will be URL encoded).
 * @return string
 */
function tt_whatsapp_build_link( $message ) {
	return 'https://wa.me/' . tt_whatsapp_number() . '?text=' . rawurlencode( $message );
}

/**
 * WhatsApp link for one product: message + product name + permalink.
 *
 * @param int $post_id Product ID. Defaults to the current post.
 * @return string
 */
function tt_whatsapp_link( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$post    = get_post( $post_id );

	if ( ! $post ) {
		return tt_whatsapp_general_link();
	}

	$settings = tt_whatsapp_settings();
	$lang     = tt_products_current_lang();
	$message  = ( 'ur' === $lang ) ? $settings['message_ur'] : $settings['message'];

	$full = $message . "\n\n" . get_the_title( $post ) . "\n" . get_permalink( $post );

	return tt_whatsapp_build_link( $full );
}

/**
 * Generic WhatsApp link (floating button, "ask us" buttons).
 *
 * @return string
 */
function tt_whatsapp_general_link() {
	$settings = tt_whatsapp_settings();
	$defaults = tt_whatsapp_default_general_messages();
	$lang     = tt_products_current_lang();
	$message  = ( 'ur' === $lang )
		? ( isset( $settings['message_ur_general'] ) ? $settings['message_ur_general'] : $defaults['ur'] )
		: $defaults['en'];

	return tt_whatsapp_build_link( $message );
}

/* ---------------------------------------------------------------------------
 * Settings (number + messages + business details) live in inc/settings.php
 * under Settings -> Tanveer Traders.
 * ------------------------------------------------------------------------ */

/* ---------------------------------------------------------------------------
 * Floating button (fixed, green, pulse, RTL aware)
 * ------------------------------------------------------------------------ */

/**
 * Enqueue the floating button stylesheet.
 */
function tt_products_enqueue_float() {
	wp_enqueue_style(
		'tt-whatsapp-float',
		TT_PRODUCTS_URL . 'assets/whatsapp-float.css',
		array(),
		TT_PRODUCTS_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'tt_products_enqueue_float' );

/**
 * Print the floating button before </body>.
 */
function tt_products_float_button() {
	$label = ( 'ur' === tt_products_current_lang() )
		? 'واٹس ایپ پر رابطہ کریں'
		: 'Chat on WhatsApp';

	printf(
		'<a class="tt-float-wa" href="%s" target="_blank" rel="noopener noreferrer" aria-label="%s">'
		. '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" width="28" height="28" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3.1.8.8-3-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.6-6.1c-.3-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1-.2.3-.6.8-.8 1-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.4-3c-.3-.4 0-.6.1-.8l.4-.5c.1-.2.1-.3.2-.5s0-.4 0-.5c-.1-.1-.6-1.4-.8-1.9-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.6-.3z"/></svg>'
		. '<span class="tt-float-wa__tip">%s</span>'
		. '</a>',
		esc_url( tt_whatsapp_general_link() ),
		esc_attr( $label ),
		esc_html( $label )
	);
}
add_action( 'wp_footer', 'tt_products_float_button', 5 );

/* ---------------------------------------------------------------------------
 * [tt_book_service service="..."] button (used on the Repairing Services page)
 * ------------------------------------------------------------------------ */

/**
 * Book-a-service WhatsApp button. Language aware.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function tt_products_book_service_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'service' => __( 'a repair service', 'tt-products' ),
		),
		$atts,
		'tt_book_service'
	);

	$service = sanitize_text_field( $atts['service'] );
	$lang    = tt_products_current_lang();

	if ( 'ur' === $lang ) {
		$message = sprintf(
			/* translators: %s: service name. */
			__( 'ہیلو تنویر ٹریڈرز، میں %s کی سروس بک کرنا چاہتا ہوں۔ براہ کرم وقت اور چارجز بتائیں۔', 'tt-products' ),
			$service
		);
		$label   = __( 'سروس بک کریں', 'tt-products' );
	} else {
		$message = sprintf(
			/* translators: %s: service name. */
			__( 'Hello Tanveer Traders, I would like to book a service: %s. Please share the timing and charges.', 'tt-products' ),
			$service
		);
		$label   = __( 'Book Service', 'tt-products' );
	}

	return sprintf(
		'<a class="tt-btn tt-btn--whatsapp" href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
		esc_url( tt_whatsapp_build_link( $message ) ),
		esc_html( $label )
	);
}
add_shortcode( 'tt_book_service', 'tt_products_book_service_shortcode' );
