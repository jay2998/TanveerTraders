<?php
/**
 * Single product.
 * Rendered by TT Products — no WooCommerce dependency.
 *
 * @package Tanveer_Traders
 */

get_header();
?>

<div class="tt-container tt-woo">

	<?php if ( function_exists( 'tt_products_render_single' ) ) : ?>

		<?php tt_products_render_single(); ?>

	<?php else : ?>

		<?php while ( have_posts() ) : the_post(); ?>
			<div class="tt-entry tt-entry--single">
				<h1 class="tt-page-title"><?php the_title(); ?></h1>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="tt-entry__thumb"><?php the_post_thumbnail( 'large' ); ?></figure>
				<?php endif; ?>
				<?php the_content(); ?>
			</div>
		<?php endwhile; ?>

	<?php endif; ?>

	<p class="tt-woo__back">
		<a class="tt-btn tt-btn--outline" href="<?php echo esc_url( function_exists( 'tt_products_shop_url' ) ? tt_products_shop_url() : home_url( '/products/' ) ); ?>">
			&larr; <?php esc_html_e( 'Back to all spare parts', 'tanveer-traders' ); ?>
		</a>
	</p>

</div>

<?php
get_footer();
