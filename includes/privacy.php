<?php
/**
 * WordPress privacy exporter and eraser integration.
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the personal-data exporter.
 *
 * @param array $exporters Exporters.
 * @return array
 */
function lineweb_checkout_gr_register_exporter( $exporters ) {
	$exporters['lineweb-checkout-gr'] = array(
		'exporter_friendly_name' => __( 'Lineweb Checkout GR order data', 'lineweb-checkout-gr' ),
		'callback'               => 'lineweb_checkout_gr_export_data',
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'lineweb_checkout_gr_register_exporter' );

/**
 * Export matching order document data through WooCommerce CRUD.
 *
 * @param string $email_address Requested email.
 * @param int    $page Page number.
 * @return array{data: array, done: bool}
 */
function lineweb_checkout_gr_export_data( $email_address, $page = 1 ) {
	$orders = wc_get_orders(
		array(
			'billing_email' => sanitize_email( $email_address ),
			'limit'         => 20,
			'page'          => max( 1, $page ),
			'paginate'      => true,
		)
	);
	$data = array();
	foreach ( $orders->orders as $order ) {
		$items = array();
		$details = lineweb_checkout_gr_order_details( $order );
		if ( empty( $details ) ) {
			continue;
		}
		foreach ( $details as $label => $value ) {
			$items[] = array( 'name' => $label, 'value' => $value );
		}
		$data[] = array(
			'group_id'    => 'lineweb-checkout-gr-orders',
			'group_label' => __( 'Greek checkout document details', 'lineweb-checkout-gr' ),
			'item_id'     => 'order-' . $order->get_id(),
			'data'        => $items,
		);
	}
	return array( 'data' => $data, 'done' => $page >= $orders->max_num_pages );
}

/**
 * Register the personal-data eraser.
 *
 * @param array $erasers Erasers.
 * @return array
 */
function lineweb_checkout_gr_register_eraser( $erasers ) {
	$erasers['lineweb-checkout-gr'] = array(
		'eraser_friendly_name' => __( 'Lineweb Checkout GR order data', 'lineweb-checkout-gr' ),
		'callback'             => 'lineweb_checkout_gr_erase_data',
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'lineweb_checkout_gr_register_eraser' );

/**
 * Erase plugin-owned and official Additional Fields values from matching orders.
 *
 * @param string $email_address Requested email.
 * @param int    $page Page number.
 * @return array
 */
function lineweb_checkout_gr_erase_data( $email_address, $page = 1 ) {
	$orders = wc_get_orders(
		array(
			'billing_email' => sanitize_email( $email_address ),
			'limit'         => 20,
			'page'          => max( 1, $page ),
			'paginate'      => true,
		)
	);
	$fields = array( 'document_type', 'vat_number', 'tax_office', 'activity' );
	$removed = false;
	foreach ( $orders->orders as $order ) {
		$has_plugin_data = false;
		foreach ( $fields as $field ) {
			if ( '' !== lineweb_checkout_gr_order_value( $order, $field ) ) {
				$has_plugin_data = true;
			}
			$order->delete_meta_data( lineweb_checkout_gr_meta_key( $field ) );
			$order->delete_meta_data( '_wc_other/lineweb-checkout-gr/' . str_replace( '_', '-', $field ) );
		}
		if ( $has_plugin_data ) {
			$order->save();
			$removed = true;
		}
	}
	return array(
		'items_removed'  => $removed,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => $page >= $orders->max_num_pages,
	);
}
