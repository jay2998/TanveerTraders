<?php
/**
 * Single page template.
 *
 * @package Tanveer_Traders
 */

get_header();

while ( have_posts() ) :
	the_post();
	?>

	<div class="tt-container tt-section">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'tt-entry tt-entry--single' ); ?>>

			<header>
				<?php the_title( '<h1 class="tt-page-title">', '</h1>' ); ?>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="tt-entry__thumb">
					<?php the_post_thumbnail( 'large' ); ?>
				</figure>
			<?php endif; ?>

			<div class="tt-entry__content">
				<?php
				the_content();
				wp_link_pages(
					array(
						'before' => '<nav class="tt-pagelinks">' . esc_html__( 'Pages:', 'tanveer-traders' ),
						'after'  => '</nav>',
					)
				);
				?>
			</div>
		</article>
	</div>

	<?php
endwhile;

get_footer();
