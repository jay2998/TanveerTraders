<?php
/**
 * Home page (static front page).
 *
 * Sections: hero (bundled Customizer photo fallback), category tiles with
 * SVG icons, featured products, the 9 repair services with icons, repair
 * CTA banner, why-choose-us strip, Google Map and WhatsApp call-to-action.
 *
 * @package Tanveer_Traders
 */

get_header();

$has_products = function_exists( 'tt_products_grid' ) && post_type_exists( 'product' );
$wa_link      = function_exists( 'tt_whatsapp_general_link' ) ? tt_whatsapp_general_link() : tanveer_traders_whatsapp_href();
$hero_photo   = function_exists( 'tanveer_traders_hero_image_url' ) ? tanveer_traders_hero_image_url() : '';
?>

<!-- 1. Hero -->
<section class="tt-hero<?php echo $hero_photo ? ' tt-hero--photo' : ''; ?>"<?php echo $hero_photo ? ' style="background-image:url(' . esc_url( $hero_photo ) . ')"' : ''; ?>>
	<div class="tt-container tt-hero__inner">
		<span class="tt-eyebrow"><?php esc_html_e( 'Spare Parts & Repairing Services', 'tanveer-traders' ); ?></span>
		<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
		<p class="tt-hero__tagline"><?php echo esc_html( tanveer_traders_tagline() ); ?></p>
		<p class="tt-hero__text">
			<?php esc_html_e( 'Air conditioner, refrigerator, electrical and home appliance spare parts — plus honest, on-site repairing services by experienced technicians.', 'tanveer-traders' ); ?>
		</p>
		<div class="tt-hero__actions">
			<a class="tt-btn tt-btn--whatsapp tt-btn--hero" href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3.1.8.8-3-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.6-6.1c-.3-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1-.2.3-.6.8-.8 1-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.4-3c-.3-.4 0-.6.1-.8l.4-.5c.1-.2.1-.3.2-.5s0-.4 0-.5c-.1-.1-.6-1.4-.8-1.9-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.6-.3z"/></svg>
				<?php esc_html_e( 'WhatsApp Us', 'tanveer-traders' ); ?>
			</a>
			<a class="tt-btn tt-btn--orange tt-btn--hero" href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>"><?php echo esc_html( tanveer_traders_phone_display() ); ?></a>
			<a class="tt-btn tt-btn--ghost tt-btn--hero" href="#tt-categories"><?php esc_html_e( 'Browse Parts', 'tanveer-traders' ); ?></a>
		</div>
		<ul class="tt-hero__points">
			<li><?php esc_html_e( 'Genuine spare parts', 'tanveer-traders' ); ?></li>
			<li><?php esc_html_e( 'On-site repairing', 'tanveer-traders' ); ?></li>
			<li><?php esc_html_e( 'Fair, upfront estimates', 'tanveer-traders' ); ?></li>
		</ul>
	</div>
</section>

<!-- 2. Category tiles (brand category image, or the photo when one is set) -->
<section id="tt-categories" class="tt-section tt-section--white">
	<div class="tt-container">
		<div class="tt-section__head">
			<span class="tt-eyebrow"><?php esc_html_e( 'Shop by Category', 'tanveer-traders' ); ?></span>
			<h2><?php esc_html_e( 'Find the part you need', 'tanveer-traders' ); ?></h2>
			<p><?php esc_html_e( 'Seven categories covering every appliance we stock.', 'tanveer-traders' ); ?></p>
		</div>

		<?php
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		?>
		<?php if ( $categories && ! is_wp_error( $categories ) ) : ?>
			<div class="tt-tiles">
				<?php foreach ( $categories as $category ) : ?>
					<?php
					// Category photo (term meta), else the brand category image by slug,
					// else the inline SVG icon.
					$photo_id = (int) get_term_meta( $category->term_id, '_tt_cat_image', true );
					if ( ! $photo_id ) {
						$photo_id = (int) get_term_meta( $category->term_id, '_thumbnail_id', true );
					}
					$cat_image = function_exists( 'tt_category_image_url' ) ? tt_category_image_url( $category->slug ) : '';
					?>
					<a class="tt-tile" href="<?php echo esc_url( get_term_link( $category ) ); ?>">
						<?php if ( $photo_id && get_post( $photo_id ) ) : ?>
							<?php
							echo wp_get_attachment_image(
								$photo_id,
								'thumbnail',
								false,
								array(
									'class'    => 'tt-tile__photo',
									'alt'      => $category->name,
									'width'    => 96,
									'height'   => 96,
									'loading'  => 'lazy',
									'decoding' => 'async',
								)
							);
							?>
						<?php elseif ( '' !== $cat_image ) : ?>
							<img class="tt-tile__photo" src="<?php echo esc_url( $cat_image ); ?>"
								width="800" height="800" alt="<?php echo esc_attr( $category->name ); ?>" loading="lazy" decoding="async">
						<?php else : ?>
							<span class="tt-tile__icon" aria-hidden="true"><?php echo tanveer_traders_category_icon_svg( $category ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
						<?php endif; ?>
						<span class="tt-tile__name"><?php echo esc_html( $category->name ); ?></span>
						<span class="tt-tile__count">
							<?php
							printf(
								/* translators: %s: number of products. */
								esc_html( _n( '%s product', '%s products', (int) $category->count, 'tanveer-traders' ) ),
								esc_html( number_format_i18n( (int) $category->count ) )
							);
							?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<!-- 3. Featured products -->
<?php
$featured_products = null;
if ( $has_products ) {
	$featured_products = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => 6,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}
?>
<?php if ( $featured_products && $featured_products->have_posts() ) : ?>
	<section class="tt-section tt-section--tint">
		<div class="tt-container">
			<div class="tt-woo__head">
				<div class="tt-section__head tt-section__head--flush">
					<span class="tt-eyebrow"><?php esc_html_e( 'Featured Products', 'tanveer-traders' ); ?></span>
					<h2><?php esc_html_e( 'Fresh stock for you', 'tanveer-traders' ); ?></h2>
				</div>
				<a class="tt-link-arrow" href="<?php echo esc_url( function_exists( 'tt_products_shop_url' ) ? tt_products_shop_url() : home_url( '/products/' ) ); ?>">
					<?php esc_html_e( 'View all products', 'tanveer-traders' ); ?>
				</a>
			</div>
			<?php tt_products_grid( $featured_products, array( 'pagination' => false ) ); ?>
		</div>
	</section>
<?php endif; ?>

<!-- 4. The 9 repair services (with icons) -->
<?php if ( function_exists( 'tt_repair_services' ) ) : ?>
	<section class="tt-section tt-section--white">
		<div class="tt-container">
			<div class="tt-section__head">
				<span class="tt-eyebrow"><?php esc_html_e( 'Repairing Services', 'tanveer-traders' ); ?></span>
				<h2><?php esc_html_e( 'Nine services, one call', 'tanveer-traders' ); ?></h2>
				<p><?php esc_html_e( 'Book any service on WhatsApp — we reply with timing and charges.', 'tanveer-traders' ); ?></p>
			</div>

			<div class="tt-services">
				<?php foreach ( tt_repair_services() as $service ) : ?>
					<article class="tt-service">
						<span class="tt-service__icon" aria-hidden="true"><?php echo tanveer_traders_service_icon_svg( $service['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
						<h3><?php echo esc_html( $service['title'] ); ?></h3>
						<p><?php echo esc_html( $service['desc'] ); ?></p>
						<?php if ( function_exists( 'tt_whatsapp_general_link' ) ) : ?>
							<a class="tt-btn tt-btn--whatsapp" href="<?php echo esc_url( tt_whatsapp_build_link( wp_strip_all_tags( $service['title'] ) ) ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Book Service', 'tanveer-traders' ); ?>
							</a>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>

			<?php
			$services_page = get_page_by_path( 'repairing-services', OBJECT, 'page' );
			$services_url  = $services_page ? get_permalink( $services_page ) : home_url( '/repairing-services/' );
			?>
			<p class="tt-services__more">
				<a class="tt-link-arrow" href="<?php echo esc_url( $services_url ); ?>">
					<?php esc_html_e( 'View all services', 'tanveer-traders' ); ?> &rarr;
				</a>
			</p>
		</div>
	</section>
<?php endif; ?>

<!-- 5. Repair call-to-action banner -->
<section class="tt-section tt-section--white tt-section--tight-top">
	<div class="tt-container">
		<div class="tt-repair-cta">
			<span class="tt-repair-cta__icon" aria-hidden="true"><?php echo tanveer_traders_wrench_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
			<div class="tt-repair-cta__body">
				<h2><?php esc_html_e( 'Appliance broken? We come to you and fix it.', 'tanveer-traders' ); ?></h2>
				<p><?php esc_html_e( 'AC, fridge, washing machine, microwave, dispenser and geyser repairs — quoted before the work starts.', 'tanveer-traders' ); ?></p>
			</div>
			<div class="tt-repair-cta__actions">
				<a class="tt-btn tt-btn--whatsapp" href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Book a Repair', 'tanveer-traders' ); ?></a>
				<a class="tt-btn tt-btn--orange" href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>"><?php echo esc_html( tanveer_traders_phone_display() ); ?></a>
			</div>
		</div>
	</div>
</section>

<!-- 6. Why choose us (strip) -->
<section class="tt-section tt-section--tint">
	<div class="tt-container">
		<div class="tt-section__head">
			<span class="tt-eyebrow"><?php esc_html_e( 'Why Choose Us', 'tanveer-traders' ); ?></span>
			<h2><?php esc_html_e( 'Parts you can trust, service you can verify', 'tanveer-traders' ); ?></h2>
		</div>

		<ul class="tt-strip">
			<li class="tt-strip__item">
				<span class="tt-strip__icon" aria-hidden="true"><?php echo tanveer_traders_check_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
				<div class="tt-strip__body">
					<strong><?php esc_html_e( 'Genuine & compatible parts', 'tanveer-traders' ); ?></strong>
					<p><?php esc_html_e( 'Original and tested compatible spares for every major brand.', 'tanveer-traders' ); ?></p>
				</div>
			</li>
			<li class="tt-strip__item">
				<span class="tt-strip__icon" aria-hidden="true"><?php echo tanveer_traders_check_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
				<div class="tt-strip__body">
					<strong><?php esc_html_e( 'Fair, upfront prices', 'tanveer-traders' ); ?></strong>
					<p><?php esc_html_e( 'You get the price before the work starts — no surprises afterwards.', 'tanveer-traders' ); ?></p>
				</div>
			</li>
			<li class="tt-strip__item">
				<span class="tt-strip__icon" aria-hidden="true"><?php echo tanveer_traders_check_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
				<div class="tt-strip__body">
					<strong><?php esc_html_e( 'Experienced technicians', 'tanveer-traders' ); ?></strong>
					<p><?php esc_html_e( 'Years of hands-on repair work on AC, refrigerators and appliances.', 'tanveer-traders' ); ?></p>
				</div>
			</li>
			<li class="tt-strip__item">
				<span class="tt-strip__icon" aria-hidden="true"><?php echo tanveer_traders_check_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
				<div class="tt-strip__body">
					<strong><?php esc_html_e( 'On-site service', 'tanveer-traders' ); ?></strong>
					<p><?php esc_html_e( 'We come to your home or shop and diagnose the fault in front of you.', 'tanveer-traders' ); ?></p>
				</div>
			</li>
			<li class="tt-strip__item">
				<span class="tt-strip__icon" aria-hidden="true"><?php echo tanveer_traders_check_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
				<div class="tt-strip__body">
					<strong><?php esc_html_e( 'All major brands', 'tanveer-traders' ); ?></strong>
					<p><?php esc_html_e( 'Dawlance, Haier, Orient, Pel, Kenwood, Gree, Midea, Panasonic and more.', 'tanveer-traders' ); ?></p>
				</div>
			</li>
			<li class="tt-strip__item">
				<span class="tt-strip__icon" aria-hidden="true"><?php echo tanveer_traders_check_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
				<div class="tt-strip__body">
					<strong><?php esc_html_e( 'Fast WhatsApp replies', 'tanveer-traders' ); ?></strong>
					<p><?php esc_html_e( 'Send a photo of the part and get price and availability quickly.', 'tanveer-traders' ); ?></p>
				</div>
			</li>
		</ul>
	</div>
</section>

<!-- 6b. Trust — renders ONLY when the owner has filled in real facts /
     real reviews on Settings → Tanveer Traders. Nothing is invented here. -->
<?php
$tt_trust_facts   = function_exists( 'tt_products_trust_facts' ) ? tt_products_trust_facts() : array();
$tt_trust_reviews = function_exists( 'tt_products_trust_reviews' ) ? tt_products_trust_reviews() : array();
?>
<?php if ( $tt_trust_facts || $tt_trust_reviews ) : ?>
	<section class="tt-section tt-section--white">
		<div class="tt-container">
			<div class="tt-section__head">
				<span class="tt-eyebrow"><?php esc_html_e( 'Proof, not promises', 'tanveer-traders' ); ?></span>
				<h2><?php esc_html_e( 'What we can stand behind', 'tanveer-traders' ); ?></h2>
			</div>

			<?php if ( $tt_trust_facts ) : ?>
				<ul class="tt-facts">
					<?php foreach ( $tt_trust_facts as $tt_fact ) : ?>
						<li class="tt-facts__item">
							<span class="tt-strip__icon" aria-hidden="true"><?php echo tanveer_traders_check_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?></span>
							<span class="tt-facts__text"><?php echo esc_html( $tt_fact ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php if ( $tt_trust_reviews ) : ?>
				<div class="tt-reviews">
					<?php foreach ( $tt_trust_reviews as $tt_review ) : ?>
						<figure class="tt-review">
							<blockquote class="tt-review__quote">
								<p>&ldquo;<?php echo esc_html( $tt_review['text'] ); ?>&rdquo;</p>
							</blockquote>
							<?php if ( '' !== $tt_review['source'] ) : ?>
								<figcaption class="tt-review__source">&mdash; <?php echo esc_html( $tt_review['source'] ); ?></figcaption>
							<?php endif; ?>
						</figure>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<!-- 7. Google Map -->
<section class="tt-section tt-section--white">
	<div class="tt-container">
		<div class="tt-section__head">
			<span class="tt-eyebrow"><?php esc_html_e( 'Find Us', 'tanveer-traders' ); ?></span>
			<h2><?php esc_html_e( 'Our shop on the map', 'tanveer-traders' ); ?></h2>
		</div>

		<?php if ( function_exists( 'tt_products_map_iframe' ) ) : ?>
			<?php echo tt_products_map_iframe(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the plugin. ?>
		<?php else : ?>
			<div class="tt-map">
				<iframe src="https://maps.google.com/maps?q=<?php echo esc_url( rawurlencode( tanveer_traders_option_address() ) ); ?>&z=14&output=embed"
					loading="lazy" title="<?php esc_attr_e( 'Map to Tanveer Traders', 'tanveer-traders' ); ?>"
					style="border:0;width:100%;height:340px"></iframe>
			</div>
		<?php endif; ?>

		<p class="tt-muted">
			<?php echo esc_html( function_exists( 'tt_products_address' ) ? tt_products_address() : tanveer_traders_option_address() ); ?>
		</p>
		<p>
			<a class="tt-link-arrow tt-map-link" href="<?php echo esc_url( tanveer_traders_map_url() ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Open in Google Maps', 'tanveer-traders' ); ?>
			</a>
		</p>
	</div>
</section>

<!-- 8. WhatsApp call-to-action -->
<section class="tt-section">
	<div class="tt-container">
		<div class="tt-cta">
			<div>
				<h2><?php esc_html_e( 'Need a part or a technician today?', 'tanveer-traders' ); ?></h2>
				<p><?php esc_html_e( 'Send us the model number or a photo — we reply with price and availability.', 'tanveer-traders' ); ?></p>
			</div>
			<div class="tt-hero__actions tt-hero__actions--flush">
				<a class="tt-btn tt-btn--orange" href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>"><?php echo esc_html( tanveer_traders_phone_display() ); ?></a>
				<a class="tt-btn tt-btn--whatsapp" href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Chat on WhatsApp', 'tanveer-traders' ); ?></a>
			</div>
		</div>
	</div>
</section>

<?php
get_footer();
