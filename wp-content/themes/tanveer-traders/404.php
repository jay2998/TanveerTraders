<?php
/**
 * 404: Page not found.
 *
 * @package Tanveer_Traders
 */

get_header();
?>

<div class="tt-container tt-404">

	<span class="tt-404__code">404</span>
	<h1><?php esc_html_e( 'Page not found', 'tanveer-traders' ); ?></h1>
	<p class="tt-muted">
		<?php esc_html_e( 'The page you are looking for has moved or does not exist. Search for the part or service you need:', 'tanveer-traders' ); ?>
	</p>

	<?php get_search_form(); ?>

	<div class="tt-404__links">
		<a class="tt-btn tt-btn--whatsapp" href="<?php echo esc_url( function_exists( 'tt_whatsapp_general_link' ) ? tt_whatsapp_general_link() : tanveer_traders_whatsapp_href() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Chat on WhatsApp', 'tanveer-traders' ); ?></a>
		<a class="tt-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to Home', 'tanveer-traders' ); ?></a>
		<?php if ( post_type_exists( 'product' ) ) : ?>
			<a class="tt-btn tt-btn--outline" href="<?php echo esc_url( get_post_type_archive_link( 'product' ) ); ?>"><?php esc_html_e( 'Spare Parts', 'tanveer-traders' ); ?></a>
		<?php endif; ?>
		<a class="tt-btn tt-btn--orange" href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>"><?php echo esc_html( tanveer_traders_phone_display() ); ?></a>
	</div>

	<div class="tt-section__head">
		<h2><?php esc_html_e( 'Popular pages', 'tanveer-traders' ); ?></h2>
	</div>
	<ul class="tt-brands">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'tanveer-traders' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/?s=repairing' ) ); ?>"><?php esc_html_e( 'Repairing services', 'tanveer-traders' ); ?></a></li>
		<li><a href="<?php echo esc_url( home_url( '/?s=spare+parts' ) ); ?>"><?php esc_html_e( 'Spare parts', 'tanveer-traders' ); ?></a></li>
	</ul>

</div>

<?php
get_footer();
