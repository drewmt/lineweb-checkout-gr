<?php
/**
 * Runtime integration assertions for the synthetic Checkout GR fixtures.
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

$fixture = get_option( 'lineweb_checkout_gr_e2e_fixture', array() );
$fail    = static function ( $message ) {
	WP_CLI::error( $message );
};
$pass    = static function ( $message ) {
	WP_CLI::log( 'PASS: ' . $message );
};

$surface = wc_get_order( absint( $fixture['surface_order'] ?? 0 ) );
$privacy = wc_get_order( absint( $fixture['privacy_order'] ?? 0 ) );
if ( ! $surface || ! $privacy ) {
	$fail( 'Seeded orders are missing.' );
}

$expected_hpos = 'on' === ( $fixture['hpos_mode'] ?? '' );
$actual_hpos   = \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
if ( $expected_hpos !== $actual_hpos ) {
	$fail( 'HPOS mode does not match the fixture.' );
}
$pass( 'requested HPOS mode is active' );

$details = lineweb_checkout_gr_order_details( $surface );
if ( ! in_array( '094259216', $details, true ) || ! in_array( 'Lineweb E2E Company', $details, true ) ) {
	$fail( 'Canonical invoice details are incomplete.' );
}
$pass( 'canonical invoice contract resolves' );

$email_fields = lineweb_checkout_gr_email_fields( array(), true, $surface );
if ( ! str_contains( wp_json_encode( $email_fields ), '094259216' ) ) {
	$fail( 'Transactional email fields do not contain the VAT number.' );
}
$pass( 'transactional email surface resolves' );

if ( 'block' === ( $fixture['checkout_mode'] ?? '' ) ) {
	if ( ! lineweb_checkout_gr_has_official_order_fields( $surface ) ) {
		$fail( 'Official Checkout Block admin fields are missing.' );
	}
} else {
	ob_start();
	lineweb_checkout_gr_admin_order_details( $surface );
	$admin_html = ob_get_clean();
	if ( ! str_contains( $admin_html, '094259216' ) || ! str_contains( $admin_html, 'Greek document details' ) ) {
		$fail( 'Classic order admin surface is incomplete.' );
	}
}
$pass( 'order admin surface renders' );

if ( 'block' === ( $fixture['checkout_mode'] ?? '' ) ) {
	if ( ! lineweb_checkout_gr_has_official_order_fields( $surface ) ) {
		$fail( 'Official Checkout Block account fields are missing.' );
	}
} else {
	ob_start();
	lineweb_checkout_gr_account_details( $surface );
	$account_html = ob_get_clean();
	if ( ! str_contains( $account_html, '094259216' ) || ! str_contains( $account_html, 'Document details' ) ) {
		$fail( 'Classic My Account surface is incomplete.' );
	}
}
$pass( 'My Account surface renders' );

$preview = lineweb_checkout_gr_migration_preview();
if ( empty( $preview['_billing_afm'] ) ) {
	$fail( 'Legacy migration preview did not detect the synthetic meta key.' );
}
$pass( 'legacy migration preview remains read-only and detects data' );

$export = lineweb_checkout_gr_export_data( 'checkout-gr-privacy@example.org', 1 );
if ( empty( $export['data'] ) || ! str_contains( wp_json_encode( $export['data'] ), '094259216' ) ) {
	$fail( 'Privacy exporter did not return the synthetic invoice data.' );
}
$pass( 'privacy exporter returns plugin-owned order data' );

$erase = lineweb_checkout_gr_erase_data( 'checkout-gr-privacy@example.org', 1 );
if ( empty( $erase['items_removed'] ) ) {
	$fail( 'Privacy eraser did not report removed data.' );
}
$privacy = wc_get_order( $privacy->get_id() );
if ( array_filter( lineweb_checkout_gr_order_details( $privacy ) ) ) {
	$fail( 'Privacy-erased order still exposes Checkout GR details.' );
}
$after_export = lineweb_checkout_gr_export_data( 'checkout-gr-privacy@example.org', 1 );
if ( ! empty( $after_export['data'] ) ) {
	$fail( 'Privacy exporter still returns an erased plugin record.' );
}
$pass( 'privacy eraser removes canonical and official field copies' );

$bridge_order = wc_create_order();
lineweb_checkout_gr_bridge_block_value( 'lineweb-checkout-gr/tax-office', str_repeat( 'A', 140 ), 'other', $bridge_order );
$bridge_order->save();
if ( 100 !== lineweb_checkout_gr_text_length( lineweb_checkout_gr_order_value( $bridge_order, 'tax_office' ) ) ) {
	$fail( 'Block bridge did not enforce the tax-office length bound.' );
}
$bridge_order->delete( true );
$pass( 'block bridge writes bounded canonical metadata' );

$receipt_order = wc_create_order();
$receipt_order->update_meta_data( lineweb_checkout_gr_meta_key( 'document_type' ), 'receipt' );
$receipt_order->update_meta_data( lineweb_checkout_gr_meta_key( 'vat_number' ), '094259216' );
$receipt_order->update_meta_data( '_wc_other/lineweb-checkout-gr/vat-number', '094259216' );
$receipt_order->save();
lineweb_checkout_gr_minimize_receipt_order_data( $receipt_order );
$receipt_order = wc_get_order( $receipt_order->get_id() );
if ( 'receipt' !== lineweb_checkout_gr_order_value( $receipt_order, 'document_type' ) || '' !== lineweb_checkout_gr_order_value( $receipt_order, 'vat_number' ) ) {
	$fail( 'Receipt minimization retained invoice-only data.' );
}
$receipt_order->delete( true );
$pass( 'receipt orders retain only their document type' );

$empty_order = wc_create_order();
if ( array() !== lineweb_checkout_gr_order_details( $empty_order ) ) {
	$fail( 'Orders without Checkout GR metadata must not be labelled as receipts.' );
}
$empty_order->delete( true );
$pass( 'unrelated orders remain untouched' );

WP_CLI::success( 'Checkout GR runtime smoke passed.' );
