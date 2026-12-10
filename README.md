# php-gst-invoice

A small, framework-free PHP library for Indian GST invoices.

Give it line items and the supplier and place-of-supply states, and it
calculates the taxable values, the CGST/SGST or IGST split, the totals,
the round-off, and the amount in words — in Indian numbering. It works
in plain PHP, Laravel, WordPress, or any other PHP project. There is no
framework dependency and no configuration.

> **Not tax advice.** This library is a calculation helper only. It
> does not decide which GST rate applies to your goods or services, it
> does not file returns, and it does not do e-invoicing. GST rates are
> passed in by you — they are never hard-coded as "the" rate for a
> product. Confirm rates and rules with a tax professional before
> issuing an invoice.

## Features

- **CGST + SGST vs IGST, decided by place of supply** — same state as
  the supplier: CGST + SGST, each half the rate. Different state: IGST
  at the full rate. CGST + UTGST where the place of supply is a Union
  Territory without a legislature.
- **Configurable GST rates** — 0, 0.25, 1, 1.5, 3, 5, 12, 18, 28 and
  40 percent. Any other rate is rejected, so a typo fails loudly
  instead of silently producing a wrong invoice.
- **Discounts** reduce the taxable value before tax is calculated.
- **Money in integer paise internally** — no float rounding errors.
  Rupees are accepted as float, int, or numeric string.
- **Rounding stated plainly** — line values and tax to the paisa,
  grand total to the nearest rupee under Section 170 of the CGST Act,
  with the round-off shown as its own line.
- **Amount in words** in Indian numbering — lakh and crore, up to
  99 crore.
- **GSTIN validation** — format and the real checksum algorithm,
  with the full 01-37 Indian state code list.
- **Invoice number validation** under Rule 46(b) of the CGST Rules
  (max 16 characters, letters, digits, hyphens, slashes).
- **Rule 46 checklist** — checks an invoice against the mandatory
  tax invoice particulars (a checklist helper, not a legal guarantee).

## Requirements

- PHP 8.2 or newer
- Composer

## Installation

```bash
composer require noor-infotech/php-gst-invoice
```

## Usage

### Worked example 1: intra-state, Maharashtra → Maharashtra, 18%

A fictional shop in Maharashtra sells to a customer in Maharashtra:

```php
use NoorInfotech\GstInvoice\GstInvoice;

$result = GstInvoice::calculate([
    'supplierStateCode' => 27,        // Maharashtra
    'placeOfSupplyStateCode' => 27,   // Maharashtra — same state, so CGST + SGST
    'invoiceNumber' => 'NISS/26-27/001',
    'invoiceDate' => '2026-12-10',
    'items' => [
        [
            'description' => 'Cotton School Uniform',
            'hsn' => '6201',
            'quantity' => 10,
            'unit' => 'NOS',
            'unitPrice' => 500.00,
            'gstRate' => 18,
        ],
        [
            'description' => 'Notebook Pack',
            'hsn' => '4820',
            'quantity' => 20,
            'unit' => 'NOS',
            'unitPrice' => 100.00,
            'discount' => 100.00,
            'gstRate' => 18,
        ],
    ],
]);
```

The working, line by line:

| Line | Working | Taxable | CGST 9% | SGST 9% | Total |
| --- | --- | --- | --- | --- | --- |
| Cotton School Uniform | 10 × ₹500.00 | ₹5,000.00 | ₹450.00 | ₹450.00 | ₹5,900.00 |
| Notebook Pack | 20 × ₹100.00 − ₹100.00 discount | ₹1,900.00 | ₹171.00 | ₹171.00 | ₹2,242.00 |

Totals:

```
taxableValue:             ₹6,900.00
CGST:                       ₹621.00
SGST:                       ₹621.00
IGST:                         ₹0.00
totalTax:                 ₹1,242.00
grandTotalBeforeRounding: ₹8,142.00
roundOff:                     ₹0.00
grandTotal:                   ₹8,142
amountInWords: "Rupees Eight Thousand One Hundred Forty-Two Only"
```

### Worked example 2: inter-state, Maharashtra → Karnataka, 18%

The same rate, but the customer is in Karnataka, so the whole 18%
is charged as IGST:

```php
$result = GstInvoice::calculate([
    'supplierStateCode' => 27,        // Maharashtra
    'placeOfSupplyStateCode' => 29,   // Karnataka — different state, so IGST
    'invoiceNumber' => 'NISS/26-27/002',
    'invoiceDate' => '2026-12-10',
    'items' => [
        [
            'description' => 'School ERP Software Licence',
            'hsn' => '9983',
            'quantity' => 1,
            'unit' => 'NOS',
            'unitPrice' => 25000.00,
            'gstRate' => 18,
        ],
    ],
]);
```

| Line | Working | Taxable | IGST 18% | Total |
| --- | --- | --- | --- | --- |
| School ERP Software Licence | 1 × ₹25,000.00 | ₹25,000.00 | ₹4,500.00 | ₹29,500.00 |

Totals:

```
taxableValue:             ₹25,000.00
CGST:                         ₹0.00
SGST:                         ₹0.00
IGST:                     ₹4,500.00
totalTax:                 ₹4,500.00
grandTotalBeforeRounding: ₹29,500.00
roundOff:                     ₹0.00
grandTotal:                  ₹29,500
amountInWords: "Rupees Twenty-Nine Thousand Five Hundred Only"
```

### What `calculate()` returns

```php
[
    'supplierStateCode' => 27,
    'supplierState' => 'Maharashtra',
    'placeOfSupplyStateCode' => 27,
    'placeOfSupplyState' => 'Maharashtra',
    'supplyType' => 'intra-state',   // or 'inter-state'
    'taxType' => 'CGST+SGST',        // or 'CGST+UTGST' or 'IGST'
    'isUt' => false,
    'reverseCharge' => false,
    'invoiceNumber' => 'NISS/26-27/001',
    'invoiceDate' => '2026-12-10',
    'items' => [ /* per-line breakdowns: gross, taxableValue, gstRate,
                   cgstRate, sgstRate, utgstRate, igstRate,
                   cgst, sgst, utgst, igst, tax, total */ ],
    'taxByRate' => [ /* one summary per GST rate used */ ],
    'totals' => [
        'taxableValue' => 6900.00,
        'cgst' => 621.00,
        'sgst' => 621.00,
        'utgst' => 0.00,
        'igst' => 0.00,
        'totalTax' => 1242.00,
        'grandTotalBeforeRounding' => 8142.00,
        'roundOff' => 0.00,
        'grandTotal' => 8142,          // whole rupees, int
        'amountInWords' => 'Rupees Eight Thousand One Hundred Forty-Two Only',
    ],
]
```

## How rounding works

This is the part accountants check first, so it is stated exactly:

1. **Per line, to the paisa.** Each line's gross, taxable value, and
   each tax component is rounded half-up to 2 decimals. For example,
   a taxable value of ₹333.33 at 18% intra-state gives CGST
   ₹333.33 × 9% = ₹29.9997, rounded to **₹30.00**, and the same for
   SGST.
2. **Grand total, to the nearest rupee.** Section 170 of the CGST
   Act, 2017: an amount payable under the Act is rounded off to the
   nearest rupee — a fraction of 50 paise or more rounds up, less
   than 50 paise is ignored. So ₹10.49 becomes ₹10 (round-off
   −₹0.49) and ₹10.50 becomes ₹11 (round-off +₹0.50). The round-off
   is always between −₹0.50 and +₹0.50 and is shown as its own line,
   so the numbers always add up.

## Amount in words

```php
use NoorInfotech\GstInvoice\AmountInWords;

AmountInWords::toWords(123456);
// "Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six Only"

AmountInWords::toWords(10000000);
// "Rupees One Crore Only"

AmountInWords::toWords(0);
// "Rupees Zero Only"
```

Whole rupees only, up to 99 crore (999,999,999). Negative amounts
and amounts above the maximum throw `InvalidArgumentException`.

## GSTIN validation

```php
use NoorInfotech\GstInvoice\GstinValidator;

GstinValidator::isValid('27ABCDE1234F1Z5'); // true (fictional example)
GstinValidator::isValid('27ABCDE1234F1Z6'); // false — bad checksum
GstinValidator::isValid('27abcde1234f1z5'); // false — lowercase
GstinValidator::stateName('27ABCDE1234F1Z5'); // 'Maharashtra'

GstinValidator::validate('27ABCDE1234F1Z6');
// throws InvalidArgumentException: checksum does not match ...
```

This checks the format and the checksum (base-36, alternating
factors 2 and 1). It cannot confirm that a GSTIN is registered or
belongs to a particular business — that check needs the GST portal.

## Invoice number validation

```php
use NoorInfotech\GstInvoice\InvoiceNumberValidator;

InvoiceNumberValidator::isValid('NISS/26-27/001'); // true
InvoiceNumberValidator::isValid('ABCDEFGHIJKLMNOPQ'); // false — 17 characters
InvoiceNumberValidator::isValid('INV 001'); // false — space not allowed
```

Rule 46(b): at most 16 characters, letters, digits, hyphens and
slashes only, consecutive and unique for a financial year. This
checks the format only — your invoicing system owns the series.

## Rule 46 checklist

```php
use NoorInfotech\GstInvoice\Rule46Checklist;

$result = Rule46Checklist::check([
    'supplier' => ['name' => '...', 'address' => '...', 'gstin' => '...'],
    'recipient' => ['name' => '...', 'address' => '...', 'gstin' => '...'],
    'invoiceNumber' => 'NISS/26-27/001',
    'invoiceDate' => '2026-12-10',
    'supplierStateCode' => 27,
    'placeOfSupplyStateCode' => 27,
    'reverseCharge' => false,
    'items' => [['description' => '...', 'hsn' => '...', 'quantity' => 1, 'gstRate' => 18]],
]);

// ['complete' => true, 'missing' => []]
// or, when fields are missing:
// ['complete' => false, 'missing' => ['Supplier GSTIN', 'Place of supply', ...]]
```

It checks the mandatory particulars of a tax invoice under Rule 46
of the CGST Rules, 2017. It is a checklist helper, not a legal
guarantee: it cannot verify registration, consecutive numbering, or
a signature.

## What this library does not do

- **No e-invoicing, IRN, or QR code.** Those come from the GST
  e-invoice portal.
- **No GST filing or returns** (GSTR-1, GSTR-3B, and so on).
- **No input tax credit calculations.**
- **No tax advice.** See the notice at the top of this README.

## Examples

See [`examples/basic-usage.php`](examples/basic-usage.php) for a
runnable plain-PHP example with one intra-state and one inter-state
invoice. Run it after installing dependencies:

```bash
composer install
php examples/basic-usage.php
```

## Roadmap

- **v0.1.0** — this release: invoice calculation, rounding, amount
  in words, GSTIN and invoice-number validation, Rule 46 checklist.
- **v1.0.0** — once the library has been used in real projects and
  any rough edges are fixed.

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md)
before opening a pull request. In particular: money stays in integer
paise, every calculation needs a test with hand-computed values, and
examples must use fictional data only.

## Security

If you find a security issue, please read [SECURITY.md](SECURITY.md)
and report it privately instead of opening a public issue.

## Licence

MIT — see [LICENSE](LICENSE).

## Support

- Email: info@noorinfotech.co.in
- Website: https://noorinfotech.co.in
