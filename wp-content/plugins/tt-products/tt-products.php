<?php
/**
 * Plugin Name:       TT Products
 * Plugin URI:        https://tanveertraders.pk/
 * Description:       Product catalogue for Tanveer Traders: custom product post type (/products), hierarchical product_cat taxonomy with default categories, price / stock / short-specs meta boxes, WhatsApp buttons, live REST product search, page + menu setup and demo content.
 * Version:           1.0.0
 * Author:            Tanveer Traders
 * Author URI:        https://tanveertraders.pk/
 * Text Domain:       tt-products
 * Domain Path:       /languages
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 *
 * @package TT_Products
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TT_PRODUCTS_VERSION', '1.0.0' );
define( 'TT_PRODUCTS_FILE', __FILE__ );
define( 'TT_PRODUCTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TT_PRODUCTS_URL', plugin_dir_url( __FILE__ ) );

require_once TT_PRODUCTS_DIR . 'inc/post-types.php';
require_once TT_PRODUCTS_DIR . 'inc/meta-boxes.php';
require_once TT_PRODUCTS_DIR . 'inc/template-tags.php';
require_once TT_PRODUCTS_DIR . 'inc/whatsapp.php';
require_once TT_PRODUCTS_DIR . 'inc/settings.php';
require_once TT_PRODUCTS_DIR . 'inc/search.php';
require_once TT_PRODUCTS_DIR . 'inc/schema.php';
require_once TT_PRODUCTS_DIR . 'inc/templates.php';
require_once TT_PRODUCTS_DIR . 'inc/setup.php';
require_once TT_PRODUCTS_DIR . 'inc/import.php';

/**
 * Load translations.
 */
function tt_products_load_textdomain() {
	load_plugin_textdomain( 'tt-products', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'tt_products_load_textdomain' );

/**
 * Plugin activation: register defaults and flush rewrites.
 */
function tt_products_activate() {
	// The CPT/taxonomy must exist before flush_rewrite_rules() runs.
	tt_products_register_post_types();
	tt_products_ensure_default_categories();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'tt_products_activate' );

/**
 * Plugin deactivation: keep the database clean, drop rewrite rules.
 */
function tt_products_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'tt_products_deactivate' );

/**
 * Is WooCommerce installed (active or merely present)?
 *
 * @return bool
 */
function tt_products_woocommerce_installed() {
	if ( class_exists( 'WooCommerce', false ) ) {
		return true;
	}
	return file_exists( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php' );
}

/**
 * Tell the owner, loudly, never to install WooCommerce: this site uses
 * TT Products for the whole catalogue, and WooCommerce would take over the
 * "product" post type and the product_cat taxonomy, breaking every page.
 * It is also too heavy for the free hosting plan.
 */
function tt_products_wc_conflict_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	// WooCommerce is here -> hard warning.
	if ( tt_products_woocommerce_installed() ) {
		printf(
			'<div class="notice notice-error"><p><strong>%s</strong> %s</p></div>',
			esc_html__( 'Do not install WooCommerce:', 'tt-products' ),
			esc_html__( 'this website already sells and displays products with TT Products. WooCommerce would take over the product pages and break the site (and it is too large for this hosting plan). Please delete the WooCommerce plugin if it is installed.', 'tt-products' )
		);
		return;
	}

	// Some other plugin owns the "product" post type -> stand down + explain.
	if ( post_type_exists( 'product' ) && ! tt_products_post_type_registered() ) {
		printf(
			'<div class="notice notice-error"><p><strong>%s</strong> %s</p></div>',
			esc_html__( 'TT Products:', 'tt-products' ),
			esc_html__( 'another plugin has already registered the "product" post type, so TT Products is standing down. Deactivate that plugin if you want TT Products to manage the catalogue.', 'tt-products' )
		);
	}
}
add_action( 'admin_notices', 'tt_products_wc_conflict_notice' );
