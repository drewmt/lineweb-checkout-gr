<?php
/**
 * Plugin Name:       Lineweb Checkout GR
 * Description:       Greek receipt and invoice checkout fields with migration diagnostics for WooCommerce.
 * Version:           0.1.0
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Requires Plugins:  woocommerce
 * WC requires at least: 10.8
 * WC tested up to:   10.9
 * Author:            Lineweb
 * Author URI:        https://lineweb.gr/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lineweb-checkout-gr
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

define( 'LINEWEB_CHECKOUT_GR_VERSION', '0.1.0' );
define( 'LINEWEB_CHECKOUT_GR_FILE', __FILE__ );
define( 'LINEWEB_CHECKOUT_GR_DIR', __DIR__ );
define( 'LINEWEB_CHECKOUT_GR_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/validation.php';
require_once __DIR__ . '/includes/checkout-fields.php';
require_once __DIR__ . '/includes/order-data.php';
require_once __DIR__ . '/includes/privacy.php';
require_once __DIR__ . '/includes/admin-page.php';

/** Load bundled translations for direct ZIP installations. */
function lineweb_checkout_gr_load_textdomain() {
	load_plugin_textdomain( 'lineweb-checkout-gr', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'lineweb_checkout_gr_load_textdomain', 1 );

/**
 * Declare compatibility with WooCommerce order storage and Checkout Blocks.
 */
function lineweb_checkout_gr_declare_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'lineweb_checkout_gr_declare_compatibility' );
