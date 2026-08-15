<?php
/**
 * Branded diagnostics and migration-preview hub.
 *
 * @package Lineweb_Checkout_GR
 */

defined( 'ABSPATH' ) || exit;

/** Register the WooCommerce submenu. */
function lineweb_checkout_gr_admin_menu() {
	add_submenu_page( 'woocommerce', __( 'Lineweb Checkout GR', 'lineweb-checkout-gr' ), __( 'Checkout GR', 'lineweb-checkout-gr' ), 'manage_woocommerce', 'lineweb-checkout-gr', 'lineweb_checkout_gr_render_admin_page', 9 );
}
add_action( 'admin_menu', 'lineweb_checkout_gr_admin_menu', 30 );

/** Load local branding only on the plugin hub. */
function lineweb_checkout_gr_admin_assets( $hook ) {
	if ( 'woocommerce_page_lineweb-checkout-gr' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'dashicons' );
	wp_enqueue_style( 'lineweb-checkout-gr-admin', LINEWEB_CHECKOUT_GR_URL . 'assets/admin.css', array(), LINEWEB_CHECKOUT_GR_VERSION );
}
add_action( 'admin_enqueue_scripts', 'lineweb_checkout_gr_admin_assets' );

/** Set one safe activation redirect. */
function lineweb_checkout_gr_activate() {
	update_option( 'lineweb_checkout_gr_activation_redirect', 'yes', false );
}
register_activation_hook( LINEWEB_CHECKOUT_GR_FILE, 'lineweb_checkout_gr_activate' );

/** Redirect after single activation only. */
function lineweb_checkout_gr_activation_redirect() {
	if ( 'yes' !== get_option( 'lineweb_checkout_gr_activation_redirect' ) ) {
		return;
	}
	delete_option( 'lineweb_checkout_gr_activation_redirect' );
	if ( ! current_user_can( 'manage_woocommerce' ) || wp_doing_ajax() || wp_doing_cron() || isset( $_GET['activate-multi'] ) || is_network_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=lineweb-checkout-gr' ) );
	exit;
}
add_action( 'admin_init', 'lineweb_checkout_gr_activation_redirect' );

/**
 * Return a read-only conflict list from the final classic checkout schema.
 *
 * @return string[]
 */
function lineweb_checkout_gr_conflicts() {
	if ( ! function_exists( 'WC' ) || ! WC()->checkout() ) {
		return array();
	}
	$own = array( 'billing_lineweb_checkout_gr_document_type', 'billing_lineweb_checkout_gr_vat_number', 'billing_lineweb_checkout_gr_tax_office', 'billing_lineweb_checkout_gr_activity', 'billing_company' );
	$conflicts = array();
	foreach ( WC()->checkout()->get_checkout_fields() as $group ) {
		foreach ( array_keys( $group ) as $key ) {
			if ( ! in_array( $key, $own, true ) && preg_match( '/(vat|afm|doy|tax.?office|invoice.?company)/i', $key ) ) {
				$conflicts[] = $key;
			}
		}
	}
	return array_values( array_unique( $conflicts ) );
}

/**
 * Preview known legacy order keys without modifying data.
 *
 * @return array<string, int>
 */
function lineweb_checkout_gr_migration_preview() {
	$keys = array( '_billing_vat', 'billing_vat', '_billing_afm', 'billing_afm', '_billing_doy', 'billing_doy', '_billing_activity', 'billing_activity' );
	$found = array();
	foreach ( $keys as $key ) {
		$result = wc_get_orders( array( 'limit' => 1, 'paginate' => true, 'return' => 'ids', 'meta_key' => $key, 'meta_compare' => 'EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		if ( ! empty( $result->total ) ) {
			$found[ $key ] = (int) $result->total;
		}
	}
	return $found;
}

/** Return the merchant-controlled WooCommerce company-field setting. */
function lineweb_checkout_gr_company_field_state() {
	$state = get_option( 'woocommerce_checkout_company_field', 'optional' );
	return in_array( $state, array( 'hidden', 'optional', 'required' ), true ) ? $state : 'optional';
}

/** Render the product hub. */
function lineweb_checkout_gr_render_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'lineweb-checkout-gr' ) );
	}
	$conflicts = lineweb_checkout_gr_conflicts();
	$legacy    = lineweb_checkout_gr_migration_preview();
	$company   = lineweb_checkout_gr_company_field_state();
	?>
	<div class="wrap lineweb-suite-admin">
		<section class="lineweb-suite-admin__hero" aria-labelledby="lineweb-checkout-gr-title">
			<div><p class="lineweb-suite-admin__eyebrow"><?php esc_html_e( 'Lineweb Checkout GR', 'lineweb-checkout-gr' ); ?></p><h1 id="lineweb-checkout-gr-title"><?php esc_html_e( 'Greek checkout data, without duplicate company fields.', 'lineweb-checkout-gr' ); ?></h1><p class="lineweb-suite-admin__lede"><?php esc_html_e( 'Receipt or invoice details for classic and block checkout, using WooCommerce CRUD and a single canonical order contract.', 'lineweb-checkout-gr' ); ?></p></div>
			<aside class="lineweb-suite-admin__brand-card"><img class="lineweb-suite-admin__brand-mark" src="<?php echo esc_url( LINEWEB_CHECKOUT_GR_URL . 'assets/lineweb-logo.png' ); ?>" alt="<?php esc_attr_e( 'Lineweb — Creative Digital Agency', 'lineweb-checkout-gr' ); ?>" /><div class="lineweb-suite-admin__brand-status"><div class="lineweb-suite-admin__status"><?php esc_html_e( 'Checkout GR is active', 'lineweb-checkout-gr' ); ?></div><p class="lineweb-suite-admin__brand-meta"><?php
				/* translators: %s: Plugin version. */
				echo esc_html( sprintf( __( 'Version %s · HPOS ready', 'lineweb-checkout-gr' ), LINEWEB_CHECKOUT_GR_VERSION ) );
			?></p></div></aside>
		</section>
		<div class="lineweb-suite-admin__quick-stats"><div class="lineweb-suite-admin__stat"><strong><?php esc_html_e( 'Classic + Blocks', 'lineweb-checkout-gr' ); ?></strong><span><?php esc_html_e( 'One data contract', 'lineweb-checkout-gr' ); ?></span></div><div class="lineweb-suite-admin__stat"><strong><?php esc_html_e( 'Local checksum', 'lineweb-checkout-gr' ); ?></strong><span><?php esc_html_e( 'No AADE/VIES claim', 'lineweb-checkout-gr' ); ?></span></div><div class="lineweb-suite-admin__stat"><strong><?php esc_html_e( 'No bulk migration', 'lineweb-checkout-gr' ); ?></strong><span><?php esc_html_e( 'Preview only', 'lineweb-checkout-gr' ); ?></span></div></div>
		<section class="lineweb-suite-admin__section"><div class="lineweb-suite-admin__section-heading"><h2><?php esc_html_e( 'Compatibility diagnostics', 'lineweb-checkout-gr' ); ?></h2><p><?php esc_html_e( 'These checks are read-only and do not edit checkout fields or orders.', 'lineweb-checkout-gr' ); ?></p></div><div class="lineweb-suite-admin__placement-list">
			<div class="lineweb-suite-admin__placement"><div><strong><?php esc_html_e( 'Potential duplicate fields', 'lineweb-checkout-gr' ); ?></strong><span><?php echo esc_html( empty( $conflicts ) ? __( 'No conflicting VAT, tax-office, or duplicate invoice-company field keys detected.', 'lineweb-checkout-gr' ) : implode( ', ', $conflicts ) ); ?></span></div><span class="lineweb-suite-admin__badge<?php echo empty( $conflicts ) ? '' : ' is-disabled'; ?>"><?php echo esc_html( empty( $conflicts ) ? __( 'Ready', 'lineweb-checkout-gr' ) : __( 'Review', 'lineweb-checkout-gr' ) ); ?></span></div>
			<div class="lineweb-suite-admin__placement"><div><strong><?php esc_html_e( 'WooCommerce company field', 'lineweb-checkout-gr' ); ?></strong><span><?php echo esc_html( 'hidden' === $company ? __( 'The core company field is hidden. Invoice checkout cannot complete until it is enabled in WooCommerce settings.', 'lineweb-checkout-gr' ) : __( 'The core WooCommerce company field is available for invoice checkout.', 'lineweb-checkout-gr' ) ); ?></span></div><span class="lineweb-suite-admin__badge<?php echo 'hidden' === $company ? ' is-disabled' : ''; ?>"><?php echo esc_html( 'hidden' === $company ? __( 'Review', 'lineweb-checkout-gr' ) : __( 'Ready', 'lineweb-checkout-gr' ) ); ?></span></div>
			<div class="lineweb-suite-admin__placement"><div><strong><?php esc_html_e( 'Legacy migration preview', 'lineweb-checkout-gr' ); ?></strong><span><?php echo esc_html( empty( $legacy ) ? __( 'No known legacy meta keys detected.', 'lineweb-checkout-gr' ) : implode( ', ', array_map( static function ( $key, $count ) { return $key . ': ' . $count; }, array_keys( $legacy ), $legacy ) ) ); ?></span></div><span class="lineweb-suite-admin__badge<?php echo empty( $legacy ) ? '' : ' is-disabled'; ?>"><?php esc_html_e( 'Preview only', 'lineweb-checkout-gr' ); ?></span></div>
		</div></section>
		<section class="lineweb-suite-admin__section"><div class="lineweb-suite-admin__section-heading"><h2><?php esc_html_e( 'What is included', 'lineweb-checkout-gr' ); ?></h2></div><div class="lineweb-suite-admin__detail-grid"><article class="lineweb-suite-admin__detail"><h3><?php esc_html_e( 'Checkout', 'lineweb-checkout-gr' ); ?></h3><p><?php esc_html_e( 'Receipt or invoice, WooCommerce billing company, VAT number, tax office, and business activity.', 'lineweb-checkout-gr' ); ?></p></article><article class="lineweb-suite-admin__detail"><h3><?php esc_html_e( 'Order lifecycle', 'lineweb-checkout-gr' ); ?></h3><p><?php esc_html_e( 'Order admin, transactional emails, My Account details, privacy export, and erasure.', 'lineweb-checkout-gr' ); ?></p></article><article class="lineweb-suite-admin__detail"><h3><?php esc_html_e( 'Deliberate limits', 'lineweb-checkout-gr' ); ?></h3><p><?php esc_html_e( 'No myDATA, PDF documents, numbering, tax calculation, AADE/VIES calls, COD fees, courier, or payment rules.', 'lineweb-checkout-gr' ); ?></p></article></div></section>
		<footer class="lineweb-suite-admin__section lineweb-suite-admin__support"><div class="lineweb-suite-admin__support-brand"><img src="<?php echo esc_url( LINEWEB_CHECKOUT_GR_URL . 'assets/lineweb-logo.png' ); ?>" alt="" /></div><div class="lineweb-suite-admin__support-copy"><h2><?php esc_html_e( 'Built by Lineweb', 'lineweb-checkout-gr' ); ?></h2><p><?php esc_html_e( 'Custom websites, software, and practical automation · Thessaloniki, Greece', 'lineweb-checkout-gr' ); ?></p></div><div class="lineweb-suite-admin__support-links"><a href="https://lineweb.gr/" target="_blank" rel="noopener noreferrer">lineweb.gr ↗</a><a href="mailto:info@lineweb.gr">info@lineweb.gr</a></div></footer>
	</div>
	<?php
}
