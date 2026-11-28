<?php
/**
 * Settings — one page (Settings → Tanveer Traders) where the owner edits
 * everything the site says about the business:
 *
 *   • phone number        • address        • Google Maps search
 *   • business hours      • WhatsApp number + EN/UR product messages
 *
 * The footer, header, JSON-LD schema, Contact page and every WhatsApp button
 * read from these options, so a change here updates the whole site.
 *
 * @package TT_Products
 */

/* ---------------------------------------------------------------------------
 * Business settings (phone / address / map / hours)
 * ------------------------------------------------------------------------ */

/**
 * Default business settings (the real shop details — the owner edits them
 * on Settings → Tanveer Traders).
 *
 * @return array<string, string>
 */
function tt_products_default_business_settings() {
	return array(
		'phone_display'  => '0307-9492059',
		'address'        => '1122, Rescue Office, Defence K Block, Main Ghazi Road, Sector K, DHA Phase 1, Lahore, Pakistan',
		'map_query'      => 'F9FR+5G Lahore, Pakistan',
		'map_embed'      => '',
		'hours'          => 'Monday - Sunday: 12:00 am - 11:59 pm',
		// Trust content is EMPTY on purpose: the home page shows this block
		// only when the owner writes something real here. Never fill it with
		// invented numbers or reviews.
		'trust_facts'    => '',
		'trust_reviews'  => '',
	);
}

/**
 * Saved business settings merged with the defaults.
 *
 * @return array<string, string>
 */
function tt_products_get_settings() {
	$saved = get_option( 'tt_business_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$defaults = tt_products_default_business_settings();
	$out      = array();

	foreach ( $defaults as $key => $default ) {
		$value   = isset( $saved[ $key ] ) ? trim( (string) $saved[ $key ] ) : '';
		$out[ $key ] = ( '' !== $value ) ? $value : $default;
	}

	return $out;
}

/**
 * Display phone number (e.g. 0307-9492059). Settings-driven.
 *
 * @return string
 */
function tt_products_phone_display() {
	$settings = tt_products_get_settings();
	return $settings['phone_display'];
}

/**
 * Business address (Settings → Tanveer Traders).
 *
 * @return string
 */
function tt_products_address() {
	$settings = tt_products_get_settings();
	return apply_filters( 'tt_business_address', $settings['address'] );
}

/**
 * Google Maps search query used by the map iframe (ignored when a full
 * embed URL is saved).
 *
 * @return string
 */
function tt_products_map_query() {
	$settings = tt_products_get_settings();
	return apply_filters( 'tt_map_query', $settings['map_query'] );
}

/**
 * Optional full Google Maps embed URL. When filled in, it replaces the
 * search-query iframe completely.
 *
 * @return string
 */
function tt_products_map_embed() {
	$settings = tt_products_get_settings();
	return isset( $settings['map_embed'] ) ? trim( (string) $settings['map_embed'] ) : '';
}

/**
 * Parse the hours textarea ("Monday - Sunday: 9:00 am - 10:00 pm" per line)
 * into a day-range => hours array.
 *
 * Accepts the formats an owner is likely to paste:
 *   - "Monday - Sunday: 9:00 am - 10:00 pm"  (documented format)
 *   - "Friday: 9 AM - 10 PM"                 (colon after the day)
 *   - "Friday 9 AM–10 PM"                    (no colon at all)
 *
 * @param string $raw Raw textarea value.
 * @return array<string, string>
 */
function tt_products_parse_hours( $raw ) {
	$hours = array();
	$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
	$lines = is_array( $lines ) ? $lines : array();

	foreach ( $lines as $line ) {
		$line  = trim( $line );
		$days  = '';
		$time  = '';

		if ( '' === $line ) {
			continue;
		}

		// 1. Day part followed by ": 9:00 am ..." — split on the colon that
		//    is followed by whitespace (time colons like "9:00" are not).
		if ( preg_match( '/^(.+?)\s*:\s+(.+)$/', $line, $m ) && preg_match( '/\d/', $m[2] ) ) {
			$days = rtrim( trim( $m[1] ), ':' );
			$time = trim( $m[2] );
		}

		// 2. No colon after the day: "Friday 9 AM–10 PM" / "Sunday 11:00 am - 7:00 pm".
		if ( '' === $days && preg_match(
			'/^(.+?)\s*[-–—]?\s*(\d{1,2}(?::\d{2})?\s*[ap]\.?m\.?\s*[-–—]\s*\d{1,2}(?::\d{2})?\s*[ap]\.?m\.?)$/i',
			$line,
			$m
		) ) {
			$days = rtrim( trim( $m[1] ), ': ' );
			$time = trim( $m[2] );
		}

		if ( '' !== $days && '' !== $time ) {
			$hours[ $days ] = $time;
		}
	}

	if ( ! $hours ) {
		$hours = array(
			__( 'Monday - Sunday', 'tt-products' ) => __( '9:00 am - 10:00 pm', 'tt-products' ),
		);
	}

	return $hours;
}

/**
 * Business hours as day-range => "open - close" (settings-driven).
 *
 * @return array<string, string>
 */
function tt_products_business_hours() {
	$settings = tt_products_get_settings();
	$hours    = tt_products_parse_hours( $settings['hours'] );
	return apply_filters( 'tt_business_hours', $hours );
}

/**
 * Trust facts from Settings → Tanveer Traders (one per line).
 *
 * Returns an empty array when the owner has not written anything, so the
 * home page can hide the block instead of inventing proof.
 *
 * @return string[]
 */
function tt_products_trust_facts() {
	$settings = tt_products_get_settings();
	$raw      = isset( $settings['trust_facts'] ) ? (string) $settings['trust_facts'] : '';
	$out      = array();

	foreach ( (array) preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( (string) $line );
		if ( '' !== $line ) {
			$out[] = sanitize_text_field( $line );
		}
	}

	return $out;
}

/**
 * Real customer reviews from Settings → Tanveer Traders.
 *
 * One review per line, written as: Review text — Customer name
 * (an em dash, en dash, pipe or " - " separates the two parts).
 *
 * @return array<int, array{text: string, source: string}>
 */
function tt_products_trust_reviews() {
	$settings = tt_products_get_settings();
	$raw      = isset( $settings['trust_reviews'] ) ? (string) $settings['trust_reviews'] : '';
	$out      = array();

	foreach ( (array) preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( (string) $line );
		if ( '' === $line ) {
			continue;
		}

		$parts = preg_split( '/\s*(?:\x{2014}|\x{2013}|\|)\s*|\s+-\s+/u', $line, 2 );
		$text  = trim( (string) $parts[0] );
		$src   = isset( $parts[1] ) ? trim( (string) $parts[1] ) : '';

		if ( '' !== $text ) {
			$out[] = array(
				'text'   => sanitize_text_field( $text ),
				'source' => sanitize_text_field( $src ),
			);
		}
	}

	return $out;
}

/* ---------------------------------------------------------------------------
 * Hours -> schema.org helpers (LocalBusiness JSON-LD)
 * ------------------------------------------------------------------------ */

/**
 * "9:00 am" / "9 am" / "21:00" -> "09:00" / "09:00" / "21:00".
 *
 * @param string $time Single time value.
 * @return string 24-hour HH:MM, or '' when unparseable.
 */
function tt_products_time_to_24h( $time ) {
	$time = trim( (string) $time );

	if ( preg_match( '/^(\d{1,2})(?::(\d{2}))?\s*([ap])\.?m\.?$/i', $time, $m ) ) {
		$hour   = (int) $m[1];
		$minute = ( isset( $m[2] ) && '' !== $m[2] ) ? $m[2] : '00';
		$mer    = strtolower( $m[3] );

		if ( $hour > 12 || $minute > 59 ) {
			return '';
		}
		if ( 'p' === $mer && 12 !== $hour ) {
			$hour += 12;
		}
		if ( 'a' === $mer && 12 === $hour ) {
			$hour = 0;
		}

		return sprintf( '%02d:%s', $hour, $minute );
	}

	if ( preg_match( '/^(\d{1,2}):(\d{2})$/', $time, $m ) && (int) $m[1] <= 23 && (int) $m[2] <= 59 ) {
		return sprintf( '%02d:%s', (int) $m[1], $m[2] );
	}

	return '';
}

/**
 * Day label -> array of schema.org day names.
 * Handles "Sunday", "Monday - Saturday" and "Monday, Wednesday, Friday".
 *
 * @param string $label Day label from the hours setting.
 * @return array<int, string>
 */
function tt_products_schema_days( $label ) {
	$week = array( 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday' );
	$full = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );

	$label = strtolower( trim( (string) $label ) );
	if ( '' === $label ) {
		return array();
	}

	// Range: "monday - saturday".
	if ( preg_match( '/^([a-z]+)\s*[-–—]\s*([a-z]+)$/', $label, $m ) ) {
		$from = array_search( $m[1], $week, true );
		$to   = array_search( $m[2], $week, true );
		if ( false === $from || false === $to ) {
			return array();
		}
		if ( $to < $from ) {
			$to += 7; // Range wrapping past Sunday (e.g. friday - monday).
		}
		$days = array();
		for ( $i = $from; $i <= $to; $i++ ) {
			$days[] = $full[ $i % 7 ];
		}
		return $days;
	}

	// List: "monday, wednesday".
	if ( false !== strpos( $label, ',' ) ) {
		$days = array();
		foreach ( preg_split( '/\s*,\s*/', $label ) as $one ) {
			$pos = array_search( trim( $one ), $week, true );
			if ( false !== $pos ) {
				$days[] = $full[ $pos ];
			}
		}
		return $days;
	}

	// Single day.
	$pos = array_search( $label, $week, true );
	return ( false === $pos ) ? array() : array( $full[ $pos ] );
}

/**
 * openingHoursSpecification built from the business-hours setting.
 *
 * @return array<int, array<string, mixed>>
 */
function tt_products_hours_schema() {
	$specs = array();

	foreach ( tt_products_business_hours() as $day_label => $time_range ) {
		$days  = tt_products_schema_days( $day_label );
		$parts = preg_split( '/\s*[-–—]\s*/u', (string) $time_range, 2 );

		if ( ! $days || 2 !== count( $parts ) ) {
			continue;
		}

		$opens  = tt_products_time_to_24h( $parts[0] );
		$closes = tt_products_time_to_24h( $parts[1] );

		if ( '' === $opens || '' === $closes ) {
			continue;
		}

		$specs[] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => $days,
			'opens'     => $opens,
			'closes'    => $closes,
		);
	}

	return $specs;
}

/* ---------------------------------------------------------------------------
 * Google Maps embed (settings-driven)
 * ------------------------------------------------------------------------ */

/**
 * Google Maps embed — click-to-load facade.
 *
 * The real Google Maps iframe is heavy (an external origin that can take
 * seconds to respond), so it is NOT printed on load. Instead a light
 * placeholder with a "Load the map" button is shown; the iframe is
 * injected only when the visitor asks for it. Without JavaScript the
 * <noscript> fallback prints the real iframe, so the map is never
 * unreachable.
 *
 * A full embed URL saved in Settings → Tanveer Traders wins; otherwise
 * the iframe is built from the map search query.
 *
 * @return string
 */
function tt_products_map_iframe() {
	$embed = tt_products_map_embed();

	if ( '' !== $embed ) {
		$src = $embed;
	} else {
		$query = rawurlencode( tt_products_map_query() );
		$src   = 'https://maps.google.com/maps?q=' . $query . '&t=&z=14&ie=UTF8&iwloc=&output=embed';
	}

	$title  = __( 'Map to Tanveer Traders', 'tt-products' );
	$html   = '<div class="tt-map tt-map--facade" data-tt-map data-src="' . esc_url( $src ) . '" data-title="' . esc_attr( $title ) . '">';
	$html  .= '<div class="tt-map__facade">';
	$html  .= '<span class="tt-map__pin" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg></span>';
	$html  .= '<button class="tt-btn tt-btn--orange" type="button" data-tt-map-load>'
		. esc_html__( 'Load the map', 'tt-products' ) . '</button>';
	$html  .= '</div>';
	$html .= '<noscript><iframe src="' . esc_url( $src ) . '" loading="lazy" title="' . esc_attr( $title ) . '" '
		. 'style="border:0;width:100%;height:340px" allowfullscreen=""></iframe></noscript>';
	$html .= '</div>';

	// Tiny inline script (no external file): injects the iframe on demand.
	$html .= '<script>(function(){var b=document.currentScript&&document.currentScript.previousElementSibling;'
		. 'if(!b||!b.hasAttribute("data-tt-map"))return;'
		. 'var t=b.querySelector("[data-tt-map-load]");if(!t)return;'
		. 't.addEventListener("click",function(){'
		. 'var f=document.createElement("iframe");'
		. 'f.src=b.getAttribute("data-src");'
		. 'f.title=b.getAttribute("data-title")||"Map";'
		. 'f.loading="lazy";f.setAttribute("allowfullscreen","");'
		. 'f.style.cssText="border:0;width:100%;height:340px;display:block";'
		. 'b.classList.add("is-loaded");b.insertBefore(f,b.firstChild);'
		. '});})();</script>';

	return $html;
}

/**
 * Google Maps link for the shop (map search query from settings, falling
 * back to the address). Used by the "Get directions" link.
 *
 * @return string
 */
function tt_products_map_link() {
	$query = tt_products_map_query();
	if ( '' === trim( (string) $query ) ) {
		$query = tt_products_address();
	}
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( trim( (string) $query ) );
}

/* ---------------------------------------------------------------------------
 * Address parsing (street / locality / region / country for the schema)
 * ------------------------------------------------------------------------ */

/**
 * Split the one-line address setting into schema.org PostalAddress parts:
 * streetAddress, addressLocality, addressRegion, addressCountry.
 *
 * Heuristics (the owner edits one free-text field, so nothing else exists):
 *   - a trailing "Pakistan" (or PK) becomes addressCountry;
 *   - the trailing alphabetic segment is the locality ("Lahore");
 *   - a province name found anywhere (or a known city -> province lookup)
 *     becomes addressRegion;
 *   - everything left over is the street address.
 *
 * @param string $address Full address from settings.
 * @return array{streetAddress:string,addressLocality:string,addressRegion:string,addressCountry:string}
 */
function tt_products_parse_address( $address ) {
	$full   = trim( (string) $address );
	$parts  = array();
	foreach ( explode( ',', $full ) as $part ) {
		$part = trim( $part );
		if ( '' !== $part ) {
			$parts[] = $part;
		}
	}

	$out = array(
		'streetAddress'   => $full,
		'addressLocality' => '',
		'addressRegion'   => '',
		'addressCountry'  => 'PK',
	);

	if ( ! $parts ) {
		return $out;
	}

	// 1. Country: only consumed when the address actually ends with one.
	$country_names = array(
		'pakistan' => 'PK',
		'pk'       => 'PK',
	);
	$last = strtolower( end( $parts ) );
	if ( isset( $country_names[ $last ] ) ) {
		$out['addressCountry'] = $country_names[ $last ];
		array_pop( $parts );
	}

	if ( ! $parts ) {
		$out['streetAddress'] = $full;
		return $out;
	}

	$provinces = array(
		'punjab',
		'sindh',
		'khyber pakhtunkhwa',
		'north-west frontier',
		'balochistan',
		'islamabad capital territory',
		'gilgit-baltistan',
		'azad kashmir',
		'ajk',
	);

	// 2. Locality: the trailing segment that is purely alphabetic ("Lahore").
	$city_lookup = array(
		'lahore'      => 'Punjab',
		'karachi'     => 'Sindh',
		'islamabad'   => 'Islamabad Capital Territory',
		'rawalpindi'  => 'Punjab',
		'faisalabad'  => 'Punjab',
		'multan'      => 'Punjab',
		'peshawar'    => 'Khyber Pakhtunkhwa',
		'quetta'      => 'Balochistan',
		'gujranwala'  => 'Punjab',
		'sialkot'     => 'Punjab',
		'sargodha'    => 'Punjab',
		'bahawalpur'  => 'Punjab',
		'abbottabad'  => 'Khyber Pakhtunkhwa',
		'sukkur'      => 'Sindh',
		'hyderabad'   => 'Sindh',
		'gujrat'      => 'Punjab',
		'jhelum'      => 'Punjab',
		'sahiwal'     => 'Punjab',
		'okara'       => 'Punjab',
		'mirpur'      => 'Azad Kashmir',
		'muzaffarabad'=> 'Azad Kashmir',
		'gilgit'      => 'Gilgit-Baltistan',
		'skardu'      => 'Gilgit-Baltistan',
	);

	$locality = '';
	for ( $i = count( $parts ) - 1; $i >= 0; $i-- ) {
		// A trailing province is the region, not the city.
		if ( in_array( strtolower( $parts[ $i ] ), $provinces, true ) ) {
			continue;
		}
		if ( preg_match( '/^[A-Za-z\s\'-]+$/', $parts[ $i ] ) ) {
			$locality = $parts[ $i ];
			unset( $parts[ $i ] );
			break;
		}
	}

	// Fallback: any segment that names a known city.
	if ( '' === $locality ) {
		foreach ( $parts as $i => $part ) {
			if ( isset( $city_lookup[ strtolower( $part ) ] ) ) {
				$locality = $part;
				unset( $parts[ $i ] );
				break;
			}
		}
	}

	if ( '' !== $locality ) {
		$out['addressLocality'] = $locality;
	}

	// 3. Region: a province named anywhere in the address, else city lookup.
	foreach ( $parts as $i => $part ) {
		if ( in_array( strtolower( $part ), $provinces, true ) ) {
			$out['addressRegion'] = $part;
			unset( $parts[ $i ] ); // Keep it out of the street address too.
			break;
		}
	}
	if ( '' === $out['addressRegion'] && '' !== $locality && isset( $city_lookup[ strtolower( $locality ) ] ) ) {
		$out['addressRegion'] = $city_lookup[ strtolower( $locality ) ];
	}

	// 4. Street address = whatever is left (full address as the safety net).
	$street = implode( ', ', $parts );
	$out['streetAddress'] = ( '' !== $street ) ? $street : $full;

	return $out;
}

/* ---------------------------------------------------------------------------
 * Contact shortcodes — rendered at display time so settings edits propagate
 * ------------------------------------------------------------------------ */

/**
 * [tt_contact] — phone / WhatsApp / hours / address grid.
 *
 * @return string
 */
function tt_products_contact_shortcode() {
	$phone = tt_products_phone_display();
	$tel   = 'tel:' . tt_whatsapp_normalize_number( $phone );

	$html  = '<div class="tt-contact-grid">';
	$html .= '<div class="tt-contact-block"><h3>' . esc_html__( 'Call us', 'tt-products' ) . '</h3>'
		. '<p><a class="tt-phone-link" href="' . esc_url( $tel ) . '">' . esc_html( $phone ) . '</a></p></div>';

	$html .= '<div class="tt-contact-block"><h3>' . esc_html__( 'WhatsApp', 'tt-products' ) . '</h3>'
		. '<p><a class="tt-btn tt-btn--whatsapp" href="' . esc_url( tt_whatsapp_general_link() ) . '" target="_blank" rel="noopener noreferrer">'
		. esc_html__( 'Chat on WhatsApp', 'tt-products' ) . '</a></p></div>';

	$html .= '<div class="tt-contact-block"><h3>' . esc_html__( 'Business hours', 'tt-products' ) . '</h3>'
		. tt_products_hours_html() . '</div>';

	$html .= '<div class="tt-contact-block"><h3>' . esc_html__( 'Address', 'tt-products' ) . '</h3>'
		. '<p>' . esc_html( tt_products_address() ) . '</p>'
		. '<p><a class="tt-link-arrow" href="' . esc_url( tt_products_map_link() ) . '" target="_blank" rel="noopener noreferrer">'
		. esc_html__( 'Get directions', 'tt-products' ) . ' &rarr;</a></p></div>';

	$html .= '</div>';

	return $html;
}
add_shortcode( 'tt_contact', 'tt_products_contact_shortcode' );

/**
 * [tt_map] — heading + Google Map iframe (from settings).
 *
 * @return string
 */
function tt_products_map_shortcode() {
	return '<h2>' . esc_html__( 'Find us on the map', 'tt-products' ) . '</h2>' . tt_products_map_iframe();
}
add_shortcode( 'tt_map', 'tt_products_map_shortcode' );

/**
 * Hours as HTML (used by [tt_contact] and the schema).
 *
 * @return string
 */
function tt_products_hours_html() {
	$rows = '';
	foreach ( tt_products_business_hours() as $day => $hours ) {
		$rows .= '<li><strong>' . esc_html( $day ) . ':</strong> ' . esc_html( $hours ) . '</li>';
	}
	return '<ul class="tt-hours">' . $rows . '</ul>';
}

/* ---------------------------------------------------------------------------
 * Settings page (Settings → Tanveer Traders)
 * ------------------------------------------------------------------------ */

/**
 * Register both option groups (business + WhatsApp) on one screen.
 */
function tt_products_register_settings() {
	register_setting(
		'tt_settings',
		'tt_business_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'tt_products_sanitize_business_settings',
			'default'           => array(),
		)
	);

	register_setting(
		'tt_settings',
		'tt_whatsapp_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'tt_products_sanitize_settings',
			'default'           => array(),
		)
	);

	// Business details.
	add_settings_section(
		'tt_business_main',
		__( 'Business details', 'tt-products' ),
		'tt_products_business_section_text',
		'tt-settings'
	);

	add_settings_field(
		'tt_business_phone',
		__( 'Phone number', 'tt-products' ),
		'tt_products_field_phone_display',
		'tt-settings',
		'tt_business_main'
	);

	add_settings_field(
		'tt_business_address',
		__( 'Address', 'tt-products' ),
		'tt_products_field_address',
		'tt-settings',
		'tt_business_main'
	);

	add_settings_field(
		'tt_business_map',
		__( 'Google Maps search', 'tt-products' ),
		'tt_products_field_map_query',
		'tt-settings',
		'tt_business_main'
	);

	add_settings_field(
		'tt_business_map_embed',
		__( 'Map embed URL (optional)', 'tt-products' ),
		'tt_products_field_map_embed',
		'tt-settings',
		'tt_business_main'
	);

	add_settings_field(
		'tt_business_hours',
		__( 'Business hours', 'tt-products' ),
		'tt_products_field_hours',
		'tt-settings',
		'tt_business_main'
	);

	// Trust: real facts / real reviews, shown on the home page only when filled in.
	add_settings_section(
		'tt_trust_main',
		__( 'Trust section on the home page (optional)', 'tt-products' ),
		'tt_products_trust_section_text',
		'tt-settings'
	);

	add_settings_field(
		'tt_trust_facts',
		__( 'Proof points (one per line)', 'tt-products' ),
		'tt_products_field_trust_facts',
		'tt-settings',
		'tt_trust_main'
	);

	add_settings_field(
		'tt_trust_reviews',
		__( 'Customer reviews (one per line)', 'tt-products' ),
		'tt_products_field_trust_reviews',
		'tt-settings',
		'tt_trust_main'
	);

	// WhatsApp.
	add_settings_section(
		'tt_whatsapp_main',
		__( 'WhatsApp settings', 'tt-products' ),
		'tt_products_whatsapp_section_text',
		'tt-settings'
	);

	add_settings_field(
		'tt_whatsapp_number',
		__( 'WhatsApp number', 'tt-products' ),
		'tt_products_field_number',
		'tt-settings',
		'tt_whatsapp_main'
	);

	add_settings_field(
		'tt_whatsapp_message',
		__( 'Product message (English)', 'tt-products' ),
		'tt_products_field_message',
		'tt-settings',
		'tt_whatsapp_main'
	);

	add_settings_field(
		'tt_whatsapp_message_ur',
		__( 'Product message (Urdu)', 'tt-products' ),
		'tt_products_field_message_ur',
		'tt-settings',
		'tt_whatsapp_main'
	);
}
add_action( 'admin_init', 'tt_products_register_settings' );

/**
 * Add the Settings → Tanveer Traders menu entry.
 */
function tt_products_settings_menu() {
	add_options_page(
		__( 'Tanveer Traders', 'tt-products' ),
		__( 'Tanveer Traders', 'tt-products' ),
		'manage_options',
		'tt-settings',
		'tt_products_render_settings_page'
	);
}
add_action( 'admin_menu', 'tt_products_settings_menu' );

/**
 * The settings screen itself.
 */
function tt_products_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Tanveer Traders - site settings', 'tt-products' ); ?></h1>

		<p><?php esc_html_e( 'Everything the website shows about your business comes from this page: the phone number in the header and footer, the address and map on the Contact page and home page, the business hours, and the WhatsApp number and messages. Change a value, press Save Changes, and the whole site updates at once.', 'tt-products' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'tt_settings' ); ?>
			<?php do_settings_sections( 'tt-settings' ); ?>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Business section intro.
 */
function tt_products_business_section_text() {
	echo '<p>' . esc_html__( 'Used in the header, footer, Contact page, home page and the Google search schema.', 'tt-products' ) . '</p>';
}

/**
 * WhatsApp section intro.
 */
function tt_products_whatsapp_section_text() {
	echo '<p>' . esc_html__( 'These messages are sent when someone taps a WhatsApp button on a product. The product name and link are added automatically.', 'tt-products' ) . '</p>';
}

/**
 * Phone field.
 */
function tt_products_field_phone_display() {
	$settings = tt_products_get_settings();
	printf(
		'<input type="text" name="tt_business_settings[phone_display]" value="%s" class="regular-text" placeholder="0307-9492059" />',
		esc_attr( $settings['phone_display'] )
	);
	echo '<p class="description">' . esc_html__( 'Shown in the header, footer and schema. Enter it exactly as customers should read it, e.g. 0307-9492059.', 'tt-products' ) . '</p>';
}

/**
 * Address field.
 */
function tt_products_field_address() {
	$settings = tt_products_get_settings();
	printf(
		'<input type="text" name="tt_business_settings[address]" value="%s" class="large-text" />',
		esc_attr( $settings['address'] )
	);
	echo '<p class="description">' . esc_html__( 'Shown on the Contact page, the home page and in the Google search schema.', 'tt-products' ) . '</p>';
}

/**
 * Map query field.
 */
function tt_products_field_map_query() {
	$settings = tt_products_get_settings();
	printf(
		'<input type="text" name="tt_business_settings[map_query]" value="%s" class="large-text" placeholder="F9FR+5G Lahore, Pakistan" />',
		esc_attr( $settings['map_query'] )
	);
	echo '<p class="description">' . esc_html__( 'What the Google Map should find — a place code, street, area or city. The map updates as soon as you save.', 'tt-products' ) . '</p>';
}

/**
 * Optional full embed URL (overrides the search query).
 */
function tt_products_field_map_embed() {
	$settings = tt_products_get_settings();
	printf(
		'<input type="url" name="tt_business_settings[map_embed]" value="%s" class="large-text" placeholder="https://www.google.com/maps/embed?pb=..." />',
		esc_attr( $settings['map_embed'] )
	);
	echo '<p class="description">' . esc_html__( 'Optional. In Google Maps: Share → Embed a copy → copy the whole URL (or the src of the iframe) and paste it here. When this field is filled in, the map is taken from it exactly and the search above is ignored. Leave empty to use the search.', 'tt-products' ) . '</p>';
}

/**
 * Business hours field.
 */
function tt_products_field_hours() {
	$settings = tt_products_get_settings();
	printf(
		'<textarea name="tt_business_settings[hours]" rows="5" class="large-text code">%s</textarea>',
		esc_textarea( $settings['hours'] )
	);
	echo '<p class="description">' . esc_html__( 'One period per line, in the format: Day - Day: open - close. Example:', 'tt-products' )
		. '</p><p class="description"><code>Monday - Sunday: 9:00 am - 10:00 pm</code></p>';
}

/**
 * Trust section intro.
 */
function tt_products_trust_section_text() {
	echo '<p>' . esc_html__( 'Optional. The home page shows this block only when something is written here — the website never invents numbers, statistics or reviews. Leave both fields empty to keep the block hidden.', 'tt-products' ) . '</p>';
}

/**
 * Proof points field (real, verifiable facts).
 */
function tt_products_field_trust_facts() {
	$settings = tt_products_get_settings();
	printf(
		'<textarea name="tt_business_settings[trust_facts]" rows="4" class="large-text">%s</textarea>',
		esc_textarea( isset( $settings['trust_facts'] ) ? $settings['trust_facts'] : '' )
	);
	echo '<p class="description">' . esc_html__( 'One fact per line, and only facts you can prove — for example how long you have been in business, which brands you are authorised for, or the warranty you give on fitted parts.', 'tt-products' ) . '</p>';
}

/**
 * Customer reviews field (only reviews actually received).
 */
function tt_products_field_trust_reviews() {
	$settings = tt_products_get_settings();
	printf(
		'<textarea name="tt_business_settings[trust_reviews]" rows="4" class="large-text">%s</textarea>',
		esc_textarea( isset( $settings['trust_reviews'] ) ? $settings['trust_reviews'] : '' )
	);
	echo '<p class="description">' . esc_html__( 'One review per line, written as: Review text — Customer name (an em dash separates the two). Paste only reviews customers have really given you.', 'tt-products' ) . '</p>';
}

/**
 * WhatsApp number field.
 */
function tt_products_field_number() {
	$settings = tt_whatsapp_settings();
	printf(
		'<input type="text" name="tt_whatsapp_settings[number]" value="%s" class="regular-text" placeholder="923079492059" />',
		esc_attr( $settings['number'] )
	);
	echo '<p class="description">' . esc_html__( 'Include the country code, e.g. 923079492059. Local format (0307-9492059) is fixed automatically.', 'tt-products' ) . '</p>';
}

/**
 * English product message field.
 */
function tt_products_field_message() {
	$settings = tt_whatsapp_settings();
	printf(
		'<textarea name="tt_whatsapp_settings[message]" rows="3" class="large-text">%s</textarea>',
		esc_textarea( $settings['message'] )
	);
}

/**
 * Urdu product message field.
 */
function tt_products_field_message_ur() {
	$settings = tt_whatsapp_settings();
	printf(
		'<textarea name="tt_whatsapp_settings[message_ur]" rows="3" class="large-text" dir="rtl">%s</textarea>',
		esc_textarea( $settings['message_ur'] )
	);
	echo '<p class="description">' . esc_html__( 'Shown on Urdu pages. Leave as-is if you are not sure.', 'tt-products' ) . '</p>';
}

/**
 * Sanitize the business settings.
 *
 * @param array $input Raw input.
 * @return array
 */
function tt_products_sanitize_business_settings( $input ) {
	$input    = (array) $input;
	$defaults = tt_products_default_business_settings();
	$out      = array();

	$out['phone_display'] = isset( $input['phone_display'] )
		? sanitize_text_field( wp_unslash( $input['phone_display'] ) )
		: $defaults['phone_display'];

	$out['address'] = isset( $input['address'] )
		? sanitize_text_field( wp_unslash( $input['address'] ) )
		: $defaults['address'];

	$out['map_query'] = isset( $input['map_query'] )
		? sanitize_text_field( wp_unslash( $input['map_query'] ) )
		: $defaults['map_query'];

	$out['map_embed'] = isset( $input['map_embed'] )
		? esc_url_raw( wp_unslash( $input['map_embed'] ), array( 'http', 'https' ) )
		: '';

	$out['hours'] = isset( $input['hours'] )
		? sanitize_textarea_field( wp_unslash( $input['hours'] ) )
		: $defaults['hours'];

	// Trust content: empty unless the owner writes something real.
	$out['trust_facts'] = isset( $input['trust_facts'] )
		? sanitize_textarea_field( wp_unslash( $input['trust_facts'] ) )
		: '';

	$out['trust_reviews'] = isset( $input['trust_reviews'] )
		? sanitize_textarea_field( wp_unslash( $input['trust_reviews'] ) )
		: '';

	return $out;
}

/**
 * Sanitize the WhatsApp settings (number + EN/UR messages).
 *
 * @param array $input Raw input.
 * @return array
 */
function tt_products_sanitize_settings( $input ) {
	$input = (array) $input;
	$out   = array();

	$out['number'] = isset( $input['number'] ) ? sanitize_text_field( wp_unslash( $input['number'] ) ) : '923079492059';

	$out['message'] = isset( $input['message'] )
		? sanitize_textarea_field( wp_unslash( $input['message'] ) )
		: tt_whatsapp_default_messages()['en'];

	$out['message_ur'] = isset( $input['message_ur'] )
		? sanitize_textarea_field( wp_unslash( $input['message_ur'] ) )
		: tt_whatsapp_default_messages()['ur'];

	return $out;
}
