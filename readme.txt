=== Lineweb Checkout GR ===
Contributors: lineweb
Tags: woocommerce, checkout, invoice, greece, vat
Requires at least: 6.9
Tested up to: 7.0
Requires PHP: 8.3
Requires Plugins: woocommerce
WC requires at least: 10.8
WC tested up to: 10.9
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Greek receipt and invoice checkout fields with HPOS support and migration diagnostics.

== Description ==

Lineweb Checkout GR provides one consistent receipt/invoice data contract for WooCommerce classic Checkout and the official Checkout Block.

For invoices, it uses WooCommerce's existing company field and adds VAT number (ΑΦΜ), tax office (ΔΟΥ), and business activity. Submitted details are available in order administration, transactional emails, My Account order details, and WordPress privacy tools.

Key features:

* Receipt or Invoice document choice.
* Conditional invoice fields in classic and block checkout.
* Reuse of WooCommerce `billing_company` instead of a duplicate company field.
* Read-only warning when the merchant has hidden the core company field required for invoices.
* Local Greek VAT normalization and nine-digit checksum validation.
* WooCommerce CRUD storage and HPOS compatibility.
* Read-only scanner for likely duplicate checkout fields.
* Preview of known legacy invoice meta keys without changing orders.
* Personal-data export and erasure integration.
* Synthetic test coverage for Block/classic checkout with HPOS enabled and disabled.

The checksum is a format check, not proof of an active business. The plugin makes no AADE or VIES request.

Checkout GR does not issue documents, create PDFs or numbering, calculate tax, submit to myDATA, add COD fees, or migrate historical data automatically.

== Installation ==

1. Install and activate WooCommerce 10.8 or newer.
2. Upload and activate Lineweb Checkout GR.
3. Open WooCommerce > Checkout GR.
4. Review company-field, duplicate-field, and legacy-data diagnostics.
5. Test Receipt and Invoice through the checkout, order screen, email, and My Account flow before live use.

== Screenshots ==

1. Branded Checkout GR admin hub with compatibility and migration-preview diagnostics.
2. Invoice selected in the WooCommerce Checkout Block, revealing empty VAT number, tax office, and business activity fields in a synthetic demo.

== Frequently Asked Questions ==

= Does the VAT check confirm an active Greek business? =

No. Validation is performed locally and checks normalization, nine-digit format, and checksum only. The plugin does not contact AADE or VIES.

= Does it create or submit invoices? =

No. It collects and displays checkout data. It does not issue documents, create PDFs, number invoices, calculate tax, or submit to myDATA.

= Does it migrate fields from another plugin? =

No. The admin page provides a read-only preview for known legacy meta keys. It never performs an automatic bulk migration.

= Does it support both checkout types and HPOS? =

Yes. It registers official Additional Checkout Fields for the Checkout Block, supports classic Checkout, uses WooCommerce CRUD, and declares HPOS compatibility.

= What data leaves the store? =

None is sent to Lineweb. The plugin adds no telemetry, tracking, account, or external API request. Checkout values remain part of the WooCommerce order and participate in WordPress privacy export and erasure.

== Support and Security ==

For support, use https://lineweb.gr/contact/ and include versions, checkout type, and reproduction steps.

Report suspected vulnerabilities privately through https://lineweb.gr/contact/. Do not publish credentials or customer data.

== Changelog ==

= 0.1.0 =

* Initial classic and Checkout Block field contract.
* Added Greek VAT normalization and local checksum validation.
* Added HPOS-safe order storage, admin, email, My Account, privacy, conflict, and migration-preview support.
* Added fail-closed company-field diagnostics and bounded Store API validation.
* Added Block/classic, HPOS on/off integration and browser test coverage.
