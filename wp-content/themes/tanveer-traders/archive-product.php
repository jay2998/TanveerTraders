<?php
/**
 * Product archive (/products/).
 * Rendered by TT Products — no WooCommerce dependency.
 *
 * @package Tanveer_Traders
 */

get_header();
?>

<div class="tt-container tt-woo">

	<div class="tt-woo__head">
		<div>
			<h1 class="tt-page-title"><?php esc_html_e( 'All Products', 'tanveer-traders' ); ?></h1>
			<p class="tt-muted"><?php echo esc_html( tanveer_traders_tagline() ); ?></p>
		</div>
		<a class="tt-link-arrow" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'tanveer-traders' ); ?></a>
	</div>

	<?php
	if ( function_exists( 'tt_products_render_archive' ) ) {
		tt_products_render_archive();
	} elseif ( have_posts() ) {
		// Plugin deactivated: plain fallback list so links never dead-end.
		echo '<ul class="tt-products columns-3">';
		while ( have_posts() ) {
			the_post();
			echo '<li class="tt-product">';
			echo '<div class="tt-product__body">';
			echo '<h3 class="tt-product__title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>';
			echo '<div class="tt-product__actions"><a class="tt-btn tt-btn--outline" href="' . esc_url( get_permalink() ) . '">' . esc_html__( 'View details', 'tanveer-traders' ) . '</a></div>';
			echo '</div></li>';
		}
		echo '</ul>';
	} else {
		?>
		<div class="tt-entry tt-entry--single">
			<h2><?php esc_html_e( 'No products found', 'tanveer-traders' ); ?></h2>
			<p class="tt-muted">
				<?php
				printf(
					/* translators: %s: phone number. */
					esc_html__( 'Call us on %s and we will source the part for you.', 'tanveer-traders' ),
					esc_html( tanveer_traders_phone_display() )
				);
				?>
			</p>
			<a class="tt-btn tt-btn--orange" href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>"><?php echo esc_html( tanveer_traders_phone_display() ); ?></a>
		</div>
		<?php
	}
	?>

</div>

<?php
get_footer();
