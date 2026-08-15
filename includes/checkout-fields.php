<?php
/**
 * Classic and Checkout Block field registration.
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the compact JSON Schema condition for invoice-only fields.
 *
 * @param bool $inverse Whether to match every non-invoice state.
 * @return array<string, mixed>
 */
function lineweb_checkout_gr_invoice_schema( $inverse = false ) {
	$condition = array( 'const' => 'invoice' );
	if ( $inverse ) {
		$condition = array( 'not' => $condition );
	}

	return array(
		'type'       => 'object',
		'properties' => array(
			'checkout' => array(
				'properties' => array(
					'additional_fields' => array(
						'properties' => array(
							'lineweb-checkout-gr/document-type' => $condition,
						),
					),
				),
			),
		),
	);
}

/**
 * Register official Checkout Block additional fields.
 */
function lineweb_checkout_gr_register_block_fields() {
	if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		return;
	}

	woocommerce_register_additional_checkout_field(
		array(
			'id'                         => 'lineweb-checkout-gr/document-type',
			'label'                      => __( 'Document type', 'lineweb-checkout-gr' ),
			'location'                   => 'order',
			'type'                       => 'select',
			'required'                   => true,
			'show_in_order_confirmation' => false,
			'options'                    => array(
				array(
					'value' => 'receipt',
					'label' => __( 'Receipt', 'lineweb-checkout-gr' ),
				),
				array(
					'value' => 'invoice',
					'label' => __( 'Invoice', 'lineweb-checkout-gr' ),
				),
			),
			'sanitize_callback' => 'lineweb_checkout_gr_document_type',
		)
	);

	$required = lineweb_checkout_gr_invoice_schema();
	$hidden   = lineweb_checkout_gr_invoice_schema( true );
	$fields   = array(
		'vat-number' => array(
			'label'      => __( 'VAT number (ΑΦΜ)', 'lineweb-checkout-gr' ),
			'attributes' => array(
				'pattern'     => '[0-9]{9}',
				'maxLength'   => 9,
			),
		),
		'tax-office' => array(
			'label'      => __( 'Tax office (ΔΟΥ)', 'lineweb-checkout-gr' ),
			'attributes' => array( 'maxLength' => 100 ),
		),
		'activity' => array(
			'label'      => __( 'Business activity', 'lineweb-checkout-gr' ),
			'attributes' => array( 'maxLength' => 160 ),
		),
	);

	foreach ( $fields as $field_name => $field ) {
		$args = array(
			'id'                => 'lineweb-checkout-gr/' . $field_name,
			'label'             => $field['label'],
			'optionalLabel'     => $field['label'],
			'location'          => 'order',
			'type'              => 'text',
			'required'          => $required,
			'hidden'            => $hidden,
			'attributes'        => $field['attributes'],
			'sanitize_callback' => 'lineweb_checkout_gr_sanitize_activity',
			'show_in_order_confirmation' => false,
		);
		if ( 'vat-number' === $field_name ) {
			$args['sanitize_callback'] = 'lineweb_checkout_gr_normalize_vat';
			$args['validate_callback'] = 'lineweb_checkout_gr_validate_block_vat';
		} elseif ( 'tax-office' === $field_name ) {
			$args['sanitize_callback'] = 'lineweb_checkout_gr_sanitize_tax_office';
		}
		woocommerce_register_additional_checkout_field( $args );
	}
}
add_action( 'woocommerce_init', 'lineweb_checkout_gr_register_block_fields' );

/**
 * Return Receipt as the Checkout Block's initial document type.
 *
 * @param mixed $value Current default.
 * @return string
 */
function lineweb_checkout_gr_default_document_type( $value ) {
	return $value ?: 'receipt';
}
add_filter( 'woocommerce_get_default_value_for_lineweb-checkout-gr/document-type', 'lineweb_checkout_gr_default_document_type' );

/**
 * Sanitize a Checkout Block text field.
 *
 * @param mixed $value Raw field value.
 * @return string
 */
function lineweb_checkout_gr_sanitize_activity( $value ) {
	return lineweb_checkout_gr_sanitize_text_value( $value, 160 );
}

/** Sanitize and bound the Checkout Block tax-office value. */
function lineweb_checkout_gr_sanitize_tax_office( $value ) {
	return lineweb_checkout_gr_sanitize_text_value( $value, 100 );
}

/** Sanitize and length-bound one plain-text checkout value. */
function lineweb_checkout_gr_sanitize_text_value( $value, $maximum ) {
	$value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $maximum ) : substr( $value, 0, $maximum );
}

/** Return a multibyte-aware checkout text length. */
function lineweb_checkout_gr_text_length( $value ) {
	$value = is_scalar( $value ) ? (string) $value : '';
	return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
}

/**
 * Validate a non-empty Checkout Block VAT value.
 *
 * @param mixed $value Sanitized VAT value.
 * @return WP_Error|null
 */
function lineweb_checkout_gr_validate_block_vat( $value ) {
	if ( '' !== $value && ! lineweb_checkout_gr_valid_vat( $value ) ) {
		return new WP_Error( 'lineweb_checkout_gr_invalid_vat', __( 'Enter a valid 9-digit Greek VAT number.', 'lineweb-checkout-gr' ) );
	}
	return null;
}

/**
 * Add canonical classic Checkout fields while reusing billing_company.
 *
 * @param array $fields Checkout field groups.
 * @return array
 */
function lineweb_checkout_gr_classic_fields( $fields ) {
	$fields['billing']['billing_lineweb_checkout_gr_document_type'] = array(
		'type'     => 'select',
		'label'    => __( 'Document type', 'lineweb-checkout-gr' ),
		'required' => true,
		'class'    => array( 'form-row-wide' ),
		'priority' => 25,
		'options'  => array(
			'receipt' => __( 'Receipt', 'lineweb-checkout-gr' ),
			'invoice' => __( 'Invoice', 'lineweb-checkout-gr' ),
		),
		'default'  => 'receipt',
	);

	if ( isset( $fields['billing']['billing_company'] ) ) {
		$company_classes = (array) ( $fields['billing']['billing_company']['class'] ?? array() );
		$company_classes[] = 'lineweb-checkout-gr-invoice-field';
		$fields['billing']['billing_company']['class'] = array_values( array_unique( $company_classes ) );
		$fields['billing']['billing_company']['priority'] = 26;
	}

	$classic = array(
		'billing_lineweb_checkout_gr_vat_number' => array( __( 'VAT number (ΑΦΜ)', 'lineweb-checkout-gr' ), 27, 9 ),
		'billing_lineweb_checkout_gr_tax_office' => array( __( 'Tax office (ΔΟΥ)', 'lineweb-checkout-gr' ), 28, 100 ),
		'billing_lineweb_checkout_gr_activity'   => array( __( 'Business activity', 'lineweb-checkout-gr' ), 29, 160 ),
	);
	foreach ( $classic as $key => $config ) {
		$fields['billing'][ $key ] = array(
			'type'              => 'text',
			'label'             => $config[0],
			'required'          => false,
			'class'             => array( 'form-row-wide', 'lineweb-checkout-gr-invoice-field' ),
			'priority'          => $config[1],
			'custom_attributes' => array( 'maxlength' => $config[2] ),
		);
	}
	$fields['billing']['billing_lineweb_checkout_gr_vat_number']['custom_attributes']['inputmode'] = 'numeric';
	$fields['billing']['billing_lineweb_checkout_gr_vat_number']['custom_attributes']['pattern'] = '[0-9]{9}';

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'lineweb_checkout_gr_classic_fields' );

/**
 * Validate conditional invoice fields on classic Checkout.
 *
 * @param array    $data Posted checkout data.
 * @param WP_Error $errors Checkout errors.
 */
function lineweb_checkout_gr_validate_classic_checkout( $data, $errors ) {
	if ( 'invoice' !== ( $data['billing_lineweb_checkout_gr_document_type'] ?? 'receipt' ) ) {
		return;
	}
	$required = array(
		'billing_company'                          => __( 'Company name is required for an invoice.', 'lineweb-checkout-gr' ),
		'billing_lineweb_checkout_gr_vat_number'   => __( 'VAT number is required for an invoice.', 'lineweb-checkout-gr' ),
		'billing_lineweb_checkout_gr_tax_office'   => __( 'Tax office is required for an invoice.', 'lineweb-checkout-gr' ),
		'billing_lineweb_checkout_gr_activity'     => __( 'Business activity is required for an invoice.', 'lineweb-checkout-gr' ),
	);
	foreach ( $required as $key => $message ) {
		if ( '' === trim( (string) ( $data[ $key ] ?? '' ) ) ) {
			$errors->add( 'lineweb_checkout_gr_' . $key, $message );
		}
	}
	$vat = $data['billing_lineweb_checkout_gr_vat_number'] ?? '';
	if ( '' !== $vat && ! lineweb_checkout_gr_valid_vat( $vat ) ) {
		$errors->add( 'lineweb_checkout_gr_invalid_vat', __( 'Enter a valid 9-digit Greek VAT number.', 'lineweb-checkout-gr' ) );
	}
	if ( lineweb_checkout_gr_text_length( $data['billing_lineweb_checkout_gr_tax_office'] ?? '' ) > 100 ) {
		$errors->add( 'lineweb_checkout_gr_tax_office_length', __( 'Tax office must be 100 characters or fewer.', 'lineweb-checkout-gr' ) );
	}
	if ( lineweb_checkout_gr_text_length( $data['billing_lineweb_checkout_gr_activity'] ?? '' ) > 160 ) {
		$errors->add( 'lineweb_checkout_gr_activity_length', __( 'Business activity must be 160 characters or fewer.', 'lineweb-checkout-gr' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'lineweb_checkout_gr_validate_classic_checkout', 10, 2 );

/**
 * Validate the invoice group in Checkout Blocks as one canonical unit.
 *
 * @param WP_Error $errors Validation errors.
 * @param array    $fields Current order-location additional fields.
 * @param string   $group Field group.
 */
function lineweb_checkout_gr_validate_block_checkout( $errors, $fields, $group ) {
	if ( 'other' !== $group || 'invoice' !== ( $fields['lineweb-checkout-gr/document-type'] ?? 'receipt' ) ) {
		return;
	}
	$required = array(
		'lineweb-checkout-gr/vat-number' => __( 'VAT number is required for an invoice.', 'lineweb-checkout-gr' ),
		'lineweb-checkout-gr/tax-office' => __( 'Tax office is required for an invoice.', 'lineweb-checkout-gr' ),
		'lineweb-checkout-gr/activity'   => __( 'Business activity is required for an invoice.', 'lineweb-checkout-gr' ),
	);
	foreach ( $required as $key => $message ) {
		if ( '' === trim( (string) ( $fields[ $key ] ?? '' ) ) ) {
			$errors->add( 'lineweb_checkout_gr_' . sanitize_key( $key ), $message );
		}
	}
	if ( lineweb_checkout_gr_text_length( $fields['lineweb-checkout-gr/tax-office'] ?? '' ) > 100 ) {
		$errors->add( 'lineweb_checkout_gr_tax_office_length', __( 'Tax office must be 100 characters or fewer.', 'lineweb-checkout-gr' ) );
	}
	if ( lineweb_checkout_gr_text_length( $fields['lineweb-checkout-gr/activity'] ?? '' ) > 160 ) {
		$errors->add( 'lineweb_checkout_gr_activity_length', __( 'Business activity must be 160 characters or fewer.', 'lineweb-checkout-gr' ) );
	}
}
add_action( 'woocommerce_blocks_validate_location_order_fields', 'lineweb_checkout_gr_validate_block_checkout', 10, 3 );

/**
 * Validate the reused core company field after Store API billing data reaches the order.
 *
 * Additional-field validation runs before the Checkout Block has applied the billing
 * address to the Woo customer, so WC()->customer is not a reliable source here.
 *
 * @param WC_Order        $order Current checkout order.
 * @param WP_REST_Request $request Store API request.
 * @throws Automattic\WooCommerce\StoreApi\Exceptions\RouteException When an invoice has no company.
 */
function lineweb_checkout_gr_validate_block_company( $order, $request ) {
	if ( ! $order instanceof WC_Order || ! $request instanceof WP_REST_Request || 'POST' !== $request->get_method() ) {
		return;
	}
	if ( 'invoice' !== lineweb_checkout_gr_order_value( $order, 'document_type' ) || '' !== trim( (string) $order->get_billing_company() ) ) {
		return;
	}
	throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
		'lineweb_checkout_gr_billing_company',
		esc_html__( 'Company name is required for an invoice.', 'lineweb-checkout-gr' ),
		400
	);
}
add_action( 'woocommerce_store_api_checkout_update_order_from_request', 'lineweb_checkout_gr_validate_block_company', 20, 2 );

/**
 * Load conditional classic-checkout behavior only on Checkout.
 */
function lineweb_checkout_gr_checkout_assets() {
	if ( ! is_checkout() || is_order_received_page() ) {
		return;
	}
	wp_enqueue_script( 'lineweb-checkout-gr', LINEWEB_CHECKOUT_GR_URL . 'assets/checkout.js', array(), LINEWEB_CHECKOUT_GR_VERSION, true );
	wp_enqueue_style( 'lineweb-checkout-gr', LINEWEB_CHECKOUT_GR_URL . 'assets/checkout.css', array(), LINEWEB_CHECKOUT_GR_VERSION );
}
add_action( 'wp_enqueue_scripts', 'lineweb_checkout_gr_checkout_assets' );
