<?php
/**
 * Configure one isolated Checkout GR E2E matrix case.
 *
 * Usage: wp eval-file tools/configure-e2e.php <block|classic> <on|off>
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
	WP_CLI::error( 'The Checkout GR E2E configurator is restricted to local/development environments.' );
}

$checkout_mode = sanitize_key( $args[0] ?? 'block' );
$hpos_mode     = sanitize_key( $args[1] ?? 'on' );

if ( ! in_array( $checkout_mode, array( 'block', 'classic' ), true ) ) {
	WP_CLI::error( 'Checkout mode must be block or classic.' );
}
if ( ! in_array( $hpos_mode, array( 'on', 'off' ), true ) ) {
	WP_CLI::error( 'HPOS mode must be on or off.' );
}

update_option( 'lineweb_checkout_gr_e2e_mode', $checkout_mode, false );
update_option( 'lineweb_checkout_gr_e2e_hpos', $hpos_mode, false );
update_option( 'woocommerce_custom_orders_table_enabled', 'on' === $hpos_mode ? 'yes' : 'no' );
update_option( 'woocommerce_custom_orders_table_data_sync_enabled', 'no' );

WP_CLI::success( sprintf( 'Checkout GR E2E configured for %s checkout with HPOS %s.', $checkout_mode, $hpos_mode ) );
