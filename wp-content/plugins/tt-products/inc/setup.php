<?php
/**
 * Setup: pages, menu, service/contact content, demo products, the owner's
 * Setup screen and WP-CLI commands.
 *
 * Everything here is idempotent — running it twice will not duplicate anything.
 *
 * @package TT_Products
 */

/* ---------------------------------------------------------------------------
 * Content helpers
 * ------------------------------------------------------------------------ */

/**
 * The nine repair services.
 *
 * @return array<int, array{title:string,desc:string}>
 */
function tt_repair_services() {
	$services = array(
		array(
			'title' => __( 'AC Installation & Uninstallation', 'tt-products' ),
			'desc'  => __( 'Wall-mounted, floor-standing and ducted units — safe fitting, correct piping and clean removal.', 'tt-products' ),
		),
		array(
			'title' => __( 'AC Gas Charging & Leak Repair', 'tt-products' ),
			'desc'  => __( 'Leak detection, gas top-up (R22 / R410A / R32) and cooling performance testing.', 'tt-products' ),
		),
		array(
			'title' => __( 'AC PCB, Compressor & Electrical Repair', 'tt-products' ),
			'desc'  => __( 'Control boards, PCBs, capacitors, contactors, compressors and wiring faults.', 'tt-products' ),
		),
		array(
			'title' => __( 'Refrigerator & Deep Freezer Repair', 'tt-products' ),
			'desc'  => __( 'Not cooling, ice build-up, leaking, noisy compressor, thermostat and gasket problems.', 'tt-products' ),
		),
		array(
			'title' => __( 'Automatic Washing Machine Repair', 'tt-products' ),
			'desc'  => __( 'Drain and inlet faults, timers, door locks, spin problems and drum bearings.', 'tt-products' ),
		),
		array(
			'title' => __( 'Microwave Oven Repair', 'tt-products' ),
			'desc'  => __( 'No heat, sparking, turntable and door switch faults, fuse and magnetron replacement.', 'tt-products' ),
		),
		array(
			'title' => __( 'Water Dispenser & Geyser Repair', 'tt-products' ),
			'desc'  => __( 'Cooling and heating faults, thermostats, elements, ignition and gas safety checks.', 'tt-products' ),
		),
		array(
			'title' => __( 'Electric Fan, Motor & Wiring Repair', 'tt-products' ),
			'desc'  => __( 'Ceiling and pedestal fans, motor winding, regulators, switches and house wiring faults.', 'tt-products' ),
		),
		array(
			'title' => __( 'On-site Appliance Diagnostics & Parts Fitting', 'tt-products' ),
			'desc'  => __( 'We come to you, diagnose the fault, quote first, then fit genuine or compatible parts.', 'tt-products' ),
		),
	);

	return apply_filters( 'tt_repair_services', $services );
}

/**
 * Business address / map / hours / phone now come from Settings → Tanveer
 * Traders (inc/settings.php), so the owner can edit them without touching code.
 */

/* ---------------------------------------------------------------------------
 * Page definitions
 * ------------------------------------------------------------------------ */

/**
 * Pages created by the setup script.
 *
 * @return array<int, array{title:string,slug:string,content?:string,meta?:string,front?:bool}>
 */
function tt_products_page_definitions() {
	$category_pages = array(
		'AC Spare Parts & Service'             => 'AC Spare Parts & Service',
		'Refrigerator Spare Parts & Service'   => 'Refrigerator Spare Parts & Service',
		'Dispenser Parts & Service'            => 'Dispenser Parts & Service',
		'Oven Spare Parts & Service'           => 'Oven Spare Parts & Service',
		'Washing Machine Parts & Service'      => 'Washing Machine Parts & Service',
		'Automatic Machine Parts & Service'    => 'Automatic Machine Parts & Service',
		'Compressor & Accessories'             => 'Compressor & Accessories',
		'Electrical Spare Parts'               => 'Electrical Spare Parts',
		'Lights, Bulbs & LED'                  => 'Lights, Bulbs & LED',
		'Wires & Cables'                       => 'Wires & Cables',
		'Hardware & Tools'                     => 'Hardware & Tools',
		'Geyser Spare Parts & Service'         => 'Geyser Spare Parts & Service',
	);

	$pages = array(
		array(
			'title'   => __( 'Home', 'tt-products' ),
			'slug'    => 'home',
			'front'   => true,
			'content' => '',
		),
		array(
			'title'   => __( 'About Us', 'tt-products' ),
			'slug'    => 'about-us',
			'content' => tt_products_about_content(),
		),
		array(
			'title'   => __( 'All Products', 'tt-products' ),
			'slug'    => 'all-products',
			'meta'    => 'all',
			'content' => '<p>' . esc_html__( 'Browse every spare part we keep, search instantly, or filter by category. Tap WhatsApp on any product for today’s price and availability.', 'tt-products' ) . '</p>'
				. '[tt_product_search]',
		),
	);

	foreach ( $category_pages as $page_title => $term_name ) {
		$pages[] = array(
			'title'   => $page_title,
			'slug'    => sanitize_title( $page_title ),
			'meta'    => 'term:' . $term_name,
			'content' => '<p>' . sprintf(
				/* translators: %s: category name. */
				esc_html__( 'Genuine and compatible spare parts in the %s category. Use the search above or tap WhatsApp to ask about a part.', 'tt-products' ),
				esc_html( $term_name )
			) . '</p>',
		);
	}

	$pages[] = array(
		'title'   => __( 'Repairing Services', 'tt-products' ),
		'slug'    => 'repairing-services',
		'content' => tt_products_services_content(),
	);

	$pages[] = array(
		'title'   => __( 'Contact Us', 'tt-products' ),
		'slug'    => 'contact-us',
		'content' => tt_products_contact_content(),
	);

	return $pages;
}

/**
 * About page content.
 *
 * @return string
 */
function tt_products_about_content() {
	return '<p>' . esc_html__( 'TANVEER TRADERS supplies spare parts and repair services for air conditioners, refrigerators, washing machines, microwaves, water dispensers, geysers and general household electrical appliances.', 'tt-products' ) . '</p>'
		. '<p>' . esc_html__( 'Whether you need a single PCB, a thermostat, a fan motor or a technician at your door, we keep the common parts in stock and source the rest quickly. Every job is quoted before it starts.', 'tt-products' ) . '</p>'
		. '<h2>' . esc_html__( 'Why people call us', 'tt-products' ) . '</h2>'
		. '<ul>'
		. '<li>' . esc_html__( 'Genuine and compatible spare parts for all major brands', 'tt-products' ) . '</li>'
		. '<li>' . esc_html__( 'Fair, upfront prices — no surprise charges', 'tt-products' ) . '</li>'
		. '<li>' . esc_html__( 'Experienced technicians for on-site repairing', 'tt-products' ) . '</li>'
		. '<li>' . esc_html__( 'Fast WhatsApp replies with price and availability', 'tt-products' ) . '</li>'
		. '</ul>';
}

/**
 * Repairing Services page content (nine services, each with a WhatsApp button).
 *
 * @return string
 */
function tt_products_services_content() {
	$html  = '<p>' . esc_html__( 'Tap "Book Service" on any service below and the details will be sent to us on WhatsApp.', 'tt-products' ) . '</p>';
	$html .= '<div class="tt-services">';

	foreach ( tt_repair_services() as $service ) {
		$html .= '<div class="tt-service">';
		$html .= '<h3>' . esc_html( $service['title'] ) . '</h3>';
		$html .= '<p>' . esc_html( $service['desc'] ) . '</p>';
		$html .= '[tt_book_service service="' . esc_attr( $service['title'] ) . '"]';
		$html .= '</div>';
	}

	$html .= '</div>';

	return $html;
}

/**
 * Contact page content.
 *
 * Built from shortcodes so that editing Settings → Tanveer Traders updates
 * this page immediately — nothing is baked into the page at setup time.
 *
 * @return string
 */
function tt_products_contact_content() {
	return '[tt_contact]' . "\n\n" . '[tt_map]';
}

/* ---------------------------------------------------------------------------
 * Setup: pages, terms, menu
 * ------------------------------------------------------------------------ */

/**
 * Create or update all pages and make Home the front page.
 *
 * @return array<string, int> page slug => ID
 */
function tt_products_setup_pages() {
	$ids = array();

	foreach ( tt_products_page_definitions() as $def ) {
		$existing = get_page_by_path( $def['slug'], OBJECT, 'page' );
		$post_id  = $existing ? (int) $existing->ID : 0;

		$content = isset( $def['content'] ) ? $def['content'] : '';

		if ( $post_id ) {
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_title'   => $def['title'],
					'post_content' => $content,
					'post_status'  => 'publish',
				)
			);
		} else {
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_title'   => $def['title'],
					'post_name'    => $def['slug'],
					'post_content' => $content,
					'post_status'  => 'publish',
				)
			);
		}

		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}

		$ids[ $def['slug'] ] = (int) $post_id;

		// Meta: front page, all-products page, category term page.
		if ( ! empty( $def['front'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $post_id );
		}

		if ( isset( $def['meta'] ) ) {
			$value = $def['meta'];

			if ( 0 === strpos( $value, 'term:' ) ) {
				$term_name = substr( $value, 5 );
				$term      = get_term_by( 'name', $term_name, 'product_cat' );
				if ( ! $term ) {
					tt_products_ensure_default_categories();
					$term = get_term_by( 'name', $term_name, 'product_cat' );
				}
				$value = $term ? (string) $term->term_id : '';
			}

			if ( '' !== $value ) {
				update_post_meta( (int) $post_id, TT_PRODUCTS_PAGE_META, $value );
			}
		}

		if ( 'all-products' === $def['slug'] ) {
			update_option( 'tt_products_all_page_id', (int) $post_id );
		}

		tt_products_assign_post_language( (int) $post_id );
	}

	return $ids;
}

/**
 * Give new pages to Polylang's default language.
 *
 * @param int $post_id Post ID.
 */
function tt_products_assign_post_language( $post_id ) {
	if ( ! function_exists( 'pll_default_language' ) || ! function_exists( 'PLL' ) ) {
		return;
	}

	try {
		$pll = PLL();
		if ( isset( $pll->model ) && method_exists( $pll->model, 'set_post_language' ) ) {
			$current = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $post_id, 'slug' ) : '';
			if ( ! $current ) {
				$pll->model->set_post_language( (int) $post_id, pll_default_language() );
			}
		}
	} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Polylang may not be ready yet.
		return;
	}
}

/**
 * Build the primary menu automatically (idempotent).
 *
 * @return int Menu ID.
 */
function tt_products_setup_menu() {
	$menu_name = 'Primary';
	$menu      = wp_get_nav_menu_object( $menu_name );
	$menu_id   = $menu ? (int) $menu->term_id : wp_create_nav_menu( $menu_name );

	if ( is_wp_error( $menu_id ) || ! $menu_id ) {
		return 0;
	}

	$existing_items = wp_get_nav_menu_items( $menu_id );
	$existing       = array();
	$by_object      = array(); // Page ID => menu item ID (for items already in the menu).
	if ( $existing_items ) {
		foreach ( $existing_items as $item ) {
			$existing[] = $item->title;
			if ( 'page' === $item->object ) {
				$by_object[ (int) $item->object_id ] = (int) $item->ID;
			}
		}
	}

	$pages_by_slug = array();
	foreach ( tt_products_page_definitions() as $def ) {
		$page = get_page_by_path( $def['slug'], OBJECT, 'page' );
		if ( $page ) {
			$pages_by_slug[ $def['slug'] ] = (int) $page->ID;
		}
	}

	// Top level order.
	$order = array( 'home', 'about-us', 'all-products', 'repairing-services', 'contact-us' );

	/*
	 * menu-item-parent-id must be a MENU ITEM id (core stores it in
	 * _menu_item_menu_item_parent) — passing the page ID here was the bug
	 * that left the 7 categories un-nested. Returns the menu item ID.
	 */
	$add = function ( $slug, $parent = 0, $title = '' ) use ( &$existing, &$by_object, $pages_by_slug, $menu_id ) {
		if ( ! isset( $pages_by_slug[ $slug ] ) ) {
			return 0;
		}
		$page   = get_post( $pages_by_slug[ $slug ] );
		$label  = $title ? $title : ( $page ? $page->post_title : $slug );

		// Already in the menu by hand? Do not add it twice — just report its id.
		if ( in_array( $label, $existing, true ) ) {
			return isset( $by_object[ $pages_by_slug[ $slug ] ] ) ? $by_object[ $pages_by_slug[ $slug ] ] : 0;
		}

		$item_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-object-id' => $pages_by_slug[ $slug ],
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-title'     => $label,
				'menu-item-parent-id' => $parent,
				'menu-item-status'    => 'publish',
			)
		);
		$existing[] = $label;

		if ( $item_id && ! is_wp_error( $item_id ) ) {
			$by_object[ $pages_by_slug[ $slug ] ] = (int) $item_id;
			return (int) $item_id;
		}
		return 0;
	};

	$all_products_id = 0;
	foreach ( $order as $slug ) {
		$item_id = $add( $slug );
		if ( 'all-products' === $slug ) {
			$all_products_id = $item_id;
		}
	}

	// Category pages as children of All Products.
	$category_slugs = array(
		'ac-spare-parts-service',
		'refrigerator-spare-parts-service',
		'dispenser-parts-service',
		'oven-spare-parts-service',
		'washing-machine-parts-service',
		'automatic-machine-parts-service',
		'compressor-accessories',
		'electrical-spare-parts',
		'lights-bulbs-led',
		'wires-cables',
		'hardware-tools',
		'geyser-spare-parts-service',
	);
	foreach ( $category_slugs as $slug ) {
		$add( $slug, $all_products_id );
	}

	/*
	 * Repair pass: items created by the old buggy code (or re-parented by
	 * hand) get their parent corrected to the All Products menu item.
	 * Idempotent — only writes when the stored parent differs.
	 */
	if ( $all_products_id && $existing_items ) {
		$category_page_ids = array();
		foreach ( $category_slugs as $slug ) {
			if ( isset( $pages_by_slug[ $slug ] ) ) {
				$category_page_ids[] = $pages_by_slug[ $slug ];
			}
		}
		foreach ( $existing_items as $item ) {
			if ( 'page' !== $item->object || ! in_array( (int) $item->object_id, $category_page_ids, true ) ) {
				continue;
			}
			if ( (string) (int) $item->menu_item_parent === (string) $all_products_id ) {
				continue;
			}
			// Same write core performs for menu-item-parent-id.
			update_post_meta( (int) $item->ID, '_menu_item_menu_item_parent', (string) $all_products_id );
		}
	}

	// Assign to the theme's primary location.
	$locations       = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );

	return $menu_id;
}

/**
 * One-time, idempotent repair of the primary menu after the parent-id fix.
 *
 * Runs on the first admin request after the update: re-runs the (safe,
 * duplicate-proof) menu builder so the 7 category pages nest under
 * "All Products" instead of cluttering the top level. Never runs for
 * non-admins, never runs twice.
 */
function tt_products_repair_menu_once() {
	if ( get_option( 'tt_products_menu_repaired' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	tt_products_setup_menu();
	update_option( 'tt_products_menu_repaired', 1 );
}
add_action( 'admin_init', 'tt_products_repair_menu_once' );

/**
 * Run the full setup (pages + menu + categories + rewrites).
 *
 * @return string Human readable summary.
 */
function tt_products_run_setup() {
	tt_products_register_post_types();
	$terms = tt_products_ensure_default_categories();
	tt_products_consolidate_categories();
	$pages = tt_products_setup_pages();
	$menu  = tt_products_setup_menu();
	flush_rewrite_rules();

	return sprintf(
		/* translators: 1: number of pages, 2: number of categories, 3: menu ID */
		__( 'Setup complete: %1$d pages, %2$d new categories, menu #%3$d created. Visit your site to check it.', 'tt-products' ),
		count( $pages ),
		$terms,
		$menu
	);
}

/**
 * Consolidate duplicate categories from older versions into the 12
 * canonical categories. Moves all products from old terms to their new
 * equivalents, then deletes the now-empty old terms.
 *
 * Old → New mapping (by slug and by name):
 *   ac-hvac-spare-parts / ac-spare-parts → ac-spare-parts-service
 *   automatic-machine-parts / automatic-washing-machine-parts → automatic-machine-parts-service
 *   microwave-oven-spare-parts → oven-spare-parts-service
 *   refrigerator-refrigeration-parts / refrigerator-parts → refrigerator-spare-parts-service
 *   electrical-accessories → electrical-spare-parts
 *   geyser-spare-parts / geyser-accessories → geyser-spare-parts-service
 *   dispenser-parts → dispenser-parts-service
 *   washing-machine-parts → washing-machine-parts-service
 *   wires-cables → wires-cables
 *   hardware-tools → hardware-tools
 *   lights-bulbs-led → lights-bulbs-led
 *   compressor-accessories → compressor-accessories
 */
function tt_products_consolidate_categories() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}

	$merge_map = array(
		'ac-hvac-spare-parts'             => 'ac-spare-parts-service',
		'ac-spare-parts'                  => 'ac-spare-parts-service',
		'automatic-machine-parts'         => 'automatic-machine-parts-service',
		'automatic-washing-machine-parts' => 'automatic-machine-parts-service',
		'microwave-oven-spare-parts'      => 'oven-spare-parts-service',
		'refrigerator-refrigeration-parts'=> 'refrigerator-spare-parts-service',
		'refrigerator-parts'              => 'refrigerator-spare-parts-service',
		'electrical-accessories'          => 'electrical-spare-parts',
		'geyser-spare-parts'              => 'geyser-spare-parts-service',
		'geyser-accessories'              => 'geyser-spare-parts-service',
		'dispenser-parts'                 => 'dispenser-parts-service',
		'washing-machine-parts'           => 'washing-machine-parts-service',
		'wires-cables'                    => 'wires-cables',
		'hardware-tools'                  => 'hardware-tools',
		'lights-bulbs-led'                => 'lights-bulbs-led',
		'compressor-accessories'          => 'compressor-accessories',
	);

	foreach ( $merge_map as $old_slug => $new_slug ) {
		$old_term = get_term_by( 'slug', $old_slug, 'product_cat' );
		$new_term = get_term_by( 'slug', $new_slug, 'product_cat' );

		if ( ! $old_term || is_wp_error( $old_term ) ) {
			continue;
		}
		if ( ! $new_term || is_wp_error( $new_term ) ) {
			continue;
		}
		if ( $old_term->term_id === $new_term->term_id ) {
			continue;
		}

		// Move all products from the old term to the new term.
		$products = get_posts(
			array(
				'post_type'      => 'product',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => array(
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => $old_term->term_id,
					),
				),
			)
		);

		foreach ( (array) $products as $product_id ) {
			wp_set_post_terms(
				(int) $product_id,
				array( (int) $new_term->term_id ),
				'product_cat',
				true
			);
		}

		// Delete the old term only when no products remain assigned to it.
		$remaining = get_posts(
			array(
				'post_type'      => 'product',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'tax_query'      => array(
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => $old_term->term_id,
					),
				),
			)
		);

		if ( empty( $remaining ) ) {
			wp_delete_term( (int) $old_term->term_id, 'product_cat' );
		}
	}
}

/* ---------------------------------------------------------------------------
 * Demo content
 * ------------------------------------------------------------------------ */

/**
 * Demo products: 3 per category.
 *
 * @return array<string, array<int, array<string, string>>>
 */
function tt_products_demo_data() {
	return array();
}

/**
 * Get (or create) a category picture for a demo product.
 *
 * Sources the category photo from the theme
 * (assets/img/categories/<slug>.jpg, then .png, then
 * placeholder-spare-part) — real stock photos, not generated graphics.
 *
 * @param int    $index     Category index (0-based, cache key only).
 * @param string $term_name Category name.
 * @return int Attachment ID (0 on failure).
 */
function tt_products_placeholder_image( $index, $term_name ) {
	$option_key = 'tt_demo_image_' . $index;
	$cached     = (int) get_option( $option_key, 0 );

	if ( $cached && get_post( $cached ) ) {
		// Only trust the cache when it points at a brand category import —
		// options written by older versions held the removed generated graphic.
		$cached_file = (string) get_post_meta( $cached, '_wp_attached_file', true );
		if ( 0 === strpos( $cached_file, 'tt-category-' ) ) {
			return $cached;
		}
	}

	$rel_dir = 'assets/img/categories/';
	$slug    = sanitize_title( $term_name );

	// Photos ship as .jpg (page-weight limit); older packs used .png.
	// Prefer the photo, fall back to the PNG, then to the placeholder.
	$candidates = array(
		$rel_dir . $slug . '.jpg',
		$rel_dir . $slug . '.png',
		$rel_dir . 'placeholder-spare-part.jpg',
		$rel_dir . 'placeholder-spare-part.png',
	);

	$relative = '';
	$path     = '';
	foreach ( $candidates as $candidate ) {
		$try = get_stylesheet_directory() . '/' . $candidate;
		if ( file_exists( $try ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file existence check.
			$relative = $candidate;
			$path     = $try;
			break;
		}
	}

	if ( '' === $path ) {
		return 0;
	}

	$is_jpg     = ( '.jpg' === substr( $relative, -4 ) );
	$mime_type  = $is_jpg ? 'image/jpeg' : 'image/png';
	$ext        = $is_jpg ? 'jpg' : 'png';

	$upload = wp_upload_bits( 'tt-category-' . $slug . '.' . $ext, null, file_get_contents( $path ) );
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => $mime_type,
			'post_title'     => sprintf(
				/* translators: %s: category name. */
				__( 'Demo picture: %s', 'tt-products' ),
				$term_name
			),
			'post_status'    => 'inherit',
		),
		$upload['file']
	);

	if ( ! $attachment_id || is_wp_error( $attachment_id ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );

	update_option( $option_key, (int) $attachment_id );

	return (int) $attachment_id;
}

/**
 * Create 3 demo products per category (clearly marked, easy to delete).
 *
 * @return int Number of products created.
 */
function tt_products_create_demo_products() {
	if ( ! post_type_exists( 'product' ) ) {
		return 0;
	}

	tt_products_ensure_default_categories();

	$data   = tt_products_demo_data();
	$created = 0;
	$index  = 0;

	foreach ( $data as $category_name => $products ) {
		$term = get_term_by( 'name', $category_name, 'product_cat' );
		if ( ! $term ) {
			continue;
		}

		$image_id = tt_products_placeholder_image( $index, $category_name );
		$index++;

		foreach ( $products as $item ) {
			if ( get_page_by_path( sanitize_title( $item['name'] ), OBJECT, 'product' ) ) {
				continue; // Already created.
			}

			$post_id = wp_insert_post(
				array(
					'post_type'    => 'product',
					'post_title'   => $item['name'],
					'post_name'    => sanitize_title( $item['name'] ),
					'post_status'  => 'publish',
					'post_content' => '<p><strong>'
						. esc_html__( 'DEMO ITEM - created by the setup tool. Delete it when you add your real product.', 'tt-products' )
						. '</strong></p><p>'
						. sprintf(
							/* translators: %s: category name. */
							esc_html__( 'This is sample content for the %s category. Replace the picture, price and specifications with your own.', 'tt-products' ),
							esc_html( $category_name )
						)
						. '</p>',
				)
			);

			if ( ! $post_id || is_wp_error( $post_id ) ) {
				continue;
			}

			wp_set_object_terms( (int) $post_id, (int) $term->term_id, 'product_cat' );

			update_post_meta( (int) $post_id, '_tt_product_stock', 'in_stock' );
			update_post_meta( (int) $post_id, '_tt_product_specs', $item['specs'] );
			update_post_meta( (int) $post_id, '_tt_demo', '1' );

			if ( $image_id ) {
				set_post_thumbnail( (int) $post_id, $image_id );
			}

			$created++;
		}
	}

	if ( $created ) {
		update_option( 'tt_demo_products_exist', '1' );
	}

	return $created;
}

/**
 * Delete every demo product (and nothing else).
 *
 * Only posts carrying the _tt_demo flag are removed — the legacy
 * _tt_demo_item flag written by older versions counts as the same flag.
 * Products the owner added themselves are never touched.
 *
 * @return int Number deleted.
 */
function tt_products_delete_demo_products() {
	$deleted = 0;
	$page    = 1;

	// Page through the results so even a very large demo set is cleared.
	do {
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'paged'          => $page,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'   => '_tt_demo',
						'value' => '1',
					),
					array(
						'key'   => '_tt_demo_item',
						'value' => '1',
					),
				),
			)
		);

		foreach ( $query->posts as $post_id ) {
			if ( wp_delete_post( (int) $post_id, true ) ) {
				$deleted++;
			}
		}

		$page++;
	} while ( ! empty( $query->posts ) && $page < 100 );

	if ( ! $deleted ) {
		delete_option( 'tt_demo_products_exist' );
	}

	return $deleted;
}

/* ---------------------------------------------------------------------------
 * Owner-facing Setup screen
 * ------------------------------------------------------------------------ */

/**
 * Add the Setup screen under Products.
 */
function tt_products_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=product',
		__( 'Setup', 'tt-products' ),
		__( 'Setup', 'tt-products' ),
		'manage_options',
		'tt-products-setup',
		'tt_products_render_setup_page'
	);
}
add_action( 'admin_menu', 'tt_products_admin_menu' );

/**
 * Setup screen.
 */
function tt_products_render_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$demo_count = (int) wp_count_posts( 'product' )->publish;
	$has_demo   = '1' === (string) get_option( 'tt_demo_products_exist', '0' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Tanveer Traders - site setup', 'tt-products' ); ?></h1>

		<div class="notice notice-success"><p>
			<?php esc_html_e( 'Everything on this page is safe to run more than once.', 'tt-products' ); ?>
		</p></div>

		<h2><?php esc_html_e( 'Step 1: pages and menu', 'tt-products' ); ?></h2>
		<p>
			<?php esc_html_e( 'Creates Home, About Us, All Products, the seven category pages, Repairing Services and Contact Us, builds the main menu and makes Home your front page.', 'tt-products' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tt_products_setup">
			<?php wp_nonce_field( 'tt_products_setup' ); ?>
			<?php submit_button( __( 'Create pages and menu', 'tt-products' ), 'primary', 'submit', false ); ?>
		</form>

		<h2><?php esc_html_e( 'Step 2: demo products', 'tt-products' ); ?></h2>
		<p>
			<?php esc_html_e( 'Demo products are disabled on this live site. Use Products → Import to add your real products from a CSV file.', 'tt-products' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
			<input type="hidden" name="action" value="tt_import_demo_delete">
			<?php wp_nonce_field( 'tt_import_demo_delete' ); ?>
			<?php submit_button( __( 'Delete any leftover demo products', 'tt-products' ), 'delete submit-button-destructive', 'submit', false ); ?>
		</form>

		<?php if ( $has_demo ) : ?>
			<p class="description"><?php esc_html_e( 'Demo products exist on this site - look for the red DEMO tag in the product list.', 'tt-products' ); ?></p>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Step 3: business & WhatsApp settings', 'tt-products' ); ?></h2>
		<p>
			<?php esc_html_e( 'Your phone number, address, Google Map, business hours and the WhatsApp number and messages are all edited on one page:', 'tt-products' ); ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'options-general.php?page=tt-settings' ) ); ?>">
				<?php esc_html_e( 'Open Settings → Tanveer Traders', 'tt-products' ); ?>
			</a>
		</p>

		<h2><?php esc_html_e( 'After setup', 'tt-products' ); ?></h2>
		<ul style="list-style:disc;padding-inline-start:1.25rem">
			<li><?php esc_html_e( 'Install Polylang, then add Urdu and translate the pages with Polylang.', 'tt-products' ); ?></li>
			<li><?php esc_html_e( 'Open Settings → Tanveer Traders to check the address, map and phone number.', 'tt-products' ); ?></li>
			<li><?php esc_html_e( 'Delete the demo products once your real products are in.', 'tt-products' ); ?></li>
		</ul>
	</div>
	<?php
}

/**
 * Handle the setup button.
 */
function tt_products_handle_setup() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'tt_products_setup' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}

	$message = tt_products_run_setup();

	wp_safe_redirect( add_query_arg( array( 'page' => 'tt-products-setup', 'tt_msg' => rawurlencode( $message ) ), admin_url( 'edit.php?post_type=product' ) ) );
	exit;
}
add_action( 'admin_post_tt_products_setup', 'tt_products_handle_setup' );

/**
 * Handle the demo products button.
 */
function tt_products_handle_demo() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'tt_products_demo' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}

	$count = tt_products_create_demo_products();

	$message = sprintf(
		/* translators: %d: number of products. */
		__( '%d demo products created.', 'tt-products' ),
		$count
	);

	wp_safe_redirect( add_query_arg( array( 'page' => 'tt-products-setup', 'tt_msg' => rawurlencode( $message ) ), admin_url( 'edit.php?post_type=product' ) ) );
	exit;
}
add_action( 'admin_post_tt_products_demo', 'tt_products_handle_demo' );

/**
 * Handle the delete demo button.
 */
function tt_products_handle_demo_delete() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'tt_products_demo_delete' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}

	$count   = tt_products_delete_demo_products();
	$message = sprintf(
		/* translators: %d: number of products. */
		__( '%d demo products deleted.', 'tt-products' ),
		$count
	);

	wp_safe_redirect( add_query_arg( array( 'page' => 'tt-products-setup', 'tt_msg' => rawurlencode( $message ) ), admin_url( 'edit.php?post_type=product' ) ) );
	exit;
}
add_action( 'admin_post_tt_products_demo_delete', 'tt_products_handle_demo_delete' );

/**
 * Show the result message on the setup screen.
 */
function tt_products_setup_admin_notice() {
	if ( ! isset( $_GET['tt_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return;
	}
	if ( ! isset( $_GET['page'] ) || 'tt-products-setup' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}

	printf(
		'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
		esc_html( sanitize_text_field( wp_unslash( $_GET['tt_msg'] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	);
}
add_action( 'admin_notices', 'tt_products_setup_admin_notice' );

/* ---------------------------------------------------------------------------
 * WP-CLI
 * ------------------------------------------------------------------------ */

/**
 * WP-CLI commands: wp tt setup | wp tt demo | wp tt demo-delete | wp tt categories
 */
class TT_Products_CLI {

	/**
	 * Create pages, menu and categories.
	 *
	 * ## EXAMPLES
	 *
	 *     wp tt setup
	 *
	 * @param array $args       Args.
	 * @param array $assoc_args Assoc args.
	 */
	public function setup( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI signature.
		WP_CLI::success( tt_products_run_setup() );
	}

	/**
	 * Create 3 demo products per category.
	 *
	 * ## EXAMPLES
	 *
	 *     wp tt demo
	 *
	 * @param array $args       Args.
	 * @param array $assoc_args Assoc args.
	 */
	public function demo( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI signature.
		$count = tt_products_create_demo_products();
		WP_CLI::success( sprintf( '%d demo products created.', $count ) );
	}

	/**
	 * Delete all demo products.
	 *
	 * ## EXAMPLES
	 *
	 *     wp tt demo-delete
	 *
	 * @param array $args       Args.
	 * @param array $assoc_args Assoc args.
	 */
	public function demo_delete( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI signature.
		$count = tt_products_delete_demo_products();
		WP_CLI::success( sprintf( '%d demo products deleted.', $count ) );
	}

	/**
	 * Make sure the seven default categories exist.
	 *
	 * ## EXAMPLES
	 *
	 *     wp tt categories
	 *
	 * @param array $args       Args.
	 * @param array $assoc_args Assoc args.
	 */
	public function categories( $args, $assoc_args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP-CLI signature.
		$count = tt_products_ensure_default_categories();
		WP_CLI::success( sprintf( '%d categories created.', $count ) );
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'tt', 'TT_Products_CLI' );
}
