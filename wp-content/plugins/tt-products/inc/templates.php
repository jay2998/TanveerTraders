<?php
/**
 * Page routing: category pages and "All Products" are ordinary WP pages that
 * carry a small meta value; this filter serves them the product grid template.
 *
 * @package TT_Products
 */

/**
 * Meta key holding either 'all' or a product_cat term ID.
 */
define( 'TT_PRODUCTS_PAGE_META', '_tt_products_page' );

/**
 * Point special product pages at the plugin template.
 *
 * @param string $template Template path.
 * @return string
 */
function tt_products_template_include( $template ) {
	if ( ! is_page() ) {
		return $template;
	}

	$page_id = get_queried_object_id();
	if ( ! $page_id ) {
		return $template;
	}

	$value = get_post_meta( $page_id, TT_PRODUCTS_PAGE_META, true );
	if ( '' === $value ) {
		return $template;
	}

	$plugin_template = TT_PRODUCTS_DIR . 'templates/products-page.php';
	if ( file_exists( $plugin_template ) ) {
		return $plugin_template;
	}

	return $template;
}
add_filter( 'template_include', 'tt_products_template_include', 20 );

/**
 * Is this page the "All Products" page?
 *
 * @param int $page_id Page ID.
 * @return bool
 */
function tt_products_is_all_page( $page_id ) {
	return 'all' === (string) get_post_meta( $page_id, TT_PRODUCTS_PAGE_META, true );
}

/**
 * Product_cat term ID attached to a page (0 when none).
 *
 * @param int $page_id Page ID.
 * @return int
 */
function tt_products_page_term_id( $page_id ) {
	$value = get_post_meta( $page_id, TT_PRODUCTS_PAGE_META, true );
	return is_numeric( $value ) ? (int) $value : 0;
}
