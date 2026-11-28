<?php
/**
 * Product category archive (product_cat).
 * 3 columns on desktop, 2 on mobile, with pagination (see plugin CSS).
 *
 * @package Tanveer_Traders
 */

get_header();

$term = get_queried_object();
?>

<div class="tt-container tt-woo">

	<div class="tt-woo__head">
		<div>
			<h1 class="tt-page-title"><?php single_term_title(); ?></h1>
			<?php if ( $term && ! empty( $term->description ) ) : ?>
				<p class="tt-muted"><?php echo wp_kses_post( term_description() ); ?></p>
			<?php endif; ?>
		</div>
		<a class="tt-link-arrow" href="<?php echo esc_url( function_exists( 'tt_products_shop_url' ) ? tt_products_shop_url() : home_url( '/products/' ) ); ?>">
			<?php esc_html_e( 'All products', 'tanveer-traders' ); ?>
		</a>
	</div>

	<?php
	if ( function_exists( 'tt_products_grid' ) ) {
		// Main query is the product_cat term archive (posts + pagination).
		tt_products_grid( $GLOBALS['wp_query'] );
	} else {
		echo '<p>' . esc_html__( 'Products in this category will appear here.', 'tanveer-traders' ) . '</p>';
	}
	?>

</div>

<?php
get_footer();
