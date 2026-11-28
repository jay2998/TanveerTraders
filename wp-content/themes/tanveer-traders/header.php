<?php
/**
 * The header: top bar (tagline, phone, language switcher), logo image,
 * search bar, primary navigation and the opening of <main>.
 *
 * @package Tanveer_Traders
 */

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="page" class="tt-site">

<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'tanveer-traders' ); ?></a>

<header id="masthead" class="tt-header">

	<!-- Top bar: tagline + phone + language switcher -->
	<div class="tt-topbar">
		<div class="tt-container tt-topbar__inner">
			<p class="tt-topbar__tagline"><?php echo esc_html( tanveer_traders_tagline() ); ?></p>
			<div class="tt-topbar__right">
				<a class="tt-phone" href="<?php echo esc_url( tanveer_traders_phone_href() ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.7 21 3 13.3 3 3.7c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1L6.6 10.8z"/></svg>
					<?php echo esc_html( tanveer_traders_phone_display() ); ?>
				</a>
				<?php tanveer_traders_language_switcher(); ?>
			</div>
		</div>
	</div>

	<!-- Brand + search -->
	<div class="tt-container tt-brandbar">
		<?php if ( has_custom_logo() ) : ?>
			<div class="tt-logo tt-logo--image">
				<?php the_custom_logo(); ?>
			</div>
		<?php else : ?>
			<?php
			// Brand pack logo (wp-content/themes/tanveer-traders/assets/img/brand/logo-1200.png).
			$tt_logo_file = tanveer_traders_logo_file();
			$tt_logo_url  = tanveer_traders_logo_url();
			$tt_logo_w    = 1200;
			$tt_logo_h    = 254;
			if ( $tt_logo_file && ! preg_match( '/\.svg$/i', $tt_logo_file ) ) {
				$tt_logo_size = @getimagesize( $tt_logo_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- local file dimensions only.
				if ( $tt_logo_size ) {
					$tt_logo_w = (int) $tt_logo_size[0];
					$tt_logo_h = (int) $tt_logo_size[1];
				}
			}
			?>
			<?php if ( $tt_logo_url ) : ?>
				<a class="tt-logo tt-logo--image" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<img class="tt-logo__img" src="<?php echo esc_url( $tt_logo_url ); ?>"
						width="<?php echo (int) $tt_logo_w; ?>" height="<?php echo (int) $tt_logo_h; ?>"
						alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" decoding="async">
				</a>
			<?php else : ?>
				<a class="tt-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="tt-logo__name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				</a>
			<?php endif; ?>
		<?php endif; ?>

		<div class="tt-search">
			<?php get_search_form(); ?>
		</div>
	</div>

	<!-- Primary navigation -->
	<div class="tt-navbar">
		<div class="tt-container tt-navbar__inner">
			<nav id="tt-primary-nav" class="tt-nav" aria-label="<?php esc_attr_e( 'Primary', 'tanveer-traders' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'menu_id'        => 'primary-menu',
						'menu_class'     => 'tt-menu',
						'container'      => false,
						'fallback_cb'    => 'tanveer_traders_default_menu',
						'depth'          => 2,
					)
				);
				?>
			</nav>
			<button class="tt-menu-toggle" type="button" aria-controls="primary-menu" aria-expanded="false">
				<span class="tt-menu-toggle__bars" aria-hidden="true"></span>
				<?php esc_html_e( 'Menu', 'tanveer-traders' ); ?>
			</button>
		</div>
	</div>

</header>

<main id="main" class="tt-main">
