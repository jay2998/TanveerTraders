<?php
/**
 * Tanveer Traders functions and definitions.
 *
 * Lightweight theme bootstrap: theme supports, menus, styles, the EN/URD
 * language switcher (plugin-aware, with a self-contained fallback) and small
 * template helpers. No jQuery, no external frameworks.
 *
 * @package Tanveer_Traders
 */

if ( ! defined( 'TANVEER_TRADERS' ) ) {
	define( 'TANVEER_TRADERS', 'tanveer-traders' );
}

if ( ! defined( 'TT_VERSION' ) ) {
	define( 'TT_VERSION', '1.0.0' );
}

/* ---------------------------------------------------------------------------
 * Theme activation defaults (brand + tagline)
 * ------------------------------------------------------------------------ */

function tanveer_traders_activate() {
	$name = trim( (string) get_option( 'blogname' ) );
	$desc = trim( (string) get_option( 'blogdescription' ) );

	if ( '' === $name ) {
		update_option( 'blogname', 'TANVEER TRADERS' );
	}

	if ( '' === $desc || 'Just another WordPress site' === $desc ) {
		update_option( 'blogdescription', 'AC • Refrigeration • Electrical • Home Appliance Spare Parts & Repairing Services' );
	}
}
add_action( 'after_switch_theme', 'tanveer_traders_activate' );

/* ---------------------------------------------------------------------------
 * Theme setup
 * ------------------------------------------------------------------------ */

function tanveer_traders_setup() {
	load_theme_textdomain( 'tanveer-traders', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'custom-background', array( 'default-color' => 'f4f7fc' ) );

	// Core sitemap: /wp-sitemap.xml (WP 5.5+).
	add_theme_support( 'xml-sitemap' );

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 300,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Product templates are provided by TT Products (archive-product.php,
	// single-product.php, taxonomy-product_cat.php). Do NOT add WooCommerce
	// support: WooCommerce is not used on this site and would conflict with
	// the TT Products catalogue.

	register_nav_menus(
		array(
			'primary' => __( 'Primary Menu', 'tanveer-traders' ),
			'footer'  => __( 'Footer Menu', 'tanveer-traders' ),
		)
	);

	add_image_size( 'tanveer-traders-card', 640, 360, true );
}
add_action( 'after_setup_theme', 'tanveer_traders_setup' );

/* ---------------------------------------------------------------------------
 * Bundled translations
 * ------------------------------------------------------------------------ */

/**
 * Load the theme's bundled .mo files.
 *
 * load_theme_textdomain() only looks for {locale}.mo (e.g. ur.mo), but the
 * bundled files are named tanveer-traders-{locale}.mo, so they are loaded
 * explicitly. Runs on init (after Polylang has set the request language) and
 * re-runs whenever the locale changes.
 *
 * @param string $locale Locale to load (defaults to the current one).
 * @return bool True when a file was loaded for this locale.
 */
function tanveer_traders_load_bundled_translations( $locale = '' ) {
	static $loaded_locale = '';

	$locale = $locale ? $locale : ( function_exists( 'determine_locale' ) ? determine_locale() : get_locale() );

	if ( $loaded_locale === $locale ) {
		return false;
	}

	$loaded_locale = $locale;

	$dir        = get_template_directory() . '/languages';
	$candidates = array( $locale );

	// ur_PK -> also try ur, so the bundled file is found either way.
	if ( false !== strpos( $locale, '_' ) ) {
		$candidates[] = substr( $locale, 0, strpos( $locale, '_' ) );
	}

	foreach ( array_unique( $candidates ) as $code ) {
		$file = $dir . '/tanveer-traders-' . strtolower( $code ) . '.mo';
		if ( file_exists( $file ) ) {
			return (bool) load_textdomain( 'tanveer-traders', $file );
		}
	}

	// No bundled file for this locale (e.g. en) — drop any stale translation.
	if ( function_exists( 'unload_textdomain' ) ) {
		unload_textdomain( 'tanveer-traders' );
	}

	return false;
}
add_action( 'init', 'tanveer_traders_load_bundled_translations', 5 );

/**
 * Reload translations when the locale switches mid-request (Polylang).
 *
 * @param string $locale New locale.
 */
function tanveer_traders_switch_locale( $locale ) {
	tanveer_traders_load_bundled_translations( $locale );
}
add_action( 'change_locale', 'tanveer_traders_switch_locale', 10, 1 );

/**
 * Register a single footer widget area.
 */
function tanveer_traders_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Footer Widgets', 'tanveer-traders' ),
			'id'            => 'footer-1',
			'description'   => __( 'Shown in the footer when active.', 'tanveer-traders' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'tanveer_traders_widgets_init' );

/* ---------------------------------------------------------------------------
 * Scripts & styles
 * ------------------------------------------------------------------------ */

function tanveer_traders_enqueue_scripts() {
	// filemtime versioning: every CSS upload gets a fresh ?ver= so browsers
	// can never serve a stale stylesheet after a deploy.
	$style_path = get_stylesheet_directory() . '/style.css';
	$style_ver  = TT_VERSION;
	if ( file_exists( $style_path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file stat.
		$style_ver = (string) filemtime( $style_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file stat.
	}
	wp_enqueue_style( 'tanveer-traders-style', get_stylesheet_uri(), array(), $style_ver );

	// Physical-property overrides in RTL locales (and on Urdu pages, which are
	// RTL even when the site locale itself is left-to-right).
	if ( is_rtl() || tanveer_traders_is_urdu() ) {
		$rtl_path = get_template_directory() . '/rtl.css';
		$rtl_ver  = TT_VERSION;
		if ( file_exists( $rtl_path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file stat.
			$rtl_ver = (string) filemtime( $rtl_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file stat.
		}
		wp_enqueue_style(
			'tanveer-traders-rtl',
			get_template_directory_uri() . '/rtl.css',
			array( 'tanveer-traders-style' ),
			$rtl_ver
		);
	}

	// Noto Nastaliq Urdu is fetched only when the current page is Urdu.
	if ( tanveer_traders_is_urdu() ) {
		wp_enqueue_style(
			'tanveer-traders-urdu-font',
			'https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400..700&display=swap',
			array(),
			null
		);
	}
}
add_action( 'wp_enqueue_scripts', 'tanveer_traders_enqueue_scripts' );

/**
 * Preconnect to the Google Fonts CDN, again only for Urdu pages.
 */
function tanveer_traders_resource_hints( $hints, $relation ) {
	if ( 'preconnect' === $relation && tanveer_traders_is_urdu() ) {
		$hints[] = 'https://fonts.gstatic.com';
	}
	return $hints;
}
add_filter( 'wp_resource_hints', 'tanveer_traders_resource_hints', 10, 2 );

/* ---------------------------------------------------------------------------
 * Language handling (Polylang / WPML aware, self-contained fallback)
 *
 * Fallback behaviour: ?lang=en | ?lang=ur is stored in a 30-day cookie, the
 * locale, <html lang/dir>, body class and font loading all follow it.
 * ------------------------------------------------------------------------ */

/**
 * Language explicitly requested for this request: ?lang= first, then the
 * cookie set by a previous switch.
 *
 * Reads superglobals only — never determine_locale(), get_locale() or
 * get_user_locale() — so it is always safe to call from the locale filter.
 *
 * @return string|null 'en', 'ur', or null when nothing was requested.
 */
function tanveer_traders_requested_lang() {
	// Explicit request: ?lang=ur / ?lang=en.
	if ( isset( $_GET['lang'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- language switch, not an action.
		$code = sanitize_key( wp_unslash( $_GET['lang'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $code, array( 'en', 'ur' ), true ) ) {
			return $code;
		}
	}

	// Cookie set by a previous switch.
	if ( isset( $_COOKIE['tt_lang'] ) ) {
		$code = sanitize_key( wp_unslash( $_COOKIE['tt_lang'] ) );
		if ( in_array( $code, array( 'en', 'ur' ), true ) ) {
			return $code;
		}
	}

	return null;
}

/**
 * Currently displayed language code ('en' or 'ur').
 *
 * Resolution order: Polylang → WPML → ?lang=/cookie → site locale.
 * The site locale is a LAST resort only, and a static re-entrancy guard
 * guarantees this function can never recurse through determine_locale()
 * (e.g. when a locale filter somewhere reaches back into language code).
 *
 * @return string 'en' or 'ur'.
 */
function tanveer_traders_get_lang() {
	static $cached    = null;
	static $resolving = false;

	// Already resolved this request — return the cached answer.
	if ( null !== $cached ) {
		return $cached;
	}

	// Re-entrancy guard: called again while we are still resolving (the
	// locale filter chain looping back) — never recurse, fail to 'en'.
	if ( $resolving ) {
		return 'en';
	}

	$resolving = true;

	try {
		$code = null;

		// Polylang.
		if ( function_exists( 'pll_current_language' ) ) {
			$pll = pll_current_language( 'slug' );
			if ( $pll ) {
				$code = $pll;
			}
		}

		// WPML.
		if ( null === $code && defined( 'ICL_LANGUAGE_CODE' ) && ICL_LANGUAGE_CODE ) {
			$code = ICL_LANGUAGE_CODE;
		}

		// Explicit request (?lang= / cookie) — no locale functions involved.
		if ( null === $code ) {
			$code = tanveer_traders_requested_lang();
		}

		// Last resort: the site locale. Safe here — the guard above stops
		// any re-entry, and tanveer_traders_locale_filter() never calls us.
		if ( null === $code ) {
			$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
			$code   = ( 0 === strpos( (string) $locale, 'ur' ) ) ? 'ur' : 'en';
		}
	} finally {
		$resolving = false;
	}

	$cached = in_array( $code, array( 'en', 'ur' ), true ) ? $code : 'en';

	return $cached;
}

/**
 * Is the current page an Urdu page?
 *
 * @return bool
 */
function tanveer_traders_is_urdu() {
	return 'ur' === tanveer_traders_get_lang();
}

/**
 * Persist ?lang= in a cookie so later requests stay on the chosen language.
 */
function tanveer_traders_set_lang_cookie() {
	if ( is_admin() || ! isset( $_GET['lang'] ) ) {
		return;
	}

	$code = sanitize_key( wp_unslash( $_GET['lang'] ) );
	if ( ! in_array( $code, array( 'en', 'ur' ), true ) ) {
		return;
	}

	if ( ! headers_sent() ) {
		$path   = defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/';
		$domain = defined( 'COOKIEDOMAIN' ) && COOKIEDOMAIN ? COOKIEDOMAIN : '';
		setcookie( 'tt_lang', $code, time() + MONTH_IN_SECONDS, $path, $domain, is_ssl(), true );
	}

	$_COOKIE['tt_lang'] = $code;
}
add_action( 'init', 'tanveer_traders_set_lang_cookie' );

/**
 * Force the locale to follow an explicit ?lang= / cookie request when no
 * translation plugin is in charge.
 *
 * SAFETY: this runs inside get_locale()/determine_locale(), so it must only
 * use tanveer_traders_requested_lang() (superglobal reads) and Polylang.
 * It must NEVER call tanveer_traders_is_urdu() / tanveer_traders_get_lang():
 * those reach determine_locale() -> get_locale() -> this filter again,
 * which is an infinite recursion.
 */
function tanveer_traders_locale_filter( $locale ) {
	// Polylang or WPML owns the locale — stay out of the way.
	if ( function_exists( 'pll_current_language' ) || ( defined( 'ICL_LANGUAGE_CODE' ) && ICL_LANGUAGE_CODE ) ) {
		return $locale;
	}
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $locale;
	}

	$lang = tanveer_traders_requested_lang();

	// Only an explicit Urdu request overrides the site locale; 'en' or no
	// request keeps whatever locale WordPress determined.
	return ( 'ur' === $lang ) ? 'ur' : $locale;
}
add_filter( 'locale', 'tanveer_traders_locale_filter' );

/**
 * Force lang="ur" dir="rtl" on Urdu pages when no translation plugin is active.
 */
function tanveer_traders_language_attributes( $output ) {
	if ( function_exists( 'pll_current_language' ) ) {
		return $output;
	}
	if ( ! tanveer_traders_is_urdu() ) {
		return $output;
	}

	$output = preg_replace( '/lang="[^"]*"/', 'lang="ur"', $output, 1 );
	if ( false !== strpos( $output, 'dir="' ) ) {
		$output = preg_replace( '/dir="[^"]*"/', 'dir="rtl"', $output, 1 );
	} else {
		$output .= ' dir="rtl"';
	}

	return $output;
}
add_filter( 'language_attributes', 'tanveer_traders_language_attributes' );

/**
 * Mark the body with the active language for CSS hooks.
 */
function tanveer_traders_body_classes( $classes ) {
	$classes[] = tanveer_traders_is_urdu() ? 'tt-lang-ur' : 'tt-lang-en';
	return $classes;
}
add_filter( 'body_class', 'tanveer_traders_body_classes' );

/**
 * Build the URL that switches the site to $lang.
 *
 * @param string $lang Language code.
 * @return string
 */
function tanveer_traders_lang_url( $lang ) {
	// Polylang.
	if ( function_exists( 'pll_home_url' ) ) {
		return pll_home_url( $lang );
	}

	// WPML.
	if ( function_exists( 'icl_get_languages' ) ) {
		$langs = icl_get_languages( 'skip_missing=0' );
		if ( is_array( $langs ) ) {
			foreach ( $langs as $item ) {
				if ( isset( $item['language_code'], $item['url'] ) && $lang === $item['language_code'] ) {
					return $item['url'];
				}
			}
		}
	}

	// Fallback: keep the current request and swap ?lang=.
	$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	if ( is_admin() || ! is_string( $request ) ) {
		$request = '/';
	}

	return add_query_arg( 'lang', $lang, home_url( $request ) );
}

/**
 * EN / اردو switcher markup (rendered in the header top bar).
 */
function tanveer_traders_language_switcher() {
	$current = tanveer_traders_get_lang();
	$items   = array(
		'en' => 'English',
		'ur' => 'اردو',
	);

	echo '<nav class="tt-lang" aria-label="' . esc_attr__( 'Language', 'tanveer-traders' ) . '">';
	foreach ( $items as $code => $label ) {
		$active = ( $current === $code );
		printf(
			'<a class="tt-lang__link%s" href="%s" hreflang="%s" lang="%s"%s>%s</a>',
			$active ? ' is-active' : '',
			esc_url( tanveer_traders_lang_url( $code ) ),
			esc_attr( $code ),
			esc_attr( $code ),
			$active ? ' aria-current="true"' : '',
			esc_html( $label )
		);
	}
	echo '</nav>';
}

/* ---------------------------------------------------------------------------
 * Brand helpers
 * ------------------------------------------------------------------------ */

/**
 * Site tagline with the brand fallback.
 *
 * @return string
 */
function tanveer_traders_tagline() {
	$tagline = trim( (string) get_bloginfo( 'description' ) );
	if ( '' === $tagline ) {
		$tagline = 'AC • Refrigeration • Electrical • Home Appliance Spare Parts & Repairing Services';
	}
	return $tagline;
}

/**
 * Display phone number — read from Settings → Tanveer Traders when the
 * plugin is active (falls back to the option, then the default).
 *
 * @return string
 */
function tanveer_traders_phone_display() {
	if ( function_exists( 'tt_products_phone_display' ) ) {
		return tt_products_phone_display();
	}

	$saved = get_option( 'tt_business_settings', array() );
	if ( is_array( $saved ) && isset( $saved['phone_display'] ) && '' !== trim( (string) $saved['phone_display'] ) ) {
		return (string) $saved['phone_display'];
	}

	return '0307-9492059';
}

/**
 * tel: link built from the display number (0307-9492059 -> +923079492059).
 *
 * @return string
 */
function tanveer_traders_phone_href() {
	$display = tanveer_traders_phone_display();

	if ( function_exists( 'tt_whatsapp_normalize_number' ) ) {
		return 'tel:+' . tt_whatsapp_normalize_number( $display );
	}

	$digits = preg_replace( '/[^0-9]/', '', $display );
	if ( '' === $digits ) {
		return 'tel:+923079492059';
	}
	if ( 0 === strpos( $digits, '0' ) ) {
		$digits = '92' . substr( $digits, 1 );
	} elseif ( 11 === strlen( $digits ) && 0 === strpos( $digits, '3' ) ) {
		$digits = '92' . $digits;
	}

	return 'tel:+' . $digits;
}

/**
 * WhatsApp deep link — number read from Settings → Tanveer Traders.
 *
 * @return string
 */
function tanveer_traders_whatsapp_href() {
	if ( function_exists( 'tt_whatsapp_number' ) ) {
		return 'https://wa.me/' . tt_whatsapp_number();
	}

	$saved = get_option( 'tt_whatsapp_settings', array() );
	if ( is_array( $saved ) && ! empty( $saved['number'] ) ) {
		$digits = preg_replace( '/[^0-9]/', '', (string) $saved['number'] );
		if ( '' !== $digits ) {
			return 'https://wa.me/' . $digits;
		}
	}

	return 'https://wa.me/923079492059';
}

/* ---------------------------------------------------------------------------
 * Customizer (hero background photo) + visual helpers
 * ------------------------------------------------------------------------ */

/**
 * Register the Home page Customizer section (hero background photo).
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function tanveer_traders_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'tanveer_traders_home',
		array(
			'title'       => __( 'Home page', 'tanveer-traders' ),
			'description' => __( 'Picture behind the welcome text on the home page.', 'tanveer-traders' ),
			'priority'    => 30,
		)
	);

	$wp_customize->add_setting(
		'tanveer_traders_hero_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'tanveer_traders_hero_image',
			array(
				'label'       => __( 'Hero background photo', 'tanveer-traders' ),
				'description' => __( 'Shown behind the welcome text with a dark overlay so the text stays readable. Upload your own picture to replace the bundled workshop photo.', 'tanveer-traders' ),
				'section'     => 'tanveer_traders_home',
			)
		)
	);
}
add_action( 'customize_register', 'tanveer_traders_customize_register' );

/**
 * Preload the home page hero photo so it is not discovered late.
 *
 * The photo is a CSS background (never an LCP <img> candidate), so a
 * preload hint pulls it into the critical path and keeps LCP fast.
 */
function tanveer_traders_preload_hero() {
	if ( ! is_front_page() ) {
		return;
	}
	$hero = tanveer_traders_hero_image_url();
	if ( '' === $hero ) {
		return;
	}
	printf( '<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url( $hero ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_url() is sufficient for an href.
}
add_action( 'wp_head', 'tanveer_traders_preload_hero', 1 );

/**
 * Hero background photo URL.
 *
 * Customizer upload first; when none is set, the bundled workshop photo
 * (assets/img/hero.jpg — licence: assets/img/CREDITS.txt) is used, so the
 * home page always has a real photo behind the welcome text. '' only when
 * neither exists (the blue gradient then shows).
 *
 * @return string
 */
function tanveer_traders_hero_image_url() {
	$url = get_theme_mod( 'tanveer_traders_hero_image', '' );
	if ( is_string( $url ) && '' !== $url ) {
		return $url;
	}

	$hero_path = get_stylesheet_directory() . '/assets/img/hero.jpg';
	if ( file_exists( $hero_path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file existence check.
		return get_stylesheet_directory_uri() . '/assets/img/hero.jpg';
	}
	return '';
}

/**
 * Google Maps link for the shop (uses the map search query from
 * Settings → Tanveer Traders, falling back to the address).
 *
 * @return string
 */
function tanveer_traders_map_url() {
	$query = function_exists( 'tt_products_map_query' ) ? tt_products_map_query() : '';
	if ( '' === trim( (string) $query ) ) {
		$query = function_exists( 'tt_products_address' ) ? tt_products_address() : tanveer_traders_option_address();
	}
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( trim( (string) $query ) );
}

/**
 * Path to the bundled logo image or ''.
 *
 * Preference order:
 * 1. assets/img/brand/logo-1200.png (the brand pack),
 * 2. assets/logo.png|svg|jpg|webp (manual drop-in).
 *
 * @return string Absolute file path or ''.
 */
function tanveer_traders_logo_file() {
	static $file = null;

	if ( null !== $file ) {
		return $file;
	}

	$dir         = get_stylesheet_directory();
	$candidates  = array( $dir . '/assets/img/brand/logo-1200.png' );
	foreach ( array( 'logo.png', 'logo.svg', 'logo.jpg', 'logo.jpeg', 'logo.webp' ) as $name ) {
		$candidates[] = $dir . '/assets/' . $name;
	}

	$file = '';
	foreach ( $candidates as $path ) {
		if ( file_exists( $path ) ) {
			$file = $path;
			break;
		}
	}

	return $file;
}

/**
 * URL of the bundled logo ('' when the file does not exist).
 *
 * @return string
 */
function tanveer_traders_logo_url() {
	$file = tanveer_traders_logo_file();
	if ( '' === $file ) {
		return '';
	}

	$base = get_stylesheet_directory();
	if ( 0 === strpos( $file, $base . '/' ) ) {
		$relative = str_replace( '\\', '/', substr( $file, strlen( $base ) + 1 ) );
		return get_stylesheet_directory_uri() . '/' . $relative;
	}

	return '';
}

/**
 * URL of the logo used on dark backgrounds (footer), or ''.
 *
 * @return string
 */
function tanveer_traders_footer_logo_url() {
	static $url = null;

	if ( null !== $url ) {
		return $url;
	}

	$relative = 'assets/img/brand/logo-for-dark-background-1200.png';
	$path     = get_stylesheet_directory() . '/' . $relative;
	$url      = file_exists( $path ) ? get_stylesheet_directory_uri() . '/' . $relative : '';

	return $url;
}

/**
 * Local favicons via wp_head: favicon.ico, a 192 px PNG icon and the
 * 180 px Apple touch icon. Everything is served from the theme —
 * nothing is hotlinked.
 */
function tanveer_traders_favicon_tags() {
	$path = get_stylesheet_directory() . '/assets/img/brand/';
	$uri  = get_stylesheet_directory_uri() . '/assets/img/brand/';

	if ( file_exists( $path . 'favicon.ico' ) ) {
		echo '<link rel="icon" href="' . esc_url( $uri . 'favicon.ico' ) . '" sizes="any">' . "\n";
	}
	if ( file_exists( $path . 'site-icon-192.png' ) ) {
		echo '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url( $uri . 'site-icon-192.png' ) . '">' . "\n";
	}
	if ( file_exists( $path . 'apple-touch-icon-180.png' ) ) {
		echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $uri . 'apple-touch-icon-180.png' ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'tanveer_traders_favicon_tags', 1 );

/* ---------------------------------------------------------------------------
 * Inline SVG icons (front page)
 * ------------------------------------------------------------------------ */

/**
 * Inline SVG for a product category tile.
 *
 * Replaces the old three-letter badges: one hand-drawn icon per category
 * (compressor, fridge, plug, washing machine, microwave, dispenser, geyser),
 * with a generic parts box as the fallback.
 *
 * @param WP_Term $term product_cat term.
 * @return string Inline SVG markup (stroke icons, currentColor).
 */
function tanveer_traders_category_icon_svg( $term ) {
	$haystack = '';
	if ( $term instanceof WP_Term ) {
		$haystack = strtolower( $term->name . ' ' . $term->slug );
	}

	$icons = array(
		// key => array( keywords, path markup ).
		'compressor' => array(
			array( 'hvac', 'air condition', 'ac & hvac', 'compressor' ),
			'<rect x="3" y="5" width="18" height="12" rx="2"/><path d="M6 9h12M6 12.5h12"/><path d="M8 20.5h8"/>',
		),
		'fridge'     => array(
			array( 'refriger', 'fridge', 'freezer' ),
			'<rect x="6" y="3" width="12" height="18" rx="2"/><path d="M6 10.5h12"/><path d="M9.5 6.5v2M9.5 13v3"/>',
		),
		'plug'       => array(
			array( 'electrical', 'socket', 'switch', 'accessories' ),
			'<path d="M9 3v4M15 3v4"/><path d="M6 7h12v3a6 6 0 0 1-12 0z"/><path d="M12 16v5"/>',
		),
		'washer'     => array(
			array( 'washing', 'washer' ),
			'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M7 6.5h2.5"/><circle cx="12" cy="14" r="4.5"/><circle cx="12" cy="14" r="1.6"/>',
		),
		'microwave'  => array(
			array( 'microwave', 'oven' ),
			'<rect x="3" y="6" width="18" height="12" rx="2"/><rect x="6" y="9" width="8" height="6" rx="1"/><path d="M17 9.5v5M19.5 9.5v5"/>',
		),
		'dispenser'  => array(
			array( 'dispenser' ),
			'<rect x="6" y="8" width="12" height="13" rx="2"/><path d="M12 2.5c1.6 2 2.6 3.4 2.6 4.6a2.6 2.6 0 0 1-5.2 0C9.4 5.9 10.4 4.5 12 2.5z"/><path d="M9.5 12.5h5M9.5 15.5h3"/>',
		),
		'geyser'     => array(
			array( 'geyser', 'water heater', 'heater' ),
			'<rect x="5" y="3" width="14" height="13" rx="3"/><path d="M9 16v3.5M15 16v3.5M8 20.5h8"/><path d="M12 6.5c1.2 1.4 2 2.3 2 3.4a2 2 0 0 1-4 0c0-1.1.8-2 2-3.4z"/>',
		),
	);

	$paths = '<path d="M3 8l9-4 9 4-9 4z"/><path d="M3 8v8l9 4 9-4V8"/><path d="M12 12v8"/>';
	foreach ( $icons as $entry ) {
		foreach ( $entry[0] as $keyword ) {
			if ( '' !== $haystack && false !== strpos( $haystack, $keyword ) ) {
				$paths = $entry[1];
				break 2;
			}
		}
	}

	return '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths . '</svg>';
}

/**
 * Inline SVG for one of the nine repair services (matched by title).
 *
 * @param string $service_title Service title.
 * @return string Inline SVG markup.
 */
function tanveer_traders_service_icon_svg( $service_title ) {
	$haystack = strtolower( (string) $service_title );

	$icons = array(
		'install'    => array(
			array( 'installation', 'uninstallation' ),
			'<rect x="4" y="9" width="16" height="11" rx="2"/><path d="M12 3v6M9 6l3 3 3-3"/>',
		),
		'gauge'      => array(
			array( 'gas', 'leak', 'charging' ),
			'<circle cx="12" cy="12" r="9"/><path d="M12 12l4.5-4.5"/><path d="M12 7.5V9"/>',
		),
		'pcb'        => array(
			array( 'pcb', 'compressor', 'electrical' ),
			'<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h3v3H8zM13 13h3v3h-3z"/><path d="M11 9.5h2.5V13M9.5 11v4.5H13"/>',
		),
		'fridge'     => array(
			array( 'refriger', 'freezer' ),
			'<rect x="6" y="3" width="12" height="18" rx="2"/><path d="M6 10.5h12"/><path d="M9.5 6.5v2M9.5 13v3"/>',
		),
		'washer'     => array(
			array( 'washing' ),
			'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M7 6.5h2.5"/><circle cx="12" cy="14" r="4.5"/><circle cx="12" cy="14" r="1.6"/>',
		),
		'microwave'  => array(
			array( 'microwave' ),
			'<rect x="3" y="6" width="18" height="12" rx="2"/><rect x="6" y="9" width="8" height="6" rx="1"/><path d="M17 9.5v5M19.5 9.5v5"/>',
		),
		'flame'      => array(
			array( 'geyser', 'dispenser' ),
			'<path d="M12 3c1.5 2.2 5 4.4 5 8.5a5 5 0 0 1-10 0C7 8.5 9 6 12 3z"/><path d="M12 13.5c1 1 1.5 1.7 1.5 2.6a1.5 1.5 0 0 1-3 0c0-.9.5-1.6 1.5-2.6z"/>',
		),
		'fan'        => array(
			array( 'fan', 'motor' ),
			'<circle cx="12" cy="12" r="2"/><path d="M12 10c0-3.5.8-6.5 3.8-6.5S17.5 7 14 9M14 12c3.5 0 6.5.8 6.5 3.8S17.5 18 15 15M12 14c0 3.5-.8 6.5-3.8 6.5S6.5 17 9 15M10 12c-3.5 0-6.5-.8-6.5-3.8S6.5 6 9 9"/>',
		),
		'search'     => array(
			array( 'diagnostic', 'on-site', 'fitting' ),
			'<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
		),
	);

	$paths = '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>';
	foreach ( $icons as $entry ) {
		foreach ( $entry[0] as $keyword ) {
			if ( false !== strpos( $haystack, $keyword ) ) {
				$paths = $entry[1];
				break 2;
			}
		}
	}

	return '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false">' . $paths . '</svg>';
}

/**
 * Check-mark icon for the "Why choose us" strip.
 *
 * @return string Inline SVG markup.
 */
function tanveer_traders_check_icon_svg() {
	return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4.5 12.5l5 5 10-11"/></svg>';
}

/**
 * Map-pin icon (footer / map links).
 *
 * @return string Inline SVG markup.
 */
function tanveer_traders_pin_icon_svg() {
	return '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>';
}

/**
 * Wrench icon (repair CTA banner).
 *
 * @return string Inline SVG markup.
 */
function tanveer_traders_wrench_icon_svg() {
	return '<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>';
}

/* ---------------------------------------------------------------------------
 * Small quality-of-life tweaks
 * ------------------------------------------------------------------------ */

function tanveer_traders_excerpt_length() {
	return 28;
}
add_filter( 'excerpt_length', 'tanveer_traders_excerpt_length' );

function tanveer_traders_excerpt_more() {
	return '&hellip;';
}
add_filter( 'excerpt_more', 'tanveer_traders_excerpt_more' );

/**
 * Custom search form markup (used by get_search_form() everywhere).
 *
 * The hidden post_type=product keeps normal submits (and the JS fallback when
 * the REST API is blocked by the host) on the product results page.
 */
function tanveer_traders_search_form( $form ) {
	$form = '<form role="search" method="get" class="tt-searchform" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<input type="hidden" name="post_type" value="product">'
		. '<label class="screen-reader-text" for="tt-search-field">' . esc_html__( 'Search for:', 'tanveer-traders' ) . '</label>'
		. '<input type="search" id="tt-search-field" class="tt-searchform__field" placeholder="'
		. esc_attr__( 'Search spare parts & services', 'tanveer-traders' ) . '" value="' . esc_attr( get_search_query() ) . '" name="s">'
		. '<button type="submit" class="tt-searchform__submit">' . esc_html__( 'Search', 'tanveer-traders' ) . '</button>'
		. '</form>';

	return $form;
}
add_filter( 'get_search_form', 'tanveer_traders_search_form' );

/**
 * <ul> with the seven product categories (the Products dropdown).
 *
 * @param string $items Menu markup already rendered (used to skip
 *                     categories that are already listed in the menu).
 * @return string '' when the plugin or its categories are unavailable.
 */
function tanveer_traders_products_sub_markup( $items = '' ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return '';
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}

	$sub = '';
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( is_wp_error( $link ) ) {
			continue;
		}
		// Already in the menu by hand? Do not list it twice.
		if ( '' !== $items && false !== strpos( $items, esc_url( $link ) ) ) {
			continue;
		}
		$sub .= '<li class="menu-item"><a href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a></li>';
	}

	return ( '' !== $sub ) ? '<ul class="tt-menu__sub">' . $sub . '</ul>' : '';
}

/**
 * Find the <li> that contains the first occurrence of $needle and return
 * its opening-tag bounds and its REAL closing </li> (depth scan).
 *
 * A naive strpos( '</li>' ) stops at the first child item's closing tag,
 * which breaks the markup as soon as the <li> has children. This walks the
 * string counting nested <li>/</li> so the outer element is found correctly.
 *
 * @param string $items  Rendered menu markup.
 * @param int    $offset Position inside $items where the target lives.
 * @return array|null { int $open, int $open_end, int $close } or null.
 */
function tanveer_traders_find_li_around( $items, $offset ) {
	$open = strrpos( substr( $items, 0, $offset ), '<li' );
	if ( false === $open ) {
		return null;
	}
	$open_end = strpos( $items, '>', $open );
	if ( false === $open_end ) {
		return null;
	}

	// Depth scan from just after the opening tag.
	$depth     = 1;
	$cursor    = $open_end + 1;
	$len       = strlen( $items );
	$next_open = $cursor;

	while ( $depth > 0 && $cursor < $len ) {
		$next_open = strpos( $items, '<li', $cursor );
		$next_close = strpos( $items, '</li>', $cursor );

		if ( false === $next_close ) {
			return null;
		}
		if ( false !== $next_open && $next_open < $next_close ) {
			++$depth;
			$cursor = $next_open + 3;
		} else {
			--$depth;
			$cursor = $next_close + 5;
			if ( 0 === $depth ) {
				return array(
					'open'     => $open,
					'open_end' => $open_end,
					'close'    => $next_close,
				);
			}
		}
	}

	return null;
}

/**
 * Tag an <li> opening tag with tt-menu-item--products + menu-item-has-children
 * so the CSS can recognise (and style) the dropdown parent.
 *
 * @param string $li_tag The raw "<li ...>" substring.
 * @return string Tag with the extra classes merged in.
 */
function tanveer_traders_tag_dropdown_li( $li_tag ) {
	if ( false !== stripos( $li_tag, 'tt-menu-item--products' ) ) {
		return $li_tag; // Already tagged.
	}
	if ( false !== stripos( $li_tag, 'class="' ) ) {
		$tag = preg_replace( '/class="/i', 'class="tt-menu-item--products menu-item-has-children ', $li_tag, 1 );
		return (string) $tag;
	}
	return substr( $li_tag, 0, -1 ) . ' class="tt-menu-item--products menu-item-has-children">';
}

/**
 * Add the Products dropdown to a rendered menu.
 *
 * Preferred target: the menu item that links to the shop ("All Products").
 * Two cases:
 *  - the <li> already has a native WP child list (setup ran correctly) →
 *    only tag the <li> so CSS styles it; never inject a duplicate list;
 *  - no child list → inject our tt-menu__sub before the <li>'s REAL
 *    closing tag (depth scan, not the first </li>).
 * When the menu has no shop item at all, a top-level "Products" entry with
 * the dropdown is appended instead.
 *
 * @param string $items Rendered menu markup.
 * @return string Markup with the dropdown attached.
 */
function tanveer_traders_add_products_dropdown( $items ) {
	$items = (string) $items;
	if ( ! function_exists( 'tt_products_shop_url' ) ) {
		return $items;
	}

	$shop_url = esc_url( tt_products_shop_url() );

	/*
	 * Locate the shop <li> and its REAL bounds. Preferred: the menu item ID
	 * (locale-proof). Fallback: the shop URL text.
	 */
	$bounds = null;

	$page_id = (int) get_option( 'tt_products_all_page_id' );
	if ( $page_id ) {
		// Core renders id="menu-item-{id}" on the <li>; anchor with the quote
		// so menu-item-12 can never match menu-item-123.
		$at = strpos( $items, 'menu-item-' . $page_id . '"' );
		if ( false !== $at ) {
			$bounds = tanveer_traders_find_li_around( $items, $at );
		}
	}

	if ( null === $bounds ) {
		$at = strpos( $items, $shop_url );
		if ( false === $at ) {
			// No shop link in the menu: append a top-level Products item.
			$sub = tanveer_traders_products_sub_markup( $items );
			if ( '' === $sub ) {
				return $items;
			}
			return $items
				. '<li class="menu-item menu-item-has-children tt-menu-item--products">'
				. '<a href="' . $shop_url . '">' . esc_html__( 'Products', 'tanveer-traders' ) . '</a>'
				. $sub
				. '</li>';
		}
		$bounds = tanveer_traders_find_li_around( $items, $at );
		if ( null === $bounds ) {
			return $items;
		}
	}

	$li_tag = substr( $items, $bounds['open'], $bounds['open_end'] - $bounds['open'] + 1 );
	$tagged = tanveer_traders_tag_dropdown_li( $li_tag );
	$pos    = $bounds['close']; // Offset of this <li>'s real </li>.

	// What sits between the opening tag and that closing tag?
	$inner = substr( $items, $bounds['open_end'] + 1, $pos - $bounds['open_end'] - 1 );

	/*
	 * Native WP child list already present? Style that one — never inject a
	 * second, duplicate list next to it.
	 */
	$has_native = ( false !== strpos( $inner, 'sub-menu' ) || false !== strpos( $inner, 'tt-menu__sub' ) );

	$out = substr( $items, 0, $pos );

	if ( ! $has_native ) {
		$sub = tanveer_traders_products_sub_markup( $items );
		if ( '' === $sub ) {
			// Nothing to drop down: still tag nothing, keep markup untouched.
			return $items;
		}
		$out .= $sub;
	}

	$out .= substr( $items, $pos );

	// Swap in the tagged <li> (its offset is before $pos, so untouched so far).
	if ( $tagged !== $li_tag ) {
		$out = substr_replace( $out, $tagged, $bounds['open'], strlen( $li_tag ) );
	}

	return $out;
}

/**
 * Append the Products dropdown to menus in the Primary location.
 *
 * @param string       $items Rendered menu markup.
 * @param object|array $args  wp_nav_menu arguments (core passes them as an object).
 * @return string
 */
function tanveer_traders_products_menu_items( $items, $args ) {
	// wp_nav_menu() does `$args = (object) $args;` before this filter runs.
	$args     = (array) $args;
	$location = isset( $args['theme_location'] ) ? (string) $args['theme_location'] : '';

	if ( 'primary' !== $location ) {
		return $items;
	}

	return tanveer_traders_add_products_dropdown( $items );
}
add_filter( 'wp_nav_menu_items', 'tanveer_traders_products_menu_items', 10, 2 );

/**
 * Fallback menu when no menu is assigned to the Primary location.
 *
 * @param array $args wp_nav_menu arguments.
 */
function tanveer_traders_default_menu( $args ) {
	$args    = (array) $args;
	$menu_id = isset( $args['menu_id'] ) ? $args['menu_id'] : 'primary-menu';

	$items = wp_list_pages(
		array(
			'title_li' => '',
			'depth'    => 1,
			'echo'     => 0,
		)
	);

	echo '<ul id="' . esc_attr( $menu_id ) . '" class="tt-menu">';
	echo tanveer_traders_add_products_dropdown( (string) $items ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_url/esc_html above.
	echo '</ul>';
}

/* ---------------------------------------------------------------------------
 * SEO: meta description, Open Graph, Twitter cards, LocalBusiness schema
 * ------------------------------------------------------------------------ */

/**
 * Is an SEO plugin already managing the head?
 *
 * @return bool
 */
function tanveer_traders_seo_plugin_active() {
	return ( defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || class_exists( 'SEOPress' ) );
}

/**
 * Production origin every published URL is pinned to.
 *
 * The shop has been reachable through more than one host (the old
 * tanveertraders.gt.tc forward, the bare domain, the hosting subdomain).
 * Canonical links, og:url, hreflang and the sitemap line in robots.txt all
 * point here so search engines keep exactly one address per page.
 *
 * @return string
 */
function tanveer_traders_canonical_origin() {
	return 'https://www.tanveertraders.com';
}

/**
 * Rewrite an absolute URL onto the canonical origin.
 *
 * Path, query string and fragment are kept; only scheme + host change.
 *
 * @param string $url Absolute URL.
 * @return string
 */
function tanveer_traders_canonical_url( $url ) {
	$parts = wp_parse_url( (string) $url );

	if ( false === $parts || ! is_array( $parts ) ) {
		return $url;
	}

	$canonical = tanveer_traders_canonical_origin();

	if ( ! empty( $parts['path'] ) ) {
		$canonical .= '/' . ltrim( $parts['path'], '/' );
	}
	if ( ! empty( $parts['query'] ) ) {
		$canonical .= '?' . $parts['query'];
	}
	if ( ! empty( $parts['fragment'] ) ) {
		$canonical .= '#' . $parts['fragment'];
	}

	return $canonical;
}

/**
 * Pin the core canonical link (rel=canonical) to the production host.
 *
 * Skipped when an SEO plugin already owns the head.
 *
 * @param string $url Canonical URL built by WordPress.
 * @return string
 */
function tanveer_traders_canonical_filter( $url ) {
	if ( tanveer_traders_seo_plugin_active() ) {
		return $url;
	}

	return tanveer_traders_canonical_url( $url );
}
add_filter( 'get_canonical_url', 'tanveer_traders_canonical_filter' );

/**
 * Append the sitemap to the virtual robots.txt WordPress serves.
 *
 * @param string $output robots.txt body.
 * @param string $public '1' when the site is public.
 * @return string
 */
function tanveer_traders_robots_txt( $output, $public ) {
	if ( '1' !== (string) $public ) {
		return $output;
	}

	$sitemap = tanveer_traders_canonical_origin() . '/wp-sitemap.xml';

	if ( false === stripos( (string) $output, $sitemap ) ) {
		$output = trim( (string) $output ) . "\n\nSitemap: " . $sitemap . "\n";
	}

	return $output;
}
add_filter( 'robots_txt', 'tanveer_traders_robots_txt', 10, 2 );

/**
 * hreflang alternates for the English / Urdu pair.
 *
 * Nothing to alternate on a 404, and an SEO plugin prints its own tags.
 */
function tanveer_traders_hreflang() {
	if ( is_404() || tanveer_traders_seo_plugin_active() ) {
		return;
	}

	$en = tanveer_traders_canonical_url( tanveer_traders_lang_url( 'en' ) );
	$ur = tanveer_traders_canonical_url( tanveer_traders_lang_url( 'ur' ) );

	echo '<link rel="alternate" hreflang="en" href="' . esc_url( $en ) . '" />' . "\n";
	echo '<link rel="alternate" hreflang="ur" href="' . esc_url( $ur ) . '" />' . "\n";
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $en ) . '" />' . "\n";
}
add_action( 'wp_head', 'tanveer_traders_hreflang', 1 );

/**
 * Build a meta description for the current view.
 *
 * @return string
 */
function tanveer_traders_meta_description() {
	$description = '';

	if ( is_singular() ) {
		$post_id    = get_queried_object_id();
		$description = (string) get_the_excerpt( $post_id );
		if ( '' === $description ) {
			$description = (string) get_post_field( 'post_content', $post_id );
		}
	} elseif ( is_front_page() || is_home() ) {
		$description = tanveer_traders_tagline();
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$description = (string) term_description();
	} elseif ( is_archive() ) {
		$description = (string) get_the_archive_description();
	} elseif ( is_search() ) {
		$description = sprintf(
			/* translators: %s: search query. */
			__( 'Search results for "%s" - spare parts and repairing services at Tanveer Traders.', 'tanveer-traders' ),
			get_search_query()
		);
	}

	$description = wp_strip_all_tags( $description );

	if ( '' === $description ) {
		$description = tanveer_traders_tagline();
	}

	return wp_trim_words( $description, 30, '&hellip;' );
}

/**
 * Meta description + Open Graph + Twitter tags.
 * Skipped when Yoast / Rank Math (or similar) is active.
 */
function tanveer_traders_seo_meta() {
	if ( tanveer_traders_seo_plugin_active() ) {
		return;
	}

	$description = tanveer_traders_meta_description();
	$title       = wp_get_document_title();
	$url         = tanveer_traders_canonical_url( home_url( wp_unslash( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/' ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$locale      = tanveer_traders_is_urdu() ? 'ur_PK' : 'en_US';
	$type        = 'website';
	$image       = '';

	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		$type    = ( 'product' === get_post_type( $post_id ) ) ? 'product' : 'article';

		if ( has_post_thumbnail( $post_id ) ) {
			$src = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'large' );
			if ( $src ) {
				$image = $src[0];
			}
		}
	}

	echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
	echo '<meta name="robots" content="index, follow, max-image-preview:large" />' . "\n";

	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '" />' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '" />' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '" />' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '" />' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr( $locale ) . '" />' . "\n";

	if ( $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '" />' . "\n";
	}

	echo '<meta name="twitter:card" content="' . ( $image ? 'summary_large_image' : 'summary' ) . '" />' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '" />' . "\n";

	if ( $image ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'tanveer_traders_seo_meta', 1 );

/**
 * Services listed in the LocalBusiness schema.
 *
 * @return string[]
 */
function tanveer_traders_schema_services() {
	if ( function_exists( 'tt_repair_services' ) ) {
		$services = array();
		foreach ( tt_repair_services() as $service ) {
			$services[] = $service['title'];
		}
		return $services;
	}

	return array(
		'AC spare parts & repairing',
		'Refrigeration parts & repairing',
		'Electrical accessories & repairs',
		'Home appliance spare parts',
		'On-site appliance repairing services',
	);
}

/**
 * Address straight from the settings option (used when the plugin is off).
 *
 * @return string
 */
function tanveer_traders_option_address() {
	$saved = get_option( 'tt_business_settings', array() );
	if ( is_array( $saved ) && isset( $saved['address'] ) && '' !== trim( (string) $saved['address'] ) ) {
		return (string) $saved['address'];
	}
	return '1122, Rescue Office, Defence K Block, Main Ghazi Road, Sector K, DHA Phase 1, Lahore, Pakistan';
}

/**
 * LocalBusiness JSON-LD (name, phone, parsed address, services).
 */
function tanveer_traders_local_business_schema() {
	$address = function_exists( 'tt_products_address' )
		? tt_products_address()
		: tanveer_traders_option_address();

	// Split the one-line address into PostalAddress parts
	// (streetAddress / Lahore / Punjab / PK).
	if ( function_exists( 'tt_products_parse_address' ) ) {
		$parsed = tt_products_parse_address( $address );
	} else {
		$parsed = array(
			'streetAddress'   => $address,
			'addressLocality' => 'Lahore',
			'addressRegion'   => 'Punjab',
			'addressCountry'  => 'PK',
		);
	}

	$address_schema = array(
		'@type' => 'PostalAddress',
	);
	if ( '' !== $parsed['streetAddress'] ) {
		$address_schema['streetAddress'] = $parsed['streetAddress'];
	}
	if ( '' !== $parsed['addressLocality'] ) {
		$address_schema['addressLocality'] = $parsed['addressLocality'];
	}
	if ( '' !== $parsed['addressRegion'] ) {
		$address_schema['addressRegion'] = $parsed['addressRegion'];
	}
	if ( '' !== $parsed['addressCountry'] ) {
		$address_schema['addressCountry'] = $parsed['addressCountry'];
	}

	$service_items = array();
	foreach ( tanveer_traders_schema_services() as $service_name ) {
		$service_items[] = array(
			'@type' => 'Service',
			'name'  => $service_name,
		);
	}

	// Opening hours from Settings → Tanveer Traders (parsed from the hours
	// textarea), with the shop's real hours as a safety net: every day 9 am–10 pm.
	$hours_spec = function_exists( 'tt_products_hours_schema' ) ? tt_products_hours_schema() : array();
	if ( ! $hours_spec ) {
		$hours_spec = array(
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ),
				'opens'     => '00:00',
				'closes'    => '23:59',
			),
		);
	}

	$schema = array(
		'@context'      => 'https://schema.org',
		'@type'         => 'HomeAndConstructionBusiness',
		'name'          => 'TANVEER TRADERS',
		'description'   => tanveer_traders_tagline(),
		'telephone'     => function_exists( 'tt_whatsapp_normalize_number' )
			? '+' . tt_whatsapp_normalize_number( tanveer_traders_phone_display() )
			: tanveer_traders_phone_display(),
		'url'           => tanveer_traders_canonical_url( home_url( '/' ) ),
		'priceRange'    => 'PKR',
		'currenciesAccepted' => 'PKR',
		'paymentAccepted'    => 'Cash',
		'address'       => $address_schema,
		'openingHoursSpecification' => $hours_spec,
		'hasOfferCatalog' => array(
			'@type'        => 'OfferCatalog',
			'name'         => __( 'Spare Parts & Repairing Services', 'tanveer-traders' ),
			'itemListElement' => $service_items,
		),
	);

	echo '<script type="application/ld+json">'
		. wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT )
		. '</script>' . "\n";
}
add_action( 'wp_head', 'tanveer_traders_local_business_schema', 5 );

/* ---------------------------------------------------------------------------
 * Speed: no emoji script, no embed script, lean head
 * ------------------------------------------------------------------------ */

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_print_emoji_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

/**
 * Drop the wp-embed script (oEmbed discovery is already disabled).
 */
function tanveer_traders_deregister_embed() {
	wp_deregister_script( 'wp-embed' );
}
add_action( 'wp_enqueue_scripts', 'tanveer_traders_deregister_embed', 20 );

/**
 * Always lazy-load images that do not specify it, and keep dimensions
 * (width/height come from the attachment metadata in wp_get_attachment_image).
 *
 * @param array $attr Image attributes.
 * @return array
 */
function tanveer_traders_image_attributes( $attr ) {
	if ( ! isset( $attr['loading'] ) ) {
		$attr['loading'] = 'lazy';
	}
	if ( ! isset( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'tanveer_traders_image_attributes', 10, 1 );
