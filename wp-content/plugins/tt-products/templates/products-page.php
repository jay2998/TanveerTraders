<?php
/**
 * Template for ordinary pages that carry the _tt_products_page meta:
 * "All Products" (meta = all) or one of the seven category pages (meta = term ID).
 *
 * @package TT_Products
 */

get_header();

$page_id = get_queried_object_id();
$is_all  = tt_products_is_all_page( $page_id );
$term_id = tt_products_page_term_id( $page_id );
$term    = $term_id ? get_term( $term_id, 'product_cat' ) : null;

$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

$args = array(
	'post_type'      => 'product',
	'post_status'    => 'publish',
	'posts_per_page' => 12,
	'paged'          => $paged,
);

if ( $term && ! is_wp_error( $term ) ) {
	$args['tax_query'] = array(
		array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => (int) $term->term_id,
		),
	);
}

$products = new WP_Query( $args );
?>

<div class="tt-container tt-section">

	<header class="tt-section__head">
		<?php the_title( '<h1 class="tt-page-title">', '</h1>' ); ?>
		<?php if ( $term && ! is_wp_error( $term ) && $term->description ) : ?>
			<p class="tt-muted"><?php echo esc_html( $term->description ); ?></p>
		<?php endif; ?>
	</header>

	<div class="tt-entry__content">
		<?php the_content(); ?>
	</div>

	<?php tt_products_grid( $products ); ?>

</div>

<?php
get_footer();
