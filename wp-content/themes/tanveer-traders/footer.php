<?php
/**
 * The footer: closes <main>, footer widgets/menu, contact block and the
 * sticky mobile call bar.
 *
 * @package Tanveer_Traders
 */

?>
</main><!-- #main -->

<footer id="colophon" class="tt-footer">
	<div class="tt-container">
		<div class="tt-footer__grid">

			<div class="tt-footer__brand">
				<?php $tt_footer_logo = tanveer_traders_footer_logo_url(); ?>
				<?php if ( $tt_footer_logo ) : ?>
					<img class="tt-footer__logo" src="<?php echo esc_url( $tt_footer_logo ); ?>"
						width="1200" height="254"
						alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" decoding="async">
				<?php else : ?>
					<span class="tt-logo__name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				<?php endif; ?>
				<p><?php echo esc_html( tanveer_traders_tagline() ); ?></p>
				<a class="tt-footer__phone" href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>"><?php echo esc_html( tanveer_traders_phone_display() ); ?></a>
				<?php if ( function_exists( 'tt_products_address' ) ) : ?>
					<p class="tt-footer__address"><?php echo esc_html( tt_products_address() ); ?></p>
				<?php endif; ?>

				<?php if ( function_exists( 'tt_products_business_hours' ) ) : ?>
					<?php $tt_footer_hours = tt_products_business_hours(); ?>
					<?php if ( $tt_footer_hours ) : ?>
						<div class="tt-footer__hours">
							<h2><?php esc_html_e( 'Opening hours', 'tanveer-traders' ); ?></h2>
							<ul>
								<?php foreach ( $tt_footer_hours as $tt_day => $tt_time ) : ?>
									<li>
										<span><?php echo esc_html( $tt_day ); ?></span>
										<span><?php echo esc_html( $tt_time ); ?></span>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<div class="tt-footer__col">
				<h2><?php esc_html_e( 'Quick Links', 'tanveer-traders' ); ?></h2>
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'menu_class'     => 'tt-footer-menu',
							'container'      => false,
							'depth'          => 1,
						)
					);
				} else {
					$sample_page = get_page_by_path( 'sample-page', OBJECT, 'page' );
					$exclude       = $sample_page ? (int) $sample_page->ID : 0;
					wp_list_pages(
						array(
							'title_li' => '',
							'depth'    => 1,
							'exclude'  => $exclude,
						)
					);
				}
				?>
			</div>

			<div class="tt-footer__col">
				<h2><?php esc_html_e( 'Contact', 'tanveer-traders' ); ?></h2>
				<ul>
					<li>
						<a href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>"><?php echo esc_html( tanveer_traders_phone_display() ); ?></a>
					</li>
					<li>
						<a href="<?php echo esc_url( tanveer_traders_whatsapp_href() ); ?>"><?php esc_html_e( 'WhatsApp', 'tanveer-traders' ); ?></a>
					</li>
					<li>
						<a class="tt-footer__map" href="<?php echo esc_url( tanveer_traders_map_url() ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo tanveer_traders_pin_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG helper. ?>
							<?php esc_html_e( 'View on Google Maps', 'tanveer-traders' ); ?>
						</a>
					</li>
				</ul>
			</div>

		</div>

		<div class="tt-footer__bottom">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?>. <?php esc_html_e( 'All rights reserved.', 'tanveer-traders' ); ?></p>
			<p><?php esc_html_e( 'AC • Refrigeration • Electrical • Home Appliance', 'tanveer-traders' ); ?></p>
		</div>
	</div>
</footer><!-- #colophon -->

</div><!-- #page -->

<!-- Sticky call bar: phone stays one tap away on mobile -->
<div class="tt-callbar" role="navigation" aria-label="<?php esc_attr_e( 'Quick contact', 'tanveer-traders' ); ?>">
	<a href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>">
		<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false" fill="currentColor"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.7 21 3 13.3 3 3.7c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1L6.6 10.8z"/></svg>
		<?php echo esc_html( tanveer_traders_phone_display() ); ?>
	</a>
	<a href="<?php echo esc_url( tanveer_traders_whatsapp_href() ); ?>">
		<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3.1.8.8-3-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.6-6.1c-.3-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1-.2.3-.6.8-.8 1-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.4-3c-.3-.4 0-.6.1-.8l.4-.5c.1-.2.1-.3.2-.5s0-.4 0-.5c-.1-.1-.6-1.4-.8-1.9-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.6-.3z"/></svg>
		<?php esc_html_e( 'WhatsApp', 'tanveer-traders' ); ?>
	</a>
</div>

<script>
	(function () {
		var toggle = document.querySelector('.tt-menu-toggle');
		var nav = document.getElementById('tt-primary-nav');
		if (!toggle || !nav) { return; }
		toggle.addEventListener('click', function () {
			var open = nav.classList.toggle('is-open');
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	})();
</script>

<?php wp_footer(); ?>
</body>
</html>
