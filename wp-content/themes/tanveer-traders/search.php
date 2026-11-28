<?php
/**
 * Search results template.
 *
 * Product searches (post_type=product — the header form always sends it)
 * render through the plugin's product grid; everything else uses the plain
 * post list.
 *
 * @package Tanveer_Traders
 */

get_header();

$is_product_search = ( 'product' === get_query_var( 'post_type' ) );
?>

<div class="tt-container tt-section">

	<header class="tt-section__head">
		<h1 class="tt-page-title">
			<?php
			printf(
				/* translators: %s: search query. */
				esc_html__( 'Search results for: %s', 'tanveer-traders' ),
				'<span class="tt-muted">' . esc_html( get_search_query() ) . '</span>'
			);
			?>
		</h1>
		<p class="tt-muted">
			<?php
			printf(
				/* translators: %s: number of results. */
				esc_html( _n( '%s result found', '%s results found', (int) $GLOBALS['wp_query']->found_posts, 'tanveer-traders' ) ),
				esc_html( number_format_i18n( (int) $GLOBALS['wp_query']->found_posts ) )
			);
			?>
		</p>
	</header>

	<?php if ( $is_product_search && function_exists( 'tt_products_grid' ) ) : ?>

		<?php tt_products_grid( $GLOBALS['wp_query'] ); ?>

	<?php elseif ( have_posts() ) : ?>

		<div class="tt-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'tt-entry' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="tt-entry__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php the_post_thumbnail( 'tanveer-traders-card' ); ?>
						</a>
					<?php endif; ?>

					<h2 class="tt-entry__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

					<div class="tt-entry__meta">
						<?php
						$type_object = get_post_type_object( get_post_type() );
						if ( $type_object && isset( $type_object->labels->singular_name ) ) {
							echo '<span>' . esc_html( $type_object->labels->singular_name ) . '</span>';
						}
						?>
						<span><?php echo esc_html( get_the_date() ); ?></span>
					</div>

					<p><?php echo esc_html( get_the_excerpt() ); ?></p>

					<a class="tt-link-arrow" href="<?php the_permalink(); ?>"><?php esc_html_e( 'View details', 'tanveer-traders' ); ?></a>
				</article>
			<?php endwhile; ?>
		</div>

		<nav class="navigation pagination" aria-label="<?php esc_attr_e( 'Search results', 'tanveer-traders' ); ?>">
			<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
		</nav>

	<?php else : ?>

		<div class="tt-entry tt-entry--single">
			<h2><?php esc_html_e( 'No results matched your search.', 'tanveer-traders' ); ?></h2>
			<p class="tt-muted"><?php esc_html_e( 'Check the spelling, or try one of the popular searches below.', 'tanveer-traders' ); ?></p>
			<?php get_search_form(); ?>
			<ul class="tt-brands">
				<li><a href="<?php echo esc_url( home_url( '/?s=AC+gas&post_type=product' ) ); ?>"><?php esc_html_e( 'AC gas', 'tanveer-traders' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/?s=refrigerator&post_type=product' ) ); ?>"><?php esc_html_e( 'Refrigerator', 'tanveer-traders' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/?s=thermostat&post_type=product' ) ); ?>"><?php esc_html_e( 'Thermostat', 'tanveer-traders' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/?s=PCB&post_type=product' ) ); ?>"><?php esc_html_e( 'PCB', 'tanveer-traders' ); ?></a></li>
			</ul>
		</div>

	<?php endif; ?>

</div>

<?php
get_footer();
