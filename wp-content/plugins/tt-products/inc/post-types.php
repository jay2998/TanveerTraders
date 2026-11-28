<?php
/**
 * Product post type + product_cat taxonomy + default categories.
 *
 * @package TT_Products
 */

/**
 * Has TT Products itself registered the product post type?
 *
 * @return bool
 */
function tt_products_post_type_registered() {
	return ! empty( $GLOBALS['tt_products_registered'] );
}

/**
 * Register the product post type (slug: /products) and product_cat taxonomy.
 */
function tt_products_register_post_types() {
	// Another plugin (WooCommerce) already owns "product"? Then stand down.
	if ( post_type_exists( 'product' ) ) {
		return;
	}

	$pt_labels = array(
		'name'               => __( 'Products', 'tt-products' ),
		'singular_name'      => __( 'Product', 'tt-products' ),
		'menu_name'          => __( 'Products', 'tt-products' ),
		'name_admin_bar'     => __( 'Product', 'tt-products' ),
		'add_new'            => __( 'Add New', 'tt-products' ),
		'add_new_item'       => __( 'Add New Product', 'tt-products' ),
		'new_item'           => __( 'New Product', 'tt-products' ),
		'edit_item'          => __( 'Edit Product', 'tt-products' ),
		'view_item'          => __( 'View Product', 'tt-products' ),
		'all_items'          => __( 'All Products', 'tt-products' ),
		'search_items'       => __( 'Search Products', 'tt-products' ),
		'parent_item_colon'  => __( 'Parent Products:', 'tt-products' ),
		'not_found'          => __( 'No products found.', 'tt-products' ),
		'not_found_in_trash' => __( 'No products found in Trash.', 'tt-products' ),
		'featured_image'     => __( 'Product picture', 'tt-products' ),
		'set_featured_image' => __( 'Set product picture', 'tt-products' ),
		'remove_featured_image' => __( 'Remove product picture', 'tt-products' ),
	);

	register_post_type(
		'product',
		array(
			'labels'              => $pt_labels,
			'public'              => true,
			'publicly_queryable'  => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => true,
			'rest_base'           => 'product',
			'menu_position'       => 20,
			'menu_icon'           => 'dashicons-cart',
			'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'has_archive'         => 'products',
			'rewrite'             => array(
				'slug'       => 'products',
				'with_front' => false,
			),
			'capability_type'     => 'post',
			'hierarchical'        => false,
			'taxonomies'          => array( 'product_cat' ),
		)
	);

	$GLOBALS['tt_products_registered'] = true;

	$tax_labels = array(
		'name'              => __( 'Product Categories', 'tt-products' ),
		'singular_name'     => __( 'Product Category', 'tt-products' ),
		'search_items'      => __( 'Search Categories', 'tt-products' ),
		'all_items'         => __( 'All Categories', 'tt-products' ),
		'parent_item'       => __( 'Parent Category', 'tt-products' ),
		'parent_item_colon' => __( 'Parent Category:', 'tt-products' ),
		'edit_item'         => __( 'Edit Category', 'tt-products' ),
		'view_item'         => __( 'View Category', 'tt-products' ),
		'update_item'       => __( 'Update Category', 'tt-products' ),
		'add_new_item'      => __( 'Add New Category', 'tt-products' ),
		'new_item_name'     => __( 'New Category Name', 'tt-products' ),
		'menu_name'         => __( 'Categories', 'tt-products' ),
		'not_found'         => __( 'No categories found.', 'tt-products' ),
	);

	register_taxonomy(
		'product_cat',
		'product',
		array(
			'labels'            => $tax_labels,
			'hierarchical'      => true,
			'public'            => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'product_cat',
			'rewrite'           => array(
				'slug'         => 'product-category',
				'hierarchical' => true,
				'with_front'   => false,
			),
		)
	);
}
add_action( 'init', 'tt_products_register_post_types' );

/**
 * The seven categories created on activation.
 *
 * @return array[] name => description
 */
function tt_products_default_categories() {
	return array(
		'AC Spare Parts & Service'             => __( 'Air conditioner spare parts and service: compressor, motor, capacitor, relay & overload, remote, brackets, filter, installation, repair, gas charging.', 'tt-products' ),
		'Refrigerator Spare Parts & Service'   => __( 'Fridge and deep freezer spare parts and service: thermostat, relay, compressor, fan motor, defrost heater, sensor, repair, maintenance.', 'tt-products' ),
		'Dispenser Parts & Service'            => __( 'Water dispenser spare parts and service: water pump, tank, tap, filter, valve, sensor, repair, maintenance.', 'tt-products' ),
		'Oven Spare Parts & Service'           => __( 'Oven and microwave spare parts and service: magnetron, transformer, capacitor, diode, motor, heating element, thermostat, timer, repair.', 'tt-products' ),
		'Washing Machine Parts & Service'      => __( 'Washing machine spare parts and service: motor, pump, belt, timer, gear box, repair, maintenance.', 'tt-products' ),
		'Automatic Machine Parts & Service'    => __( 'Automatic washing machine spare parts and service: gear box, sensor, kits, motor, pump, repair, maintenance.', 'tt-products' ),
		'Compressor & Accessories'             => __( 'AC and fridge compressor and accessories: relay, overload, capacitor, mounts, original & quality parts.', 'tt-products' ),
		'Electrical Spare Parts'               => __( 'Electrical spare parts: LED bulbs, switches, sockets, MCB, wire & cable, tape, complete electrical range.', 'tt-products' ),
		'Lights, Bulbs & LED'                  => __( 'Lights, bulbs & LED: LED bulbs, panel lights, indoor & outdoor lighting, bulbs.', 'tt-products' ),
		'Wires & Cables'                       => __( 'Wires & cables: copper wire, electric cables, house wiring, electric wires, cable.', 'tt-products' ),
		'Hardware & Tools'                     => __( 'Hardware & tools: hand tools, drill bits, screws, anchors, brackets, fixing items, DIY tools.', 'tt-products' ),
		'Geyser Spare Parts & Service'         => __( 'Geyser spare parts and service: heating element, ignition coil, thermostat, safety valve, repair.', 'tt-products' ),
	);
}

/**
 * Create the default categories if they are missing (idempotent).
 *
 * Polylang compatible: newly created terms are attached to the default
 * language when Polylang is active.
 *
 * @return int Number of terms created.
 */
function tt_products_ensure_default_categories() {
	$created = 0;

	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return 0;
	}

	foreach ( tt_products_default_categories() as $name => $description ) {
		$existing = term_exists( $name, 'product_cat' );
		if ( $existing ) {
			continue;
		}

		$result = wp_insert_term(
			$name,
			'product_cat',
			array( 'description' => $description )
		);

		if ( ! is_wp_error( $result ) && ! empty( $result['term_id'] ) ) {
			$created++;
			tt_products_assign_term_language( (int) $result['term_id'] );
		}
	}

	return $created;
}

/**
 * Hand a freshly created term to Polylang's default language.
 *
 * @param int $term_id Term ID.
 */
function tt_products_assign_term_language( $term_id ) {
	if ( ! function_exists( 'pll_default_language' ) || ! function_exists( 'PLL' ) ) {
		return;
	}

	try {
		$pll = PLL();
		if ( isset( $pll->model ) && method_exists( $pll->model, 'set_term_language' ) ) {
			$current = function_exists( 'pll_get_term_language' ) ? pll_get_term_language( $term_id, 'slug' ) : '';
			if ( ! $current ) {
				$pll->model->set_term_language( (int) $term_id, pll_default_language() );
			}
		}
	} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Polylang may not be fully initialised yet.
		return;
	}
}
