<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice;

/**
 * Calculate an Indian GST invoice from line items.
 *
 * All money is calculated in integer paise internally, so there are no
 * float rounding errors. The public API accepts rupees (float, int or
 * numeric string) and returns rupees as floats with 2 decimals — plus
 * the grand total as whole rupees and the amount in words.
 *
 * Rounding, stated plainly so an accountant can check it:
 * - Each line's taxable value and each tax component is rounded half-up
 *   to the paisa (2 decimals).
 * - The grand total is then rounded to the nearest rupee under
 *   Section 170 of the CGST Act, 2017: a fraction of 50 paise or more
 *   rounds up, less than 50 paise is ignored. The difference is shown
 *   as "roundOff", which is always between -0.50 and +0.50.
 *
 * Tax split (IGST Act, sections 7-8): when the place of supply is in
 * the same state as the supplier, the supply is intra-state and the
 * rate is split equally into CGST + SGST (or CGST + UTGST when the
 * place of supply is a Union Territory without a legislature, isUt).
 * When it is in a different state, the supply is inter-state and the
 * full rate is charged as IGST alone.
 *
 * This is a calculation helper, not tax advice and not a filing tool.
 * It does not do e-invoicing, IRN, QR codes, GST returns, or input tax
 * credit. GST rates are passed in by the caller — they are never
 * hard-coded as "the" rate for a product. Confirm rates and rules with
 * a tax professional.
 *
 * Input shape for calculate():
 *
 *     [
 *         'supplierStateCode'        => 27,            // int, 1-37
 *         'placeOfSupplyStateCode'   => 27,            // int, 1-37
 *         'isUt'                     => false,         // optional, default false
 *         'reverseCharge'            => false,         // optional, default false
 *         'invoiceNumber'            => 'NISS/26-27/001',
 *         'invoiceDate'              => '2026-12-10',  // YYYY-MM-DD
 *         'items' => [
 *             [
 *                 'description' => 'Cotton School Uniform',
 *                 'hsn'         => '6201',
 *                 'quantity'    => 10,
 *                 'unit'        => 'NOS',
 *                 'unitPrice'   => 500.00,  // rupees
 *                 'discount'    => 0.00,    // rupees, optional, default 0
 *                 'gstRate'     => 18,      // one of the allowed rates below
 *             ],
 *         ],
 *     ]
 */
final class GstInvoice
{
    /**
     * GST rates the library accepts, in percent. Anything else is rejected
     * so a typo (e.g. 17 instead of 18) fails loudly instead of silently
     * producing a wrong invoice. The caller picks the rate that applies
     * to their goods or services — the library does not decide it.
     */
    public const ALLOWED_RATES = [0.0, 0.25, 1.0, 1.5, 3.0, 5.0, 12.0, 18.0, 28.0, 40.0];

    /**
     * Calculate a complete GST invoice.
     *
     * @return array The full invoice: supply type, per-line breakdowns,
     *               a tax summary grouped by rate, and totals including
     *               round-off, grand total and amount in words.
     *
     * @throws \InvalidArgumentException on any invalid input.
     */
    public static function calculate(array $invoice): array
    {
        $supplierState = self::stateCode($invoice, 'supplierStateCode');
        $placeOfSupply = self::stateCode($invoice, 'placeOfSupplyStateCode');
        $isUt = (bool) ($invoice['isUt'] ?? false);
        $reverseCharge = (bool) ($invoice['reverseCharge'] ?? false);

        $invoiceNumber = (string) ($invoice['invoiceNumber'] ?? '');
        InvoiceNumberValidator::validate($invoiceNumber);

        $invoiceDate = (string) ($invoice['invoiceDate'] ?? '');
        self::validateDate($invoiceDate);

        $items = $invoice['items'] ?? null;

        if (! is_array($items) || $items === []) {
            throw new \InvalidArgumentException('An invoice must have at least one line item.');
        }

        $intraState = $supplierState === $placeOfSupply;
        $taxType = $intraState ? ($isUt ? 'CGST+UTGST' : 'CGST+SGST') : 'IGST';

        $lines = [];
        $taxByRate = [];
        $totalTaxablePaise = 0;
        $totalCgstPaise = 0;
        $totalSgstPaise = 0;
        $totalUtgstPaise = 0;
        $totalIgstPaise = 0;

        foreach ($items as $index => $item) {
            $line = self::calculateLine($item, $index, $intraState, $isUt);
            $lines[] = $line;

            $totalTaxablePaise += $line['_taxablePaise'];
            $totalCgstPaise += $line['_cgstPaise'];
            $totalSgstPaise += $line['_sgstPaise'];
            $totalUtgstPaise += $line['_utgstPaise'];
            $totalIgstPaise += $line['_igstPaise'];

            $rateKey = $line['gstRateKey'];
            $taxByRate[$rateKey] ??= [
                'gstRate' => $line['gstRate'],
                'taxableValue' => 0.0,
                'cgst' => 0.0,
                'sgst' => 0.0,
                'utgst' => 0.0,
                'igst' => 0.0,
                'tax' => 0.0,
            ];
            $taxByRate[$rateKey]['taxableValue'] += $line['taxableValue'];
            $taxByRate[$rateKey]['cgst'] += $line['cgst'];
            $taxByRate[$rateKey]['sgst'] += $line['sgst'];
            $taxByRate[$rateKey]['utgst'] += $line['utgst'];
            $taxByRate[$rateKey]['igst'] += $line['igst'];
            $taxByRate[$rateKey]['tax'] += $line['tax'];
        }

        // Strip the internal paise fields from the lines before returning.
        foreach ($lines as &$line) {
            unset(
                $line['_taxablePaise'], $line['_cgstPaise'], $line['_sgstPaise'],
                $line['_utgstPaise'], $line['_igstPaise'], $line['gstRateKey']
            );
        }
        unset($line);

        // Round the tax-by-rate money to 2 decimals so the sums are exact.
        foreach ($taxByRate as &$summary) {
            foreach (['taxableValue', 'cgst', 'sgst', 'utgst', 'igst', 'tax'] as $field) {
                $summary[$field] = round($summary[$field], 2);
            }
        }
        unset($summary);

        $totalTaxPaise = $totalCgstPaise + $totalSgstPaise + $totalUtgstPaise + $totalIgstPaise;
        $beforeRoundingPaise = $totalTaxablePaise + $totalTaxPaise;

        // Section 170, CGST Act: round the grand total to the nearest rupee.
        $grandTotalPaise = self::roundDiv($beforeRoundingPaise, 100) * 100;
        $roundOffPaise = $grandTotalPaise - $beforeRoundingPaise;
        $grandTotal = intdiv($grandTotalPaise, 100);

        return [
            'supplierStateCode' => $supplierState,
            'supplierState' => GstinValidator::STATE_CODES[str_pad((string) $supplierState, 2, '0', STR_PAD_LEFT)],
            'placeOfSupplyStateCode' => $placeOfSupply,
            'placeOfSupplyState' => GstinValidator::STATE_CODES[str_pad((string) $placeOfSupply, 2, '0', STR_PAD_LEFT)],
            'supplyType' => $intraState ? 'intra-state' : 'inter-state',
            'taxType' => $taxType,
            'isUt' => $isUt,
            'reverseCharge' => $reverseCharge,
            'invoiceNumber' => $invoiceNumber,
            'invoiceDate' => $invoiceDate,
            'items' => $lines,
            'taxByRate' => array_values($taxByRate),
            'totals' => [
                'taxableValue' => self::paiseToRupees($totalTaxablePaise),
                'cgst' => self::paiseToRupees($totalCgstPaise),
                'sgst' => self::paiseToRupees($totalSgstPaise),
                'utgst' => self::paiseToRupees($totalUtgstPaise),
                'igst' => self::paiseToRupees($totalIgstPaise),
                'totalTax' => self::paiseToRupees($totalTaxPaise),
                'grandTotalBeforeRounding' => self::paiseToRupees($beforeRoundingPaise),
                'roundOff' => self::paiseToRupees($roundOffPaise),
                'grandTotal' => $grandTotal,
                'amountInWords' => AmountInWords::toWords($grandTotal),
            ],
        ];
    }

    /**
     * Calculate one line item. Returns the public line plus internal
     * paise fields (stripped by calculate() before returning).
     */
    private static function calculateLine(array $item, int $index, bool $intraState, bool $isUt): array
    {
        $label = 'Item ' . ($index + 1);

        $description = (string) ($item['description'] ?? '');

        if ($description === '') {
            throw new \InvalidArgumentException($label . ': description must not be empty.');
        }

        $hsn = (string) ($item['hsn'] ?? '');

        if ($hsn === '') {
            throw new \InvalidArgumentException($label . ': HSN or SAC code must not be empty.');
        }

        $quantity = $item['quantity'] ?? null;

        if (! is_numeric($quantity) || (float) $quantity <= 0) {
            throw new \InvalidArgumentException($label . ': quantity must be greater than 0.');
        }

        $quantity = (float) $quantity;
        $unit = (string) ($item['unit'] ?? '');

        if ($unit === '') {
            throw new \InvalidArgumentException($label . ': unit must not be empty.');
        }

        if (! isset($item['unitPrice']) || ! is_numeric($item['unitPrice']) || (float) $item['unitPrice'] < 0) {
            throw new \InvalidArgumentException($label . ': unitPrice must be 0 or more.');
        }

        $unitPricePaise = self::toPaise($item['unitPrice']);
        $discountPaise = self::toPaise($item['discount'] ?? 0);

        if ($discountPaise < 0) {
            throw new \InvalidArgumentException($label . ': discount must be 0 or more.');
        }

        if (! isset($item['gstRate']) || ! is_numeric($item['gstRate'])) {
            throw new \InvalidArgumentException($label . ': gstRate is required.');
        }

        $gstRate = (float) $item['gstRate'];

        if (! in_array($gstRate, self::ALLOWED_RATES, true)) {
            throw new \InvalidArgumentException(
                $label . ': gstRate ' . $gstRate . ' is not an accepted GST rate. Accepted rates: '
                . implode(', ', self::ALLOWED_RATES) . '.'
            );
        }

        // Gross = quantity x unit price, rounded half-up to the paisa.
        $grossPaise = (int) round($quantity * $unitPricePaise, 0, PHP_ROUND_HALF_UP);
        $taxablePaise = $grossPaise - $discountPaise;

        if ($discountPaise >= $grossPaise && $grossPaise > 0) {
            throw new \InvalidArgumentException($label . ': discount must be less than the line gross value.');
        }

        if ($taxablePaise < 0) {
            throw new \InvalidArgumentException($label . ': discount must be less than the line gross value.');
        }

        // Rate in hundredths of a percent, e.g. 18% -> 1800, 0.25% -> 25.
        $rateHundredths = (int) round($gstRate * 100);

        $cgstPaise = 0;
        $sgstPaise = 0;
        $utgstPaise = 0;
        $igstPaise = 0;
        $cgstRate = 0.0;
        $sgstRate = 0.0;
        $utgstRate = 0.0;
        $igstRate = 0.0;

        if ($intraState) {
            // Each half is taxable x (rate / 2) / 100, rounded half-up to the paisa.
            $halfPaise = self::roundDiv($taxablePaise * $rateHundredths, 20000);
            $cgstPaise = $halfPaise;
            $cgstRate = $gstRate / 2;

            if ($isUt) {
                $utgstPaise = $halfPaise;
                $utgstRate = $gstRate / 2;
            } else {
                $sgstPaise = $halfPaise;
                $sgstRate = $gstRate / 2;
            }
        } else {
            $igstPaise = self::roundDiv($taxablePaise * $rateHundredths, 10000);
            $igstRate = $gstRate;
        }

        $taxPaise = $cgstPaise + $sgstPaise + $utgstPaise + $igstPaise;

        return [
            'description' => $description,
            'hsn' => $hsn,
            'quantity' => $quantity,
            'unit' => $unit,
            'unitPrice' => self::paiseToRupees($unitPricePaise),
            'discount' => self::paiseToRupees($discountPaise),
            'gross' => self::paiseToRupees($grossPaise),
            'taxableValue' => self::paiseToRupees($taxablePaise),
            'gstRate' => $gstRate,
            'cgstRate' => $cgstRate,
            'sgstRate' => $sgstRate,
            'utgstRate' => $utgstRate,
            'igstRate' => $igstRate,
            'cgst' => self::paiseToRupees($cgstPaise),
            'sgst' => self::paiseToRupees($sgstPaise),
            'utgst' => self::paiseToRupees($utgstPaise),
            'igst' => self::paiseToRupees($igstPaise),
            'tax' => self::paiseToRupees($taxPaise),
            'total' => self::paiseToRupees($taxablePaise + $taxPaise),
            // Internal fields, removed before the result is returned.
            '_taxablePaise' => $taxablePaise,
            '_cgstPaise' => $cgstPaise,
            '_sgstPaise' => $sgstPaise,
            '_utgstPaise' => $utgstPaise,
            '_igstPaise' => $igstPaise,
            'gstRateKey' => self::rateKey($gstRate),
        ];
    }

    private static function stateCode(array $invoice, string $field): int
    {
        $code = $invoice[$field] ?? null;

        if (! is_int($code) && ! (is_string($code) && ctype_digit($code))) {
            throw new \InvalidArgumentException("{$field} must be an integer Indian state code (1-37).");
        }

        $code = (int) $code;
        $padded = str_pad((string) $code, 2, '0', STR_PAD_LEFT);

        if (! isset(GstinValidator::STATE_CODES[$padded])) {
            throw new \InvalidArgumentException("{$field} '{$code}' is not a valid Indian state code (1-37).");
        }

        return $code;
    }

    private static function validateDate(string $date): void
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)
            || ! checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])
        ) {
            throw new \InvalidArgumentException("invoiceDate '{$date}' must be a valid date in YYYY-MM-DD format.");
        }
    }

    /**
     * Convert rupees to integer paise, half-up. Accepts float, int or
     * numeric string so callers can pass 1000.50, 1000 or "1000.50".
     */
    public static function toPaise(float|int|string $rupees): int
    {
        if (! is_numeric($rupees)) {
            throw new \InvalidArgumentException('A money amount must be numeric, got ' . var_export($rupees, true) . '.');
        }

        return (int) round((float) $rupees * 100, 0, PHP_ROUND_HALF_UP);
    }

    public static function paiseToRupees(int $paise): float
    {
        return round($paise / 100, 2);
    }

    /**
     * Half-up integer division for non-negative numbers.
     */
    private static function roundDiv(int $numerator, int $denominator): int
    {
        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }

    /**
     * A stable array key for a rate: 18 -> "18", 0.25 -> "0.25", 1.5 -> "1.5".
     */
    private static function rateKey(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
    }
}
