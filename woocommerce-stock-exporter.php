<?php
/**
 * Plugin Name:          Stock Exporter for WooCommerce
 * Description:          Simple stock report CSV exporter for WooCommerce
 * Version:              2.1
 * Author:               Naked Cat Plugins (by Webdados)
 * Author URI:           https://nakedcatplugins.com
 * Text Domain:          stock-exporter-for-woocommerce
 * Requires at least:    6.7
 * Tested up to:         7.2
 * Requires PHP:         7.4
 * WC requires at least: 9.9
 * WC tested up to:      11.4
 * Requires Plugins:     woocommerce
 * License:              GPLv3
 *
 * @package StockExporterForWooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'WSE_FILE', __FILE__ );
define( 'WSE_WC_MINIMUM', '9.9' );

/**
 * Whether the installed WooCommerce is recent enough.
 *
 * @return bool
 */
function wse_requirements_met() {
	return class_exists( 'WooCommerce' ) && defined( 'WC_VERSION' ) && version_compare( WC_VERSION, WSE_WC_MINIMUM, '>=' );
}

/**
 * Load the plugin, or say why it cannot.
 */
function wse_init() {
	if ( ! wse_requirements_met() ) {
		add_action( 'admin_notices', 'wse_requirements_notice' );
		return;
	}
	require_once __DIR__ . '/includes/class-wc-stock-reporter.php';
	if ( is_admin() ) {
		new WC_Stock_Reporter();
	}
}
add_action( 'init', 'wse_init', 1 );

/**
 * Notice shown when WooCommerce is missing or too old.
 */
function wse_requirements_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: %s: minimum WooCommerce version */
				__( 'Stock Exporter for WooCommerce requires WooCommerce %s or above.', 'stock-exporter-for-woocommerce' ),
				WSE_WC_MINIMUM
			)
		)
	);
}

/**
 * Remember to redirect to the plugin page, only when this plugin alone is activated in wp-admin.
 *
 * @param bool $network_wide Whether it was activated for the whole network.
 */
function wse_activation( $network_wide = false ) {
	if ( $network_wide || ( defined( 'WP_CLI' ) && WP_CLI ) || ! is_admin() || isset( $_REQUEST['checked'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	set_transient( 'wse_activation_redirect_' . get_current_user_id(), true, 30 );
}
register_activation_hook( __FILE__, 'wse_activation' );

/**
 * Redirect to the plugin page after activation.
 */
function wse_activation_redirect() {
	if ( wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return;
	}
	$key = 'wse_activation_redirect_' . get_current_user_id();
	if ( ! get_transient( $key ) ) {
		return;
	}
	delete_transient( $key );
	if ( wse_requirements_met() && current_user_can( 'view_woocommerce_reports' ) && ! isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=woocommerce_stock_exporter' ) );
		exit;
	}
}
add_action( 'admin_init', 'wse_activation_redirect' );

/**
 * Link to the export screen on the plugins screen.
 *
 * @param array $links Action links.
 * @return array
 */
function wse_action_links( $links ) {
	if ( wse_requirements_met() && current_user_can( 'view_woocommerce_reports' ) ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'edit.php?post_type=product&page=woocommerce_stock_exporter' ) ),
				esc_html__( 'Export stock', 'stock-exporter-for-woocommerce' )
			)
		);
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( WSE_FILE ), 'wse_action_links' );

/**
 * Declare compatibility with HPOS and the Cart and Checkout blocks.
 */
function wse_declare_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WSE_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WSE_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'wse_declare_compatibility' );

/* If you're reading this you must know what you're doing ;-) Greetings from sunny Portugal! */
