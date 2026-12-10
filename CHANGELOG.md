# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-12-10

### Added

- `GstInvoice::calculate()` — complete GST invoice calculation from line items:
  CGST + SGST for intra-state supplies, CGST + UTGST for Union Territories
  without a legislature, IGST for inter-state supplies, decided by place
  of supply.
- All money calculated in integer paise internally; rupees accepted as
  float, int, or numeric string.
- Configurable GST rates (0, 0.25, 1, 1.5, 3, 5, 12, 18, 28, 40 percent);
  any other rate is rejected.
- Discounts reduce the taxable value before tax is calculated.
- Rounding per Section 170 of the CGST Act: line values and tax to the
  paisa, grand total to the nearest rupee, with the round-off shown.
- `AmountInWords::toWords()` — amount in words in Indian numbering
  (lakh and crore), up to 99 crore.
- `GstinValidator` — GSTIN format and checksum validation, with the
  full 01-37 Indian state code list.
- `InvoiceNumberValidator` — Rule 46(b) invoice number format
  (max 16 characters, letters, digits, hyphens, slashes).
- `Rule46Checklist::check()` — checklist of the mandatory tax invoice
  particulars under Rule 46 of the CGST Rules.
- Tax summary grouped by GST rate.
- PHPUnit tests, GitHub Actions CI for PHP 8.2 and 8.3, README with
  two fully worked examples, CONTRIBUTING, SECURITY, and this changelog.
