<?php
/**
 * Seed synthetic Checkout GR browser and integration fixtures.
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
	WP_CLI::error( 'The Checkout GR E2E seeder is restricted to local/development environments.' );
}
if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_create_order' ) ) {
	WP_CLI::error( 'Activate WooCommerce and Lineweb Checkout GR before seeding.' );
}

foreach ( array( 'new_order', 'customer_processing_order', 'customer_failed_order', 'customer_on_hold_order' ) as $email_id ) {
	add_filter( 'woocommerce_email_enabled_' . $email_id, '__return_false' );
}
add_filter( 'pre_wp_mail', '__return_true' );

$checkout_mode = get_option( 'lineweb_checkout_gr_e2e_mode', 'block' );
$hpos_mode     = get_option( 'lineweb_checkout_gr_e2e_hpos', 'on' );
$hpos_enabled  = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();

if ( ( 'on' === $hpos_mode ) !== $hpos_enabled ) {
	WP_CLI::error( 'The active WooCommerce order data store does not match the requested HPOS mode.' );
}

update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_default_country', 'GR' );
update_option( 'woocommerce_store_address', 'Tsimiski 1' );
update_option( 'woocommerce_store_city', 'Thessaloniki' );
update_option( 'woocommerce_store_postcode', '54624' );
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
update_option( 'woocommerce_checkout_company_field', 'optional' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option(
	'woocommerce_bacs_settings',
	array(
		'enabled'      => 'yes',
		'title'        => 'Direct bank transfer',
		'description'  => 'Synthetic E2E gateway. No payment is collected.',
		'instructions' => 'Synthetic E2E gateway. No payment is collected.',
	)
);

$checkout_page_id = wc_get_page_id( 'checkout' );
if ( $checkout_page_id < 1 ) {
	WP_CLI::error( 'WooCommerce checkout page is missing.' );
}

$block_checkout = <<<'HTML'
<!-- wp:woocommerce/checkout -->
<div class="wp-block-woocommerce-checkout alignwide wc-block-checkout is-loading"><!-- wp:woocommerce/checkout-fields-block -->
<div class="wp-block-woocommerce-checkout-fields-block"><!-- wp:woocommerce/checkout-contact-information-block -->
<div class="wp-block-woocommerce-checkout-contact-information-block"></div>
<!-- /wp:woocommerce/checkout-contact-information-block -->

<!-- wp:woocommerce/checkout-billing-address-block {"showCompanyField":true} -->
<div class="wp-block-woocommerce-checkout-billing-address-block"></div>
<!-- /wp:woocommerce/checkout-billing-address-block -->

<!-- wp:woocommerce/checkout-payment-block -->
<div class="wp-block-woocommerce-checkout-payment-block"></div>
<!-- /wp:woocommerce/checkout-payment-block -->

<!-- wp:woocommerce/checkout-additional-information-block -->
<div class="wp-block-woocommerce-checkout-additional-information-block"></div>
<!-- /wp:woocommerce/checkout-additional-information-block -->

<!-- wp:woocommerce/checkout-terms-block -->
<div class="wp-block-woocommerce-checkout-terms-block"></div>
<!-- /wp:woocommerce/checkout-terms-block -->

<!-- wp:woocommerce/checkout-actions-block -->
<div class="wp-block-woocommerce-checkout-actions-block"></div>
<!-- /wp:woocommerce/checkout-actions-block --></div>
<!-- /wp:woocommerce/checkout-fields-block -->

<!-- wp:woocommerce/checkout-totals-block -->
<div class="wp-block-woocommerce-checkout-totals-block"><!-- wp:woocommerce/checkout-order-summary-block -->
<div class="wp-block-woocommerce-checkout-order-summary-block"><!-- wp:woocommerce/checkout-order-summary-cart-items-block -->
<div class="wp-block-woocommerce-checkout-order-summary-cart-items-block"></div>
<!-- /wp:woocommerce/checkout-order-summary-cart-items-block -->

<!-- wp:woocommerce/checkout-order-summary-subtotal-block -->
<div class="wp-block-woocommerce-checkout-order-summary-subtotal-block"></div>
<!-- /wp:woocommerce/checkout-order-summary-subtotal-block -->

<!-- wp:woocommerce/checkout-order-summary-taxes-block -->
<div class="wp-block-woocommerce-checkout-order-summary-taxes-block"></div>
<!-- /wp:woocommerce/checkout-order-summary-taxes-block --></div>
<!-- /wp:woocommerce/checkout-order-summary-block --></div>
<!-- /wp:woocommerce/checkout-totals-block --></div>
<!-- /wp:woocommerce/checkout -->
HTML;

wp_update_post(
	array(
		'ID'           => $checkout_page_id,
		'post_content' => 'classic' === $checkout_mode ? '[woocommerce_checkout]' : $block_checkout,
	)
);

$previous = get_option( 'lineweb_checkout_gr_e2e_fixture', array() );
foreach ( (array) ( $previous['order_ids'] ?? array() ) as $order_id ) {
	$order = wc_get_order( absint( $order_id ) );
	if ( $order ) {
		$order->delete( true );
	}
}

$product_id = wc_get_product_id_by_sku( 'LWGRC-E2E' );
$product    = $product_id ? wc_get_product( $product_id ) : new WC_Product_Simple();
$product->set_name( 'Checkout GR test service' );
$product->set_sku( 'LWGRC-E2E' );
$product->set_status( 'publish' );
$product->set_regular_price( '10' );
$product->set_virtual( true );
$product->set_catalog_visibility( 'visible' );
$product->save();

$admin = get_user_by( 'login', 'admin' );
if ( ! $admin ) {
	$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0] ?? null;
}
if ( ! $admin ) {
	WP_CLI::error( 'An administrator user is required for the E2E fixtures.' );
}

/** Create one synthetic order with the canonical and official field values. */
$create_order = static function ( $status, $marker, $email ) use ( $product, $admin, $checkout_mode ) {
	$order = wc_create_order( array( 'customer_id' => $admin->ID ) );
	$order->add_product( $product, 1 );
	$order->set_address(
		array(
			'first_name' => 'Lineweb',
			'last_name'  => 'Tester',
			'company'    => 'Lineweb E2E Company',
			'email'      => $email,
			'phone'      => '2310000000',
			'address_1'  => 'Tsimiski 1',
			'city'       => 'Thessaloniki',
			'postcode'   => '54624',
			'country'    => 'GR',
		),
		'billing'
	);
	$order->set_payment_method( 'bacs' );
	$order->set_payment_method_title( 'Direct bank transfer' );
	$order->update_meta_data( lineweb_checkout_gr_meta_key( 'document_type' ), 'invoice' );
	$order->update_meta_data( lineweb_checkout_gr_meta_key( 'vat_number' ), '094259216' );
	$order->update_meta_data( lineweb_checkout_gr_meta_key( 'tax_office' ), 'ΔΟΥ Θεσσαλονίκης' );
	$order->update_meta_data( lineweb_checkout_gr_meta_key( 'activity' ), 'Software services' );
	if ( 'block' === $checkout_mode ) {
		$order->update_meta_data( '_wc_other/lineweb-checkout-gr/document-type', 'invoice' );
		$order->update_meta_data( '_wc_other/lineweb-checkout-gr/vat-number', '094259216' );
		$order->update_meta_data( '_wc_other/lineweb-checkout-gr/tax-office', 'ΔΟΥ Θεσσαλονίκης' );
		$order->update_meta_data( '_wc_other/lineweb-checkout-gr/activity', 'Software services' );
	}
	$order->update_meta_data( '_lineweb_checkout_gr_e2e', $marker );
	$order->calculate_totals();
	$order->set_status( $status );
	$order->save();
	return $order;
};

$surface_order = $create_order( 'processing', 'surface', 'checkout-gr-admin@example.org' );
$surface_order->update_meta_data( '_billing_afm', '094259216' );
$surface_order->save();
$failed_order  = $create_order( 'failed', 'failed', 'checkout-gr-failed@example.org' );
$privacy_order = $create_order( 'processing', 'privacy', 'checkout-gr-privacy@example.org' );

$fixture = array(
	'checkout_mode' => $checkout_mode,
	'hpos_mode'     => $hpos_mode,
	'product_id'    => $product->get_id(),
	'order_ids'     => array( $surface_order->get_id(), $failed_order->get_id(), $privacy_order->get_id() ),
	'surface_order' => $surface_order->get_id(),
	'failed_order'  => $failed_order->get_id(),
	'privacy_order' => $privacy_order->get_id(),
);
update_option( 'lineweb_checkout_gr_e2e_fixture', $fixture, false );
flush_rewrite_rules();

WP_CLI::success( wp_json_encode( $fixture ) );
