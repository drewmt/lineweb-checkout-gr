# Lineweb Checkout GR — Greek WooCommerce Receipt & Invoice Fields

A free Greek WooCommerce checkout plugin for receipt or invoice selection, ΑΦΜ validation, ΔΟΥ and business details, using one consistent field contract across classic Checkout and the official Checkout Block.

The plugin reuses WooCommerce's existing company field, validates the format and checksum of a Greek VAT number locally, and keeps the submitted details available throughout the order lifecycle. It is independently installable, GPL licensed, HPOS compatible, and makes no external validation requests.

## Screenshots

Both screenshots use an isolated local demo store and a synthetic invoice example. No customer or order data is included.

![Lineweb Checkout GR admin hub with compatibility diagnostics](wordpress-org-assets/screenshot-1.jpg)

![Invoice fields in the WooCommerce Checkout Block](wordpress-org-assets/screenshot-2.jpg)

## What it adds

- A required **Receipt / Invoice** document-type choice.
- Conditional invoice fields for company name, VAT number (ΑΦΜ), tax office (ΔΟΥ), and business activity.
- Reuse of WooCommerce `billing_company` instead of a second company field.
- A fail-closed diagnostic when the merchant has hidden the core company field.
- Greek VAT normalization plus a local nine-digit checksum check.
- A shared data contract for classic Checkout and the Checkout Block.
- Display in WooCommerce order administration, transactional emails, and My Account order details.
- A single document-details presentation on order confirmation and My Account, while preserving the official Checkout Block storage contract.
- WordPress personal-data export and erasure integration.
- Read-only diagnostics for likely duplicate checkout fields and known legacy order meta keys.

## Practical workflow

1. Open **WooCommerce → Checkout GR** after activation.
2. Review the duplicate-field diagnostic before running this plugin beside another Greek invoice-fields extension.
3. Confirm that the core WooCommerce company field is available. Checkout GR never changes this merchant setting automatically.
4. Check the legacy migration preview if the store has historical invoice data from another plugin. The preview does not change orders.
5. Test both Receipt and Invoice on the checkout type used by the store.
6. Confirm the details on the order screen, in transactional emails, and in the customer's My Account order view.

For an invoice, company name, VAT number, tax office, and business activity become required. For a receipt, the plugin removes its invoice-only order values.

## Requirements

- WordPress 6.9 or newer
- WooCommerce 10.8 or newer
- PHP 8.3 or newer

## Installation

1. Install and activate WooCommerce.
2. Upload the Lineweb Checkout GR ZIP from **Plugins → Add New → Upload Plugin**.
3. Activate the plugin.
4. Open **WooCommerce → Checkout GR** and review the diagnostics.
5. Test the complete checkout and email flow before using it on a live store.

## VAT validation: what it means

Validation is deliberately local. The plugin normalizes the entered value and checks the Greek nine-digit checksum. A passing checksum does **not** prove that a business is active, that its registration details are current, or that an invoice may legally be issued.

The plugin does not contact AADE or VIES.

## Verified checkout matrix

The source repository includes synthetic, local-only runtime and browser tests for Checkout Block and classic Checkout with HPOS both enabled and disabled. The journeys cover guest and logged-in checkout, invalid and valid VAT numbers, receipt data minimization, failed-payment retry, order administration, My Account, email fields, migration preview, and WordPress privacy export/erasure. No real order or customer data is used by the fixtures.

## Privacy

Checkout GR stores the selected document type and invoice details with the WooCommerce order. It integrates with the WordPress personal-data exporter and eraser.

The plugin adds no telemetry, Lineweb account, tracking, or external API request. Its admin diagnostics read the store's local checkout schema and order metadata only.

## Deliberate boundaries

Checkout GR does not:

- issue invoices or receipts;
- create PDFs or document numbering;
- calculate tax or provide tax/legal advice;
- validate a business through AADE or VIES;
- submit data to myDATA;
- add COD fees, courier logic, payment rules, or shipping rules;
- automatically migrate legacy order data.

## Support and security

Read the shared [support policy](SUPPORT.md). For reproducible support requests, use the [Lineweb contact form](https://lineweb.gr/contact/) and include the plugin version, WordPress/WooCommerce versions, checkout type, and steps to reproduce.

Please report suspected vulnerabilities privately as described in the [security policy](SECURITY.md). Do not include credentials, customer data, or production database exports.

## License

GPL-2.0-or-later.
