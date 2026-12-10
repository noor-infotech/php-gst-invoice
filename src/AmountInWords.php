<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice;

/**
 * Convert a whole-rupee amount into words using Indian numbering
 * (lakh and crore, not million and billion).
 *
 *     AmountInWords::toWords(123456);
 *     // "Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six Only"
 *
 * Whole rupees only — paise are not converted. The caller should round
 * the grand total to whole rupees first (see GstInvoice).
 */
final class AmountInWords
{
    /** Largest amount supported: 99 crore (999,999,999). */
    public const MAX_RUPEES = 999_999_999;

    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety',
    ];

    /**
     * @throws \InvalidArgumentException when the amount is negative or above the supported maximum.
     */
    public static function toWords(int $rupees): string
    {
        if ($rupees < 0) {
            throw new \InvalidArgumentException("Amount in words cannot be negative, got {$rupees}.");
        }

        if ($rupees > self::MAX_RUPEES) {
            throw new \InvalidArgumentException(
                'Amount in words supports up to 99 crore (999999999), got ' . $rupees . '.'
            );
        }

        if ($rupees === 0) {
            return 'Rupees Zero Only';
        }

        $parts = [];

        // Indian grouping: crore (10,000,000), then lakh (100,000),
        // then thousand, then the last three digits (hundreds + tens).
        $crore = intdiv($rupees, 10_000_000);
        $remainder = $rupees % 10_000_000;

        $lakh = intdiv($remainder, 100_000);
        $remainder %= 100_000;

        $thousand = intdiv($remainder, 1_000);
        $remainder %= 1_000;

        $hundred = intdiv($remainder, 100);
        $lastTwo = $remainder % 100;

        if ($crore > 0) {
            $parts[] = self::twoDigits($crore) . ' Crore';
        }

        if ($lakh > 0) {
            $parts[] = self::twoDigits($lakh) . ' Lakh';
        }

        if ($thousand > 0) {
            $parts[] = self::twoDigits($thousand) . ' Thousand';
        }

        if ($hundred > 0) {
            $parts[] = self::ONES[$hundred] . ' Hundred';
        }

        if ($lastTwo > 0) {
            $parts[] = self::twoDigits($lastTwo);
        }

        return 'Rupees ' . implode(' ', $parts) . ' Only';
    }

    /**
     * Words for a number from 1 to 99.
     */
    private static function twoDigits(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        $tens = self::TENS[intdiv($number, 10)];
        $ones = $number % 10;

        return $ones === 0 ? $tens : $tens . '-' . self::ONES[$ones];
    }
}
