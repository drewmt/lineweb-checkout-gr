<?php
/**
 * Canonical order data, display surfaces, and Additional Fields bridge.
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the canonical meta key for a field.
 *
 * @param string $field Field slug.
 * @return string
 */
function lineweb_checkout_gr_meta_key( $field ) {
	return '_lineweb_checkout_gr_' . sanitize_key( str_replace( '-', '_', $field ) );
}

/**
 * Save classic Checkout fields using WooCommerce CRUD.
 *
 * @param WC_Order $order Order object.
 * @param array    $data Posted checkout data.
 */
function lineweb_checkout_gr_save_classic_order( $order, $data ) {
	$values = array(
		'document_type' => lineweb_checkout_gr_document_type( $data['billing_lineweb_checkout_gr_document_type'] ?? 'receipt' ),
		'vat_number'    => lineweb_checkout_gr_normalize_vat( $data['billing_lineweb_checkout_gr_vat_number'] ?? '' ),
		'tax_office'    => lineweb_checkout_gr_sanitize_text_value( $data['billing_lineweb_checkout_gr_tax_office'] ?? '', 100 ),
		'activity'      => lineweb_checkout_gr_sanitize_text_value( $data['billing_lineweb_checkout_gr_activity'] ?? '', 160 ),
	);
	foreach ( $values as $field => $value ) {
		$order->update_meta_data( lineweb_checkout_gr_meta_key( $field ), $value );
	}
}
add_action( 'woocommerce_checkout_create_order', 'lineweb_checkout_gr_save_classic_order', 10, 2 );

/**
 * Mirror official Checkout Block values into the canonical contract.
 *
 * @param string                 $key Field identifier.
 * @param mixed                  $value Sanitized value.
 * @param string                 $group Additional fields group.
 * @param WC_Order|WC_Customer   $wc_object Target object.
 */
function lineweb_checkout_gr_bridge_block_value( $key, $value, $group, $wc_object ) {
	if ( 'other' !== $group || ! $wc_object instanceof WC_Order || 0 !== strpos( $key, 'lineweb-checkout-gr/' ) ) {
		return;
	}
	$field = substr( $key, strlen( 'lineweb-checkout-gr/' ) );
	$value = 'document-type' === $field ? lineweb_checkout_gr_document_type( $value ) : lineweb_checkout_gr_sanitize_text_value( $value, 'tax-office' === $field ? 100 : 160 );
	if ( 'vat-number' === $field ) {
		$value = lineweb_checkout_gr_normalize_vat( $value );
	}
	$wc_object->update_meta_data( lineweb_checkout_gr_meta_key( $field ), $value );
}
add_action( 'woocommerce_set_additional_field_value', 'lineweb_checkout_gr_bridge_block_value', 10, 4 );

/** Remove invoice-only values if a crafted request submits them with a receipt. */
function lineweb_checkout_gr_minimize_receipt_order_data( $order ) {
	if ( ! $order instanceof WC_Order || 'receipt' !== lineweb_checkout_gr_order_value( $order, 'document_type' ) ) {
		return;
	}
	foreach ( array( 'vat_number', 'tax_office', 'activity' ) as $field ) {
		$order->delete_meta_data( lineweb_checkout_gr_meta_key( $field ) );
		$order->delete_meta_data( '_wc_other/lineweb-checkout-gr/' . str_replace( '_', '-', $field ) );
	}
	$order->save();
}
add_action( 'woocommerce_checkout_order_created', 'lineweb_checkout_gr_minimize_receipt_order_data', 20 );

/**
 * Get an order value from the canonical contract or official helper.
 *
 * @param WC_Order $order Order object.
 * @param string   $field Field slug.
 * @return string
 */
function lineweb_checkout_gr_order_value( $order, $field ) {
	$value = (string) $order->get_meta( lineweb_checkout_gr_meta_key( $field ) );
	if ( '' !== $value || ! class_exists( '\Automattic\WooCommerce\Blocks\Package' ) || ! class_exists( '\Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields' ) ) {
		return $value;
	}
	$official_key = '_wc_other/lineweb-checkout-gr/' . str_replace( '_', '-', $field );
	if ( ! $order->meta_exists( $official_key ) ) {
		return '';
	}
	try {
		$service = \Automattic\WooCommerce\Blocks\Package::container()->get( \Automattic\WooCommerce\Blocks\Domain\Services\CheckoutFields::class );
		return (string) $service->get_field_from_object( 'lineweb-checkout-gr/' . str_replace( '_', '-', $field ), $order, 'other' );
	} catch ( Throwable $exception ) {
		return '';
	}
}

/** Return whether WooCommerce owns an official Additional Fields copy. */
function lineweb_checkout_gr_has_official_order_fields( $order ) {
	return $order instanceof WC_Order && $order->meta_exists( '_wc_other/lineweb-checkout-gr/document-type' );
}

/**
 * Return invoice details only when the order requests an invoice.
 *
 * @param WC_Order $order Order object.
 * @return array<string, string>
 */
function lineweb_checkout_gr_order_details( $order ) {
	$document_type = lineweb_checkout_gr_order_value( $order, 'document_type' );
	if ( '' === $document_type ) {
		return array();
	}
	if ( 'invoice' !== $document_type ) {
		return array( __( 'Document type', 'lineweb-checkout-gr' ) => __( 'Receipt', 'lineweb-checkout-gr' ) );
	}
	return array_filter(
		array(
			__( 'Document type', 'lineweb-checkout-gr' )    => __( 'Invoice', 'lineweb-checkout-gr' ),
			__( 'Company', 'lineweb-checkout-gr' )          => $order->get_billing_company(),
			__( 'VAT number (ΑΦΜ)', 'lineweb-checkout-gr' ) => lineweb_checkout_gr_order_value( $order, 'vat_number' ),
			__( 'Tax office (ΔΟΥ)', 'lineweb-checkout-gr' ) => lineweb_checkout_gr_order_value( $order, 'tax_office' ),
			__( 'Business activity', 'lineweb-checkout-gr' ) => lineweb_checkout_gr_order_value( $order, 'activity' ),
		)
	);
}

/**
 * Show details on the HPOS/legacy order administration screen.
 *
 * @param WC_Order $order Order object.
 */
function lineweb_checkout_gr_admin_order_details( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$details = lineweb_checkout_gr_order_details( $order );
	if ( empty( $details ) ) {
		return;
	}
	echo '<div class="lineweb-checkout-gr-order"><h3>' . esc_html__( 'Greek document details', 'lineweb-checkout-gr' ) . '</h3>';
	foreach ( $details as $label => $value ) {
		echo '<p><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</p>';
	}
	echo '</div>';
}
add_action( 'woocommerce_admin_order_data_after_billing_address', 'lineweb_checkout_gr_admin_order_details' );

/**
 * Add details to transactional emails.
 *
 * @param array    $fields Existing email fields.
 * @param bool     $sent_to_admin Whether email is for an administrator.
 * @param WC_Order $order Order object.
 * @return array
 */
function lineweb_checkout_gr_email_fields( $fields, $sent_to_admin, $order ) {
	foreach ( lineweb_checkout_gr_order_details( $order ) as $label => $value ) {
		$fields[ 'lineweb_checkout_gr_' . sanitize_key( $label ) ] = array(
			'label' => $label,
			'value' => $value,
		);
	}
	return $fields;
}
add_filter( 'woocommerce_email_order_meta_fields', 'lineweb_checkout_gr_email_fields', 10, 3 );

/**
 * Show details in My Account order details.
 *
 * @param WC_Order $order Order object.
 */
function lineweb_checkout_gr_account_details( $order ) {
	$details = lineweb_checkout_gr_order_details( $order );
	if ( empty( $details ) ) {
		return;
	}
	lineweb_checkout_gr_details_rendered( $order->get_id(), true );
	?>
	<section class="woocommerce-customer-details lineweb-checkout-gr-details">
		<h2><?php esc_html_e( 'Document details', 'lineweb-checkout-gr' ); ?></h2>
		<dl><?php foreach ( $details as $label => $value ) : ?><div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div><?php endforeach; ?></dl>
	</section>
	<?php
}
add_action( 'woocommerce_order_details_after_customer_details', 'lineweb_checkout_gr_account_details' );

/** Track whether the classic customer-details template rendered our section. */
function lineweb_checkout_gr_details_rendered( $order_id, $mark = false ) {
	static $rendered = array();
	if ( $mark ) {
		$rendered[ absint( $order_id ) ] = true;
	}
	return ! empty( $rendered[ absint( $order_id ) ] );
}

/**
 * Show document details when an order-confirmation template omits customer details.
 *
 * @param int $order_id Order identifier.
 */
function lineweb_checkout_gr_thankyou_details( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || lineweb_checkout_gr_details_rendered( $order->get_id() ) ) {
		return;
	}
	lineweb_checkout_gr_account_details( $order );
}
add_action( 'woocommerce_thankyou', 'lineweb_checkout_gr_thankyou_details', 20 );
