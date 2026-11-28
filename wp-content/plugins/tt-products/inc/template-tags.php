<?php
/**
 * Template tags: product cards, grids, WhatsApp price prompt, stock/specs
 * output.
 *
 * @package TT_Products
 */

/**
 * Local category picture URL for a product_cat slug (theme asset).
 *
 * Looks for assets/img/categories/<slug>.jpg (photos) then .png inside the
 * active theme.
 * Nothing is hotlinked — every file lives in the site's own assets.
 *
 * @param string $slug Category slug.
 * @return string URL or '' when the theme has no matching file.
 */
function tt_category_image_url( $slug ) {
	$slug = sanitize_title( (string) $slug );
	if ( '' === $slug ) {
		return '';
	}

	static $cache = array();
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}

	// Map new leaflet category slugs to existing theme category images.
	$slug_map = array(
		'ac-spare-parts-service'             => 'ac-hvac-spare-parts',
		'refrigerator-spare-parts-service'   => 'refrigerator-refrigeration-parts',
		'dispenser-parts-service'            => 'water-dispenser-spare-parts',
		'oven-spare-parts-service'           => 'microwave-oven-spare-parts',
		'washing-machine-parts-service'      => 'automatic-washing-machine-parts',
		'automatic-machine-parts-service'    => 'automatic-washing-machine-parts',
		'compressor-accessories'             => 'geyser-spare-parts',
		'electrical-spare-parts'             => 'electrical-accessories',
		'lights-bulbs-led'                   => 'placeholder-spare-part',
		'wires-cables'                       => 'placeholder-spare-part',
		'hardware-tools'                     => 'placeholder-spare-part',
		'geyser-spare-parts-service'         => 'geyser-spare-parts',
	);
	if ( isset( $slug_map[ $slug ] ) ) {
		$slug = $slug_map[ $slug ];
	}

	// Photos ship as .jpg (150 KB page-weight limit), older packs as .png.
	$relative = 'assets/img/categories/' . $slug . '.jpg';
	$path     = get_stylesheet_directory() . '/' . $relative;

	if ( ! file_exists( $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file existence check.
		$relative = 'assets/img/categories/' . $slug . '.png';
		$path     = get_stylesheet_directory() . '/' . $relative;
	}

	$cache[ $slug ] = file_exists( $path ) // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file existence check.
		? get_stylesheet_directory_uri() . '/' . $relative
		: '';

	return $cache[ $slug ];
}

/**
 * Picture shown when a product has no featured image: the image of its
 * product_cat (matched by slug), else the generic spare-part placeholder.
 *
 * @param int $post_id Post ID.
 * @return string URL or '' (the caller then falls back to the SVG placeholder).
 */
function tt_product_fallback_image_url( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();

	$terms = get_the_terms( $post_id, 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			$url = tt_category_image_url( $term->slug );
			if ( '' !== $url ) {
				return $url;
			}
		}
	}

	return tt_category_image_url( 'placeholder-spare-part' );
}

/**
 * "Price on WhatsApp" prompt.
 *
 * Prices are never published: the spot where a price would sit (product
 * card and single product page) is instead a direct link to the WhatsApp
 * chat for that product.
 *
 * @param int $post_id Post ID.
 * @return string Anchor markup.
 */
function tt_product_price_whatsapp_link( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return sprintf(
		'<a class="tt-product__price tt-product__price--wa" href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
		esc_url( tt_whatsapp_link( $post_id ) ),
		esc_html__( 'Ask on WhatsApp', 'tt-products' )
	);
}

/**
 * Product stock value.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function tt_product_stock( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$value   = (string) get_post_meta( $post_id, '_tt_product_stock', true );
	$options = tt_product_stock_options();
	return isset( $options[ $value ] ) ? $value : 'in_stock';
}

/**
 * Short specs, one per line.
 *
 * @param int $post_id Post ID.
 * @return string[]
 */
function tt_product_specs( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$raw     = (string) get_post_meta( $post_id, '_tt_product_specs', true );
	$lines   = preg_split( '/\r\n|\r|\n/', $raw );
	$lines   = array_filter( array_map( 'trim', array_map( 'strval', (array) $lines ) ) );

	return array_values( $lines );
}

/**
 * CSS class for a stock value.
 *
 * @param string $value Stock value.
 * @return string
 */
function tt_product_stock_class( $value ) {
	$map = array(
		'in_stock'    => 'is-instock',
		'on_order'    => 'is-onorder',
		'backorder'   => 'is-backorder',
		'out_of_stock' => 'is-outofstock',
	);
	return isset( $map[ $value ] ) ? $map[ $value ] : 'is-instock';
}

/**
 * Neutral placeholder for a product without a picture: a plain light-grey
 * box with a generic "image" glyph. Deliberately NOT the TANVEER TRADERS
 * demo graphic and not a letter badge.
 *
 * @param string $size 'card' (small) or 'lg' (single product page).
 * @return string Inline SVG markup.
 */
function tt_product_placeholder_svg( $size = 'card' ) {
	$cls = 'lg' === $size ? ' tt-product__placeholder--lg' : '';

	return '<span class="tt-product__placeholder' . $cls . '" aria-hidden="true">'
		. '<svg class="tt-product__placeholder-icon" viewBox="0 0 64 64" width="64" height="64" focusable="false" aria-hidden="true">'
		. '<rect x="8" y="12" width="48" height="40" rx="5" fill="none" stroke="currentColor" stroke-width="3"/>'
		. '<circle cx="23" cy="26" r="5" fill="currentColor"/>'
		. '<path d="M12 45l13-13 9 9 7-7 11 11" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
		. '</svg></span>';
}

/**
 * All pictures for one product: the featured image first, then every other
 * image attached to the post (used by the single-page gallery).
 *
 * @param int $post_id Post ID.
 * @return int[] Attachment IDs.
 */
function tt_product_gallery_ids( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$ids     = array();

	$thumbnail_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumbnail_id ) {
		$ids[] = $thumbnail_id;
	}

	$attached = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'post_status'    => 'inherit',
			'post_parent'    => $post_id,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'numberposts'    => 20,
			'fields'         => 'ids',
		)
	);

	foreach ( (array) $attached as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		if ( $attachment_id && ! in_array( $attachment_id, $ids, true ) ) {
			$ids[] = $attachment_id;
		}
	}

	return $ids;
}

/**
 * Single product card.
 *
 * The picture sits in a fixed 1:1 box (object-fit: cover, lazy, explicit
 * width/height); products without a picture get the neutral placeholder.
 *
 * @param int $post_id Post ID.
 */
function tt_product_card( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$post    = get_post( $post_id );
	if ( ! $post ) {
		return;
	}

	$stock = tt_product_stock( $post_id );
	$terms = get_the_terms( $post_id, 'product_cat' );
	$term  = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
	$title = get_the_title( $post_id );
	?>
	<li class="tt-product <?php echo esc_attr( tt_product_stock_class( $stock ) ); ?>">
		<a class="tt-product__thumb" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" tabindex="-1" aria-hidden="true">
			<?php if ( has_post_thumbnail( $post_id ) ) : ?>
				<?php
				echo get_the_post_thumbnail(
					$post_id,
					'medium_large',
					array(
						'loading'  => 'lazy',
						'decoding' => 'async',
						'alt'      => esc_attr( $title ),
						'sizes'    => '(min-width: 900px) 33vw, (min-width: 640px) 50vw, 100vw',
					)
				);
				?>
			<?php else : ?>
				<?php
				// No featured image: category picture (by slug), else placeholder.
				$tt_fallback = tt_product_fallback_image_url( $post_id );
				if ( '' !== $tt_fallback ) {
					printf(
						'<img class="tt-product__fbimg" src="%s" width="800" height="800" alt="%s" loading="lazy" decoding="async">',
						esc_url( $tt_fallback ),
						esc_attr( $title )
					);
				} else {
					echo tt_product_placeholder_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built above.
				}
				?>
			<?php endif; ?>
		</a>

		<div class="tt-product__body">
			<?php if ( $term ) : ?>
				<a class="tt-product__cat" href="<?php echo esc_url( get_term_link( $term ) ); ?>">
					<?php echo esc_html( $term->name ); ?>
				</a>
			<?php endif; ?>

			<h3 class="tt-product__title">
				<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a>
			</h3>

			<div class="tt-product__meta">
				<?php echo tt_product_price_whatsapp_link( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in the template tag. ?>
				<span class="tt-product__stock"><?php echo esc_html( tt_product_stock_label( $stock ) ); ?></span>
			</div>

			<?php
			// Two-line description preview (clamped by CSS); empty for
			// products saved without a description — the <p> is then skipped.
			$tt_excerpt = trim( wp_strip_all_tags( get_the_excerpt( $post_id ) ) );
			if ( '' !== $tt_excerpt ) {
				$tt_excerpt = wp_trim_words( $tt_excerpt, 26, '…' );
				printf(
					'<p class="tt-product__excerpt">%s</p>',
					esc_html( $tt_excerpt )
				);
			}
			?>

			<div class="tt-product__actions">
				<a class="tt-btn tt-btn--outline" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
					<?php esc_html_e( 'Details', 'tt-products' ); ?>
				</a>
				<a class="tt-btn tt-btn--whatsapp" href="<?php echo esc_url( tt_whatsapp_link( $post_id ) ); ?>"
					target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'WhatsApp', 'tt-products' ); ?>
				</a>
			</div>
		</div>
	</li>
	<?php
}

/**
 * Output a product grid + pagination for any query.
 *
 * @param WP_Query $query Query with products.
 * @param array    $args  Optional. extra args.
 */
function tt_products_grid( $query, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'class'      => 'tt-products',
			'pagination' => true,
		)
	);

	if ( ! $query instanceof WP_Query || ! $query->have_posts() ) {
		echo '<p class="tt-products__empty">' . esc_html__( 'No products found yet. Check back soon — or message us on WhatsApp and we will source it for you.', 'tt-products' ) . '</p>';
		echo '<a class="tt-btn tt-btn--whatsapp" href="' . esc_url( tt_whatsapp_general_link() ) . '" target="_blank" rel="noopener noreferrer">'
			. esc_html__( 'Ask on WhatsApp', 'tt-products' ) . '</a>';
		return;
	}

	printf( '<ul class="%s columns-3">', esc_attr( $args['class'] ) );
	while ( $query->have_posts() ) {
		$query->the_post();
		tt_product_card( get_the_ID() );
	}
	echo '</ul>';

	if ( $args['pagination'] ) {
		tt_products_pagination( $query );
	}

	wp_reset_postdata();
}

/**
 * Pagination for a query (uses the theme's .nav-links styling).
 *
 * @param WP_Query $query Query.
 */
function tt_products_pagination( $query ) {
	if ( ! $query instanceof WP_Query || $query->max_num_pages < 2 ) {
		return;
	}

	$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

	$links = paginate_links(
		array(
			'total'     => (int) $query->max_num_pages,
			'current'   => $paged,
			'prev_text' => __( '&larr; Previous', 'tt-products' ),
			'next_text' => __( 'Next &rarr;', 'tt-products' ),
			'type'      => 'plain',
		)
	);

	if ( ! $links ) {
		return;
	}

	echo '<nav class="navigation pagination tt-pagination" aria-label="' . esc_attr__( 'Products', 'tt-products' ) . '">';
	echo '<div class="nav-links">' . wp_kses_post( $links ) . '</div>';
	echo '</nav>';
}

/**
 * Product archive (/products/) grid using the main query.
 */
function tt_products_render_archive() {
	global $wp_query;

	tt_products_grid(
		$wp_query,
		array( 'pagination' => true )
	);
}

/**
 * Grid for one product_cat term.
 *
 * @param int        $term_id Term ID.
 * @param array|null $paged_query Optional pre-built query.
 */
function tt_products_render_term( $term_id, $paged_query = null ) {
	$term = get_term( (int) $term_id, 'product_cat' );
	if ( ! $term || is_wp_error( $term ) ) {
		return;
	}

	if ( $paged_query instanceof WP_Query ) {
		tt_products_grid( $paged_query );
		return;
	}

	$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	$query = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'paged'          => $paged,
			'tax_query'      => array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => (int) $term_id,
				),
			),
		)
	);

	tt_products_grid( $query );
}

/**
 * Mark single-product pages so the theme's sticky call bar can step aside
 * for the product-specific WhatsApp bar.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function tt_products_single_body_class( $classes ) {
	if ( is_singular( 'product' ) ) {
		$classes[] = 'tt-single-product';
	}
	return $classes;
}
add_filter( 'body_class', 'tt_products_single_body_class' );

/**
 * The full single-product body: gallery with thumbnails, WhatsApp price
 * prompt, stock, specs, content, WhatsApp. Used by the theme's single-product.php.
 */
function tt_products_render_single() {
	while ( have_posts() ) {
		the_post();

		$post_id  = get_the_ID();
		$stock    = tt_product_stock( $post_id );
		$specs    = tt_product_specs( $post_id );
		$terms    = get_the_terms( $post_id, 'product_cat' );
		$category = ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null;
		$title    = get_the_title( $post_id );
		$gallery  = tt_product_gallery_ids( $post_id );
		$main_id  = $gallery ? (int) $gallery[0] : 0;
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'tt-product-single' ); ?>>
			<div class="tt-product-single__grid">
				<div class="tt-product-single__media tt-gallery" data-tt-gallery>
					<div class="tt-gallery__stage">
						<?php if ( $main_id ) : ?>
							<?php
							echo wp_get_attachment_image(
								$main_id,
								'large',
								false,
								array(
									'class'         => 'tt-gallery__main',
									'loading'       => 'eager',
									'fetchpriority' => 'high',
									'alt'           => esc_attr( $title ),
								)
							);
							?>
						<?php else : ?>
							<?php
							// No picture at all: the category graphic keeps the 1:1 stage filled.
							$tt_fallback = tt_product_fallback_image_url( $post_id );
							if ( '' !== $tt_fallback ) {
								printf(
									'<img class="tt-gallery__main tt-gallery__fallback" src="%s" width="800" height="800" alt="%s" loading="lazy" decoding="async">',
									esc_url( $tt_fallback ),
									esc_attr( $title )
								);
							} else {
								echo tt_product_placeholder_svg( 'lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built above.
							}
							?>
						<?php endif; ?>
					</div>

					<?php if ( count( $gallery ) > 1 ) : ?>
						<ul class="tt-gallery__thumbs">
							<?php foreach ( $gallery as $i => $image_id ) : ?>
								<?php
								$full = wp_get_attachment_image_src( $image_id, 'large' );
								if ( ! $full ) {
									continue;
								}
								?>
								<li>
									<button type="button"
										class="tt-gallery__thumb<?php echo 0 === $i ? ' is-active' : ''; ?>"
										data-full="<?php echo esc_url( $full[0] ); ?>"
										aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>"
										aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image number. */ __( 'Show picture %d', 'tt-products' ), $i + 1 ) ); ?>">
										<?php
										echo wp_get_attachment_image(
											$image_id,
											'thumbnail',
											false,
											array(
												'alt'     => $title,
												'loading' => 'lazy',
												'decoding' => 'async',
											)
										);
										?>
									</button>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<div class="tt-product-single__info">
					<?php if ( $category ) : ?>
						<a class="tt-product__cat" href="<?php echo esc_url( get_term_link( $category ) ); ?>">
							<?php echo esc_html( $category->name ); ?>
						</a>
					<?php endif; ?>

					<?php the_title( '<h1 class="tt-product-single__title">', '</h1>' ); ?>

					<p class="tt-product-single__price">
						<?php echo tt_product_price_whatsapp_link( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped in the template tag. ?>
					</p>

					<p class="tt-product-single__stock <?php echo esc_attr( tt_product_stock_class( $stock ) ); ?>">
						<?php echo esc_html( tt_product_stock_label( $stock ) ); ?>
					</p>

					<div class="tt-product-single__actions">
						<a class="tt-btn tt-btn--whatsapp" href="<?php echo esc_url( tt_whatsapp_link( $post_id ) ); ?>"
							target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Ask about this product on WhatsApp', 'tt-products' ); ?>
						</a>
						<a class="tt-btn tt-btn--outline" href="<?php echo esc_url( tt_products_shop_url() ); ?>">
							<?php esc_html_e( 'All products', 'tt-products' ); ?>
						</a>
					</div>

					<?php if ( $specs ) : ?>
						<h2 class="tt-product-single__specs-title"><?php esc_html_e( 'Short specifications', 'tt-products' ); ?></h2>
						<table class="tt-product-single__specs">
							<tbody>
								<?php foreach ( $specs as $spec ) : ?>
									<?php if ( false !== strpos( $spec, ':' ) ) : ?>
										<?php list( $label, $value ) = array_map( 'trim', explode( ':', $spec, 2 ) ); ?>
										<tr>
											<th scope="row"><?php echo esc_html( $label ); ?></th>
											<td><?php echo esc_html( $value ); ?></td>
										</tr>
									<?php else : ?>
										<tr>
											<td colspan="2"><?php echo esc_html( $spec ); ?></td>
										</tr>
									<?php endif; ?>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			</div>

			<div class="tt-product-single__content">
				<?php the_content(); ?>
			</div>

			<?php
			// Related products: same category first, four items, current excluded.
			$tt_related_args = array(
				'post_type'           => 'product',
				'post_status'         => 'publish',
				'posts_per_page'      => 4,
				'post__not_in'        => array( $post_id ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			);
			if ( $category ) {
				$tt_related_args['tax_query'] = array(
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => (int) $category->term_id,
					),
				);
			}

			$tt_related = new WP_Query( $tt_related_args );

			// Too few in this category? Fall back to any other product.
			if ( $tt_related->post_count < 2 && ! empty( $tt_related_args['tax_query'] ) ) {
				unset( $tt_related_args['tax_query'] );
				$tt_related = new WP_Query( $tt_related_args );
			}
			?>
			<?php if ( $tt_related->have_posts() ) : ?>
				<section class="tt-product-single__related">
					<h2><?php esc_html_e( 'Related products', 'tt-products' ); ?></h2>
					<?php tt_products_grid( $tt_related, array( 'pagination' => false ) ); ?>
				</section>
			<?php endif; ?>
			<?php wp_reset_postdata(); ?>
		</article>

		<?php if ( count( $gallery ) > 1 ) : ?>
			<script>
			(function () {
				var gallery = document.querySelector('[data-tt-gallery]');
				if (!gallery) { return; }
				var main = gallery.querySelector('.tt-gallery__main');
				var thumbs = gallery.querySelectorAll('.tt-gallery__thumb');
				for (var i = 0; i < thumbs.length; i++) {
					thumbs[i].addEventListener('click', function () {
						var src = this.getAttribute('data-full');
						if (!main || !src) { return; }
						main.src = src;
						for (var j = 0; j < thumbs.length; j++) {
							thumbs[j].classList.remove('is-active');
							thumbs[j].setAttribute('aria-pressed', 'false');
						}
						this.classList.add('is-active');
						this.setAttribute('aria-pressed', 'true');
					});
				}
			})();
			</script>
		<?php endif; ?>

		<!-- Sticky WhatsApp bar: one tap away on mobile -->
		<div class="tt-wa-sticky" role="navigation" aria-label="<?php esc_attr_e( 'Quick contact', 'tt-products' ); ?>">
			<a class="tt-btn tt-btn--whatsapp" href="<?php echo esc_url( tt_whatsapp_link( $post_id ) ); ?>"
				target="_blank" rel="noopener noreferrer">
				<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3.1.8.8-3-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.6-6.1c-.3-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1-.2.3-.6.8-.8 1-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.4-3c-.3-.4 0-.6.1-.8l.4-.5c.1-.2.1-.3.2-.5s0-.4 0-.5c-.1-.1-.6-1.4-.8-1.9-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.6-.3z"/></svg>
				<?php esc_html_e( 'Chat on WhatsApp', 'tt-products' ); ?>
			</a>
			<a class="tt-wa-sticky__call" href="<?php echo esc_url( 'tel:+' . tt_whatsapp_normalize_number( tt_products_phone_display() ) ); ?>">
				<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false" fill="currentColor"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.7 21 3 13.3 3 3.7c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1L6.6 10.8z"/></svg>
				<?php esc_html_e( 'Call', 'tt-products' ); ?>
			</a>
		</div>
		<?php
	}
}

/**
 * Best URL for the full product list: the "All Products" page when it exists,
 * otherwise the /products/ archive.
 *
 * @return string
 */
function tt_products_shop_url() {
	$page_id = (int) get_option( 'tt_products_all_page_id' );
	if ( $page_id && get_post_status( $page_id ) === 'publish' ) {
		return (string) get_permalink( $page_id );
	}
	$link = get_post_type_archive_link( 'product' );
	return $link ? $link : home_url( '/' );
}
