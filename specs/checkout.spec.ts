import type { Browser, BrowserContext, Locator, Page } from '@playwright/test';
import { expect, test } from '@wordpress/e2e-test-utils-playwright';

const checkoutMode = process.env.CHECKOUT_MODE || 'block';

function watchBrowserProblems( page: Page ) {
	const problems: string[] = [];

	page.on( 'console', ( message ) => {
		const consoleText = message.text();
		const ignoredWooWarning =
			consoleText.includes(
				'An inline or unknown script accessed wc.wcBlocksData without proper dependency declaration'
			) ||
			consoleText.includes( 'data-wp-init--mark-as-hydrated' ) ||
			( consoleText.includes( 'useSelect' ) &&
				consoleText.includes( 'returns different values' ) ) ||
			( consoleText.startsWith( 'woocommerce-' ) &&
				consoleText.includes(
					'was added to the iframe incorrectly'
				) ) ||
			consoleText.includes(
				'JQMIGRATE: jQuery.fn.focus() event shorthand is deprecated'
			) ||
			consoleText.includes(
				'Failed to load resource: the server responded'
			);
		if (
			[ 'error', 'warning' ].includes( message.type() ) &&
			! ignoredWooWarning
		) {
			const sourceUrl = message.location().url;
			problems.push(
				message.type() +
					': ' +
					consoleText +
					( sourceUrl ? ' @ ' + sourceUrl : '' )
			);
		}
	} );
	page.on( 'pageerror', ( error ) => {
		problems.push( 'pageerror: ' + error.message );
	} );
	page.on( 'response', ( response ) => {
		if ( response.status() >= 400 ) {
			const postData = response.request().postData() || '';
			const knownCoreSamplePermalinkRequest =
				response.status() === 403 &&
				response.url().endsWith( '/wp-admin/admin-ajax.php' ) &&
				postData.includes( 'action=sample-permalink' );
			if ( knownCoreSamplePermalinkRequest ) {
				return;
			}
			problems.push(
				'http ' +
					response.status() +
					': ' +
					response.url() +
					( postData ? ' data=' + postData : '' )
			);
		}
	} );

	return problems;
}

async function expectNoPageOverflow( page: Page ) {
	const overflow = await page.evaluate(
		() => document.documentElement.scrollWidth > window.innerWidth
	);
	expect( overflow ).toBe( false );
}

async function adminOrderHtml( page: Page, orderId: number | string ) {
	const response = await page.request.get(
		'/wp-admin/admin.php?page=wc-orders&action=edit&id=' + orderId
	);
	expect( response.ok() ).toBe( true );
	return response.text();
}

function accountOrderDetails( page: Page ) {
	return page.locator( '.lineweb-checkout-gr-details' );
}

async function productId( page: Page ) {
	const response = await page.request.get(
		'/wp-json/wc/store/v1/products?sku=LWGRC-E2E'
	);
	expect( response.ok() ).toBe( true );
	const products = ( await response.json() ) as Array< { id: number } >;
	expect( products ).toHaveLength( 1 );
	return products[ 0 ].id;
}

async function emptyCart( page: Page ) {
	await page.goto( '/' );
	await page.evaluate( async () => {
		let response = await window.fetch( '/wp-json/wc/store/v1/cart' );
		let cart = await response.json();
		let nonce = response.headers.get( 'Nonce' ) || '';
		for ( const item of cart.items || [] ) {
			response = await window.fetch(
				'/wp-json/wc/store/v1/cart/remove-item',
				{
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/json',
						Nonce: nonce,
					},
					body: JSON.stringify( { key: item.key } ),
				}
			);
			if ( ! response.ok ) {
				throw new Error( 'Unable to clear cart: ' + response.status );
			}
			nonce = response.headers.get( 'Nonce' ) || nonce;
			cart = await response.json();
		}
	} );
}

async function addProduct( page: Page, id: number ) {
	await page.goto( '/' );
	await page.evaluate( async ( product ) => {
		const cartResponse = await window.fetch( '/wp-json/wc/store/v1/cart' );
		const nonce = cartResponse.headers.get( 'Nonce' ) || '';
		const addResponse = await window.fetch(
			'/wp-json/wc/store/v1/cart/add-item',
			{
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					Nonce: nonce,
				},
				body: JSON.stringify( { id: product, quantity: 1 } ),
			}
		);
		if ( ! addResponse.ok ) {
			throw new Error( 'Unable to add product: ' + addResponse.status );
		}
	}, id );
}

async function fillIfVisible( locator: Locator, value: string ) {
	if ( await locator.isVisible().catch( () => false ) ) {
		await locator.fill( value );
	}
}

async function fillCustomer( page: Page, email: string ) {
	if ( 'classic' === checkoutMode ) {
		await fillIfVisible( page.locator( '#billing_email' ), email );
		await fillIfVisible( page.locator( '#billing_first_name' ), 'Lineweb' );
		await fillIfVisible( page.locator( '#billing_last_name' ), 'Tester' );
		await fillIfVisible(
			page.locator( '#billing_address_1' ),
			'Tsimiski 1'
		);
		await fillIfVisible( page.locator( '#billing_city' ), 'Thessaloniki' );
		await fillIfVisible( page.locator( '#billing_postcode' ), '54624' );
		await fillIfVisible( page.locator( '#billing_phone' ), '2310000000' );
		return;
	}

	await fillIfVisible( page.getByLabel( /email address/i ).first(), email );
	await fillIfVisible( page.getByLabel( /first name/i ).first(), 'Lineweb' );
	await fillIfVisible( page.getByLabel( /last name/i ).first(), 'Tester' );
	await fillIfVisible( page.getByLabel( /^address/i ).first(), 'Tsimiski 1' );
	await fillIfVisible( page.getByLabel( /city/i ).first(), 'Thessaloniki' );
	await fillIfVisible(
		page.getByLabel( /postal code|postcode/i ).first(),
		'54624'
	);
	await fillIfVisible( page.getByLabel( /phone/i ).first(), '2310000000' );
}

async function openBillingAddressEditor( page: Page ) {
	if ( 'classic' === checkoutMode ) {
		return;
	}
	const editButton = page.getByRole( 'button', {
		name: /edit billing address/i,
	} );
	if ( await editButton.isVisible().catch( () => false ) ) {
		await editButton.click();
	}
}

function field( page: Page, classicId: string, label: RegExp ) {
	return 'classic' === checkoutMode
		? page.locator( classicId )
		: page.getByLabel( label ).first();
}

async function chooseDocument( page: Page, value: 'invoice' | 'receipt' ) {
	const select = field(
		page,
		'#billing_lineweb_checkout_gr_document_type',
		/document type/i
	);
	await expect( select ).toBeVisible();
	await select.selectOption( value );
}

async function chooseBankTransfer( page: Page ) {
	const radio = page.getByLabel( /direct bank transfer/i ).first();
	if ( await radio.isVisible().catch( () => false ) ) {
		await radio.check();
	}
}

async function placeOrder( page: Page ) {
	const button =
		'classic' === checkoutMode
			? page.locator( '#place_order' )
			: page.getByRole( 'button', { name: /place order/i } );
	await expect( button ).toBeVisible();
	await button.click();
}

function receivedOrderId( page: Page ) {
	const match = page.url().match( /order-received\/(\d+)/ );
	if ( ! match ) {
		throw new Error( 'Order-received URL does not contain an order ID.' );
	}
	return Number( match[ 1 ] );
}

async function openCheckoutPage(
	browser: Browser,
	adminPage: Page,
	asGuest: boolean
): Promise< { context?: BrowserContext; page: Page } > {
	if ( ! asGuest ) {
		return { page: adminPage };
	}
	const context = await browser.newContext( {
		storageState: { cookies: [], origins: [] },
	} );
	return { context, page: await context.newPage() };
}

test( 'shows a scoped, read-only administration hub', async ( { page } ) => {
	const problems = watchBrowserProblems( page );
	await page.goto( '/wp-admin/admin.php?page=lineweb-checkout-gr' );

	await expect(
		page.getByRole( 'heading', {
			name: 'Greek checkout data, without duplicate company fields.',
		} )
	).toBeVisible();
	await expect( page.getByText( 'Compatibility diagnostics' ) ).toBeVisible();
	await expect( page.getByText( 'Preview only' ).last() ).toBeVisible();
	await expect(
		page.locator( '.lineweb-suite-admin__brand-mark' )
	).toBeVisible();

	expect( problems ).toEqual( [] );
} );

test( 'completes a guest invoice with server validation', async ( {
	browser,
	page: adminPage,
} ) => {
	const checkout = await openCheckoutPage( browser, adminPage, true );
	const page = checkout.page;
	const problems = watchBrowserProblems( page );
	const id = await productId( page );

	await emptyCart( page );
	await addProduct( page, id );
	await page.goto( '/checkout/' );
	await expect(
		page.getByText( 'Checkout GR test service' ).first()
	).toBeVisible();
	await openBillingAddressEditor( page );
	await fillCustomer( page, 'checkout-gr-guest@example.org' );
	await chooseDocument( page, 'invoice' );
	await openBillingAddressEditor( page );

	const company = field( page, '#billing_company', /company/i );
	const vat = field(
		page,
		'#billing_lineweb_checkout_gr_vat_number',
		/vat number/i
	);
	const taxOffice = field(
		page,
		'#billing_lineweb_checkout_gr_tax_office',
		/tax office/i
	);
	const activity = field(
		page,
		'#billing_lineweb_checkout_gr_activity',
		/business activity/i
	);

	await expect( vat ).toBeVisible();
	await fillIfVisible( company, 'Lineweb Guest Company' );
	await vat.fill( '094259217' );
	await taxOffice.fill( 'ΔΟΥ Θεσσαλονίκης' );
	await activity.fill( 'Software services' );
	await chooseBankTransfer( page );
	await placeOrder( page );
	await expect(
		page.getByText( /enter a valid 9-digit greek vat number/i ).first()
	).toBeVisible();
	if ( 'block' === checkoutMode ) {
		expect( problems ).toEqual( [
			expect.stringContaining(
				'http 400: http://localhost:8888/wp-json/wc/store/v1/checkout'
			),
		] );
	} else {
		expect( problems ).toEqual( [] );
	}
	problems.length = 0;

	await vat.fill( '094259216' );
	await placeOrder( page );
	await expect(
		page.getByText( /order received|thank you/i ).first()
	).toBeVisible();
	const additionalInformation = page.getByRole( 'main' );
	await expect( additionalInformation ).toContainText( 'Invoice' );
	await expect( additionalInformation ).toContainText( '094259216' );
	const orderId = receivedOrderId( page );

	await page.setViewportSize( { width: 375, height: 812 } );
	await expectNoPageOverflow( page );
	expect( problems ).toEqual( [] );
	await checkout.context?.close();

	const adminHtml = await adminOrderHtml( adminPage, orderId );
	expect( adminHtml ).toContain( '094259216' );
} );

test( 'completes a logged-in receipt without invoice-only values', async ( {
	page,
} ) => {
	const problems = watchBrowserProblems( page );
	const id = await productId( page );

	await emptyCart( page );
	await addProduct( page, id );
	await page.goto( '/checkout/' );
	await fillCustomer( page, 'admin@example.com' );
	await chooseDocument( page, 'receipt' );

	const vat = field(
		page,
		'#billing_lineweb_checkout_gr_vat_number',
		/vat number/i
	);
	await expect( vat ).toBeHidden();
	await chooseBankTransfer( page );
	await placeOrder( page );
	await expect(
		page.getByText( /order received|thank you/i ).first()
	).toBeVisible();
	const additionalInformation = page.getByRole( 'main' );
	await expect( additionalInformation ).toContainText( 'Receipt' );
	await expect( additionalInformation ).not.toContainText( '094259216' );
	const orderId = receivedOrderId( page );
	const adminHtml = await adminOrderHtml( page, orderId );
	expect( adminHtml ).toContain( 'Receipt' );
	expect( adminHtml ).not.toContain( '094259216' );

	expect( problems ).toEqual( [] );
} );

test( 'keeps invoice data across admin, My Account, and failed-order retry', async ( {
	page,
} ) => {
	const problems = watchBrowserProblems( page );

	await page.goto(
		'/wp-admin/admin.php?page=wc-orders&s=checkout-gr-admin%40example.org'
	);
	const orderRow = page.locator( 'table.wp-list-table tbody tr' ).first();
	await expect( orderRow ).toBeVisible();
	const editUrl = await orderRow
		.locator( 'a[href*="action=edit"]' )
		.first()
		.getAttribute( 'href' );
	expect( editUrl ).toBeTruthy();
	const editParams = new URL( editUrl || '', page.url() ).searchParams;
	const surfaceOrderId = editParams.get( 'id' ) || editParams.get( 'post' );
	expect( surfaceOrderId ).toBeTruthy();
	const adminHtml = await adminOrderHtml( page, surfaceOrderId || '' );
	expect( adminHtml ).toContain( '094259216' );

	await page.goto( '/my-account/view-order/' + surfaceOrderId + '/' );
	await expect( accountOrderDetails( page ) ).toContainText( '094259216' );

	await page.goto( '/my-account/orders/' );
	const failedRow = page.locator( 'tr', { hasText: 'Failed' } ).first();
	await failedRow.locator( 'a.woocommerce-button.pay' ).click();
	await chooseBankTransfer( page );
	const payButton = page.getByRole( 'button', { name: /pay for order/i } );
	await expect( payButton ).toBeVisible();
	await payButton.click();
	await expect(
		page.getByText( /order received|thank you/i ).first()
	).toBeVisible();
	const failedOrderId = receivedOrderId( page );
	await page.goto( '/my-account/view-order/' + failedOrderId + '/' );
	await expect( accountOrderDetails( page ) ).toContainText( '094259216' );

	expect( problems ).toEqual( [] );
} );
