<?php
define( 'ABSPATH', __DIR__ );
require_once dirname( __DIR__ ) . '/includes/validation.php';

$tests = array(
	'normalizes Greek prefixes and punctuation' => '094259216' === lineweb_checkout_gr_normalize_vat( 'EL 094-259-216' ),
	'accepts a valid Greek checksum'             => lineweb_checkout_gr_valid_vat( '094259216' ),
	'rejects an invalid Greek checksum'          => ! lineweb_checkout_gr_valid_vat( '094259217' ),
	'rejects a non-nine-digit value'             => ! lineweb_checkout_gr_valid_vat( '1234' ),
	'rejects a non-scalar VAT value'              => '' === lineweb_checkout_gr_normalize_vat( array( '094259216' ) ),
	'normalizes document types safely'           => 'receipt' === lineweb_checkout_gr_document_type( 'anything' ) && 'invoice' === lineweb_checkout_gr_document_type( 'invoice' ),
);

foreach ( $tests as $label => $passed ) {
	if ( ! $passed ) {
		fwrite( STDERR, "FAIL: {$label}\n" );
		exit( 1 );
	}
	echo "PASS: {$label}\n";
}
