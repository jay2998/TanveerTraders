<?php
/**
 * Live product search: REST powered, debounced, vanilla JS, with a category filter.
 *
 * @package TT_Products
 */

/**
 * Enqueue the product grid / card stylesheet on the pages that need it.
 */
function tt_products_enqueue_product_css() {
	if ( is_singular() || is_post_type_archive( 'product' ) || is_tax( 'product_cat' ) || is_front_page() || is_search() ) {
		wp_enqueue_style(
			'tt-products',
			TT_PRODUCTS_URL . 'assets/products.css',
			array(),
			TT_PRODUCTS_VERSION
		);
	}
}
add_action( 'wp_enqueue_scripts', 'tt_products_enqueue_product_css' );

/**
 * Enqueue the live search assets (the header search box exists on every page).
 */
function tt_products_enqueue_search() {
	wp_enqueue_style(
		'tt-product-search',
		TT_PRODUCTS_URL . 'assets/product-search.css',
		array(),
		TT_PRODUCTS_VERSION
	);

	wp_enqueue_script(
		'tt-product-search',
		TT_PRODUCTS_URL . 'assets/product-search.js',
		array(),
		TT_PRODUCTS_VERSION,
		true
	);

	wp_localize_script(
		'tt-product-search',
		'TTSearch',
		array(
			'rest'     => esc_url_raw( rest_url( 'wp/v2/' ) ),
			'perPage'  => 8,
			'debounce' => 300,
			'loading'  => __( 'Searching…', 'tt-products' ),
			'none'     => __( 'No products match. Try another word, or ask us on WhatsApp.', 'tt-products' ),
			'error'    => __( 'Search failed.', 'tt-products' ),
			'fallback' => __( 'Open the full results page', 'tt-products' ),
			'all'      => __( 'All categories', 'tt-products' ),
			'viewAll'  => __( 'View all products', 'tt-products' ),
			'ask'      => __( 'Ask on WhatsApp', 'tt-products' ),
			'shopUrl'  => esc_url_raw( tt_products_shop_url() ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'tt_products_enqueue_search' );

/**
 * Category <select> options (server rendered so JS needs no extra request).
 *
 * @param bool $with_all Whether to include the "All categories" option.
 * @return string HTML options.
 */
function tt_products_search_category_options( $with_all = true ) {
	$html = '';

	if ( $with_all ) {
		$html .= '<option value="">' . esc_html__( 'All categories', 'tt-products' ) . '</option>';
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);

	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$html .= sprintf(
				'<option value="%d">%s</option>',
				(int) $term->term_id,
				esc_html( $term->name )
			);
		}
	}

	return $html;
}

/**
 * The live search block for pages (e.g. All Products).
 * The get_search_form filter already wraps the form with the results panel,
 * so this simply renders the form without echoing it.
 *
 * @return string
 */
function tt_products_live_search_markup() {
	return (string) get_search_form( array( 'echo' => false ) );
}

/**
 * Wrap the theme search form with the live results panel.
 *
 * @param string $form Search form HTML.
 * @return string
 */
function tt_products_wrap_search_form( $form ) {
	if ( ! is_string( $form ) || '' === $form ) {
		return $form;
	}
	// Already wrapped (shortcode output passed through the filter)?
	if ( false !== strpos( $form, 'tt-live' ) ) {
		return $form;
	}

	$panel  = '<div class="tt-live__panel" hidden>';
	$panel .= '<label class="tt-live__cat-label" for="tt-live-cat">' . esc_html__( 'Category', 'tt-products' ) . '</label>';
	$panel .= '<select class="tt-live__cat" data-tt-live-cat>' . tt_products_search_category_options( true ) . '</select>';
	$panel .= '<p class="tt-live__status" role="status" aria-live="polite"></p>';
	$panel .= '<ul class="tt-live__list"></ul>';
	$panel .= '</div>';

	return '<div class="tt-live">' . $form . $panel . '</div>';
}
add_filter( 'get_search_form', 'tt_products_wrap_search_form', 20 );

/**
 * [tt_product_search] shortcode for pages (e.g. All Products).
 *
 * @return string
 */
function tt_products_search_shortcode() {
	return tt_products_live_search_markup();
}
add_shortcode( 'tt_product_search', 'tt_products_search_shortcode' );
