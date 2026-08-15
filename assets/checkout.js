function linewebCheckoutGrToggleInvoiceFields() {
	const select = document.querySelector(
		'#billing_lineweb_checkout_gr_document_type'
	);
	const invoice = select?.value === 'invoice';
	document
		.querySelectorAll( '.lineweb-checkout-gr-invoice-field' )
		.forEach( ( field ) => {
			field.hidden = ! invoice;
			field.querySelectorAll( 'input' ).forEach( ( input ) => {
				input.required = invoice;
				input.setAttribute( 'aria-required', String( invoice ) );
			} );
		} );
}

document.addEventListener( 'change', ( event ) => {
	if ( event.target.id === 'billing_lineweb_checkout_gr_document_type' ) {
		linewebCheckoutGrToggleInvoiceFields();
	}
} );
document.addEventListener(
	'DOMContentLoaded',
	linewebCheckoutGrToggleInvoiceFields
);
if ( globalThis.jQuery ) {
	globalThis
		.jQuery( document.body )
		.on( 'updated_checkout', linewebCheckoutGrToggleInvoiceFields );
}
