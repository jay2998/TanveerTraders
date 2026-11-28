<?php
/**
 * Structured data: Product schema on product pages.
 * Skipped when an SEO plugin (Yoast / Rank Math) already outputs schema.
 *
 * @package TT_Products
 */

/**
 * Is another plugin handling schema?
 *
 * @return bool
 */
function tt_products_schema_disabled() {
	return ( defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || class_exists( 'SEOPress' ) );
}

/**
 * Product JSON-LD.
 */
function tt_products_product_schema() {
	if ( ! is_singular( 'product' ) || tt_products_schema_disabled() ) {
		return;
	}

	$post_id = get_queried_object_id();
	$stock   = tt_product_stock( $post_id );
	$specs   = tt_product_specs( $post_id );
	$image   = '';

	if ( has_post_thumbnail( $post_id ) ) {
		$src = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'large' );
		if ( $src ) {
			$image = $src[0];
		}
	}

	$schema = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => get_the_title( $post_id ),
		'description' => wp_strip_all_tags( get_the_excerpt( $post_id ) ),
		'url'         => get_permalink( $post_id ),
		'image'       => $image ? array( $image ) : '',
		'brand'       => array(
			'@type' => 'Brand',
			'name'  => 'Tanveer Traders',
		),
		'category'    => tt_products_primary_category( $post_id ),
	);

	if ( $specs ) {
		$schema['additionalProperty'] = array();
		foreach ( $specs as $spec ) {
			$parts = explode( ':', $spec, 2 );
			$prop  = array(
				'@type'    => 'PropertyValue',
				'name'     => trim( $parts[0] ),
				'valueText' => isset( $parts[1] ) ? trim( $parts[1] ) : trim( $spec ),
			);
			$schema['additionalProperty'][] = $prop;
		}
	}

	// No offers block: prices are never published — visitors are sent to
	// WhatsApp instead (Google simply skips product rich results without
	// an offer, which is exactly the intent here).
	$schema['offers'] = array(
		'@type'         => 'Offer',
		'priceCurrency' => 'PKR',
		'availability'  => 'in_stock' === $stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
		'url'           => get_permalink( $post_id ),
		'seller'        => array(
			'@type' => 'Organization',
			'name'  => 'Tanveer Traders',
		),
	);

	echo '<script type="application/ld+json">'
		. wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT )
		. '</script>' . "\n";
}
add_action( 'wp_head', 'tt_products_product_schema', 5 );

/**
 * Primary category name for a product.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function tt_products_primary_category( $post_id ) {
	$terms = get_the_terms( $post_id, 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		return $terms[0]->name;
	}
	return '';
}
