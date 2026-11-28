<?php
/**
 * The main fallback template: latest posts, search results inside the loop,
 * archives without a more specific template.
 *
 * @package Tanveer_Traders
 */

get_header();
?>

<div class="tt-container tt-section">

	<?php if ( have_posts() ) : ?>

		<header class="tt-section__head">
			<?php
			if ( is_home() && ! is_front_page() ) {
				echo '<h1 class="tt-page-title">' . esc_html( single_post_title( '', false ) ) . '</h1>';
			} elseif ( is_archive() ) {
				the_archive_title( '<h1 class="tt-page-title">', '</h1>' );
				the_archive_description( '<div class="tt-muted">', '</div>' );
			} else {
				echo '<h1 class="tt-page-title">' . esc_html__( 'Latest Posts', 'tanveer-traders' ) . '</h1>';
			}
			?>
		</header>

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
						<span><?php echo esc_html( get_the_date() ); ?></span>
						<span><?php the_author_posts_link(); ?></span>
						<?php if ( has_category() ) : ?>
							<span><?php the_category( ', ' ); ?></span>
						<?php endif; ?>
					</div>

					<p><?php echo esc_html( get_the_excerpt() ); ?></p>

					<a class="tt-link-arrow" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'tanveer-traders' ); ?></a>
				</article>
			<?php endwhile; ?>
		</div>

		<nav class="navigation pagination" aria-label="<?php esc_attr_e( 'Posts', 'tanveer-traders' ); ?>">
			<?php the_posts_pagination( array( 'mid_size' => 2 ) ); ?>
		</nav>

	<?php else : ?>

		<h1 class="tt-page-title"><?php esc_html_e( 'Nothing found', 'tanveer-traders' ); ?></h1>
		<p><?php esc_html_e( 'Try a different search term.', 'tanveer-traders' ); ?></p>
		<?php get_search_form(); ?>

	<?php endif; ?>

</div>

<?php
get_footer();
