<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice;

/**
 * Check an invoice against the mandatory particulars of a tax invoice
 * under Rule 46 of the CGST Rules, 2017 (Section 31 of the CGST Act).
 *
 *     $result = Rule46Checklist::check($invoice);
 *     // ['complete' => false, 'missing' => ['Recipient GSTIN or state', ...]]
 *
 * This is a *checklist helper, not a legal guarantee*: it can only check
 * the fields it is given, it cannot verify that a GSTIN is registered,
 * that an invoice number is consecutive for the financial year, or that
 * a signature is present. Confirm compliance with a tax professional.
 *
 * Expected input shape (only the fields below are read):
 *
 *     [
 *         'supplier' => ['name' => ..., 'address' => ..., 'gstin' => ...],
 *         'recipient' => ['name' => ..., 'address' => ..., 'gstin' => ..., 'state' => ...],
 *         'invoiceNumber' => '...',
 *         'invoiceDate' => '2026-12-10',
 *         'supplierStateCode' => 27,
 *         'placeOfSupplyStateCode' => 27,
 *         'reverseCharge' => false,
 *         'items' => [['description' => ..., 'hsn' => ..., 'quantity' => ...], ...],
 *     ]
 */
final class Rule46Checklist
{
    /**
     * @return array{complete: bool, missing: string[]}
     */
    public static function check(array $invoice): array
    {
        $missing = [];

        $supplier = $invoice['supplier'] ?? [];
        $recipient = $invoice['recipient'] ?? [];
        $items = $invoice['items'] ?? [];

        if (! is_array($supplier)) {
            $supplier = [];
        }

        if (! is_array($recipient)) {
            $recipient = [];
        }

        if (! is_array($items)) {
            $items = [];
        }

        if (empty($supplier['name'])) {
            $missing[] = 'Supplier name';
        }

        if (empty($supplier['address'])) {
            $missing[] = 'Supplier address';
        }

        if (empty($supplier['gstin'])) {
            $missing[] = 'Supplier GSTIN';
        } elseif (! GstinValidator::isValid((string) $supplier['gstin'])) {
            $missing[] = 'Supplier GSTIN is invalid';
        }

        if (empty($invoice['invoiceNumber'])) {
            $missing[] = 'Invoice number';
        } elseif (! InvoiceNumberValidator::isValid((string) $invoice['invoiceNumber'])) {
            $missing[] = 'Invoice number is invalid';
        }

        if (empty($invoice['invoiceDate'])) {
            $missing[] = 'Invoice date';
        }

        if (empty($recipient['name'])) {
            $missing[] = 'Recipient name';
        }

        if (empty($recipient['address'])) {
            $missing[] = 'Recipient address';
        }

        // Rule 46(d)-(f): a registered recipient needs a GSTIN; an
        // unregistered recipient needs at least their state (name and code).
        if (empty($recipient['gstin']) && empty($recipient['state'])) {
            $missing[] = 'Recipient GSTIN or state';
        } elseif (! empty($recipient['gstin']) && ! GstinValidator::isValid((string) $recipient['gstin'])) {
            $missing[] = 'Recipient GSTIN is invalid';
        }

        if (! isset($invoice['supplierStateCode'])) {
            $missing[] = 'Supplier state code';
        }

        if (! isset($invoice['placeOfSupplyStateCode'])) {
            $missing[] = 'Place of supply';
        }

        if (! array_key_exists('reverseCharge', $invoice)) {
            $missing[] = 'Reverse charge flag';
        }

        if ($items === []) {
            $missing[] = 'At least one line item';
            $missing[] = 'Description of goods or services';
            $missing[] = 'HSN or SAC code';
            $missing[] = 'Quantity';
            $missing[] = 'Taxable value';
            $missing[] = 'Tax rate and tax amount split';
        } else {
            foreach ($items as $index => $item) {
                $label = 'Line ' . ($index + 1);

                if (empty($item['description'])) {
                    $missing[] = $label . ': description of goods or services';
                }

                if (empty($item['hsn'])) {
                    $missing[] = $label . ': HSN or SAC code';
                }

                if (! isset($item['quantity']) || $item['quantity'] === '' || $item['quantity'] === null) {
                    $missing[] = $label . ': quantity';
                }

                if (! isset($item['gstRate'])) {
                    $missing[] = $label . ': tax rate';
                }
            }
        }

        return [
            'complete' => $missing === [],
            'missing' => array_values(array_unique($missing)),
        ];
    }
}
