<?php
/**
 * Product meta boxes: stock status, short specs.
 * Written for a non-technical owner: one box, plain labels, one line per spec.
 *
 * @package TT_Products
 */

/**
 * Stock status options.
 *
 * @return array value => label
 */
function tt_product_stock_options() {
	return array(
		'in_stock'    => __( 'In stock', 'tt-products' ),
		'on_order'    => __( 'On order (2-3 days)', 'tt-products' ),
		'backorder'   => __( 'Available on backorder', 'tt-products' ),
		'out_of_stock' => __( 'Out of stock', 'tt-products' ),
	);
}

/**
 * Stock status label for a value.
 *
 * @param string $value Stock value.
 * @return string
 */
function tt_product_stock_label( $value ) {
	$options = tt_product_stock_options();
	return isset( $options[ $value ] ) ? $options[ $value ] : $options['in_stock'];
}

/**
 * Register the product details meta box.
 */
function tt_products_add_meta_boxes() {
	add_meta_box(
		'tt_product_details',
		__( 'Product details (stock, short specs)', 'tt-products' ),
		'tt_products_render_meta_box',
		'product',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'tt_products_add_meta_boxes' );

/**
 * Meta box markup.
 *
 * @param WP_Post $post Current post.
 */
function tt_products_render_meta_box( $post ) {
	wp_nonce_field( 'tt_product_details_save', 'tt_product_details_nonce' );

	$stock  = get_post_meta( $post->ID, '_tt_product_stock', true );
	$specs  = get_post_meta( $post->ID, '_tt_product_specs', true );
	$stock  = $stock ? $stock : 'in_stock';
	?>
	<p class="description" style="margin-top:0">
		<?php esc_html_e( 'Fill in what you can and leave the rest empty — everything here is optional.', 'tt-products' ); ?>
	</p>

	<p>
		<label for="tt_product_stock"><strong><?php esc_html_e( 'Stock status', 'tt-products' ); ?></strong></label><br>
		<select id="tt_product_stock" name="tt_product_stock" class="widefat">
			<?php foreach ( tt_product_stock_options() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $stock, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>

	<p>
		<label for="tt_product_specs"><strong><?php esc_html_e( 'Short specs', 'tt-products' ); ?></strong></label><br>
		<textarea id="tt_product_specs" name="tt_product_specs" rows="4" class="widefat"
			placeholder="<?php esc_attr_e( "Compatibility: 1.5 ton split AC\nWarranty: 6 months\nCondition: brand new", 'tt-products' ); ?>"></textarea>
		<span class="description"><?php esc_html_e( 'One specification per line. These appear on the product page and in search results.', 'tt-products' ); ?></span>
	</p>
	<?php
}

/**
 * Save the meta box.
 *
 * @param int $post_id Post ID.
 */
function tt_products_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['tt_product_details_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['tt_product_details_nonce'] ) ), 'tt_product_details_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( 'product' !== get_post_type( $post_id ) ) {
		return;
	}

	// Stock status (dropdown, always stored).
	$stock = isset( $_POST['tt_product_stock'] ) ? sanitize_key( wp_unslash( $_POST['tt_product_stock'] ) ) : 'in_stock';
	if ( ! array_key_exists( $stock, tt_product_stock_options() ) ) {
		$stock = 'in_stock';
	}
	update_post_meta( $post_id, '_tt_product_stock', $stock );

	// Short specs (one per line).
	$specs = isset( $_POST['tt_product_specs'] ) ? wp_unslash( $_POST['tt_product_specs'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$specs = sanitize_textarea_field( $specs );
	if ( '' !== $specs ) {
		update_post_meta( $post_id, '_tt_product_specs', $specs );
	} else {
		delete_post_meta( $post_id, '_tt_product_specs' );
	}
}
add_action( 'save_post_product', 'tt_products_save_meta_box' );

/**
 * Handy columns in the product list so the owner can see stock at a glance.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function tt_products_admin_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['tt_stock'] = __( 'Stock', 'tt-products' );
		}
		if ( 'date' === $key ) {
			$new['tt_demo'] = __( 'Demo?', 'tt-products' );
		}
	}
	return $new;
}
add_filter( 'manage_product_posts_columns', 'tt_products_admin_columns' );

/**
 * Fill the custom columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function tt_products_admin_columns_content( $column, $post_id ) {
	switch ( $column ) {
		case 'tt_stock':
			echo esc_html( tt_product_stock_label( tt_product_stock( $post_id ) ) );
			break;

		case 'tt_demo':
			echo tt_products_is_demo( $post_id )
				? '<span style="color:#b91c1c;font-weight:700">' . esc_html__( 'DEMO', 'tt-products' ) . '</span>'
				: '—';
			break;
	}
}
add_action( 'manage_product_posts_custom_column', 'tt_products_admin_columns_content', 10, 2 );

/**
 * Is this a demo product (created by the seeder)?
 *
 * Flagged with _tt_demo; _tt_demo_item is the legacy spelling used by
 * older versions and is recognised too.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function tt_products_is_demo( $post_id ) {
	if ( '1' === (string) get_post_meta( $post_id, '_tt_demo', true ) ) {
		return true;
	}
	return '1' === (string) get_post_meta( $post_id, '_tt_demo_item', true );
}

/**
 * Expose stock to the REST API for the live search (no meta queries in JS).
 *
 * @param WP_REST_Response $response Response.
 * @param WP_Post          $post     Post.
 * @return WP_REST_Response
 */
function tt_products_rest_prepare_product( $response, $post ) {
	$data = $response->get_data();

	$data['tt_stock']       = tt_product_stock( $post->ID );
	$data['tt_stock_label'] = tt_product_stock_label( tt_product_stock( $post->ID ) );
	$data['tt_specs']       = tt_product_specs( $post->ID );

	$response->set_data( $data );
	return $response;
}
add_filter( 'rest_prepare_product', 'tt_products_rest_prepare_product', 10, 2 );
