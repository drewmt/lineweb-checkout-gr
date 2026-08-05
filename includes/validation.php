<?php
/**
 * Pure normalization and Greek VAT checksum rules.
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalize a Greek VAT number without making an external request.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function lineweb_checkout_gr_normalize_vat( $value ) {
	$value = strtoupper( trim( is_scalar( $value ) ? (string) $value : '' ) );
	$value = preg_replace( '/^(EL|GR)/', '', $value );

	return preg_replace( '/\D+/', '', $value );
}

/**
 * Validate the local nine-digit Greek VAT checksum.
 *
 * This confirms syntax and checksum only. It does not confirm that a business
 * exists, is active, or is registered with AADE/VIES.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function lineweb_checkout_gr_valid_vat( $value ) {
	$vat = lineweb_checkout_gr_normalize_vat( $value );
	if ( 9 !== strlen( $vat ) || ! ctype_digit( $vat ) ) {
		return false;
	}

	$sum = 0;
	for ( $index = 0; $index < 8; ++$index ) {
		$sum += (int) $vat[ $index ] * ( 2 ** ( 8 - $index ) );
	}

	return ( $sum % 11 ) % 10 === (int) $vat[8];
}

/**
 * Normalize a supported document type.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function lineweb_checkout_gr_document_type( $value ) {
	return 'invoice' === $value ? 'invoice' : 'receipt';
}
