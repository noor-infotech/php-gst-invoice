<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice;

/**
 * Validate an Indian GSTIN (Goods and Services Tax Identification Number).
 *
 * A GSTIN is 15 characters:
 *
 *     27 ABCDE 1234 F 1 Z 5
 *     |  |      |    | | | |
 *     |  |      |    | | | +-- checksum (base-36, see below)
 *     |  |      |    | | +---- always "Z"
 *     |  |      |    | +------ entity code (1 alphanumeric character)
 *     |  |      |    +--------- PAN holder's initial (1 letter)
 *     |  |      +-------------- PAN number (4 digits)
 *     |  +--------------------- PAN holder's name (5 letters)
 *     +------------------------ 2-digit state code (01-37)
 *
 * The checksum is the standard GSTIN check digit: each of the first 14
 * characters is converted to a base-36 value (0-9 = 0-9, A-Z = 10-35),
 * multiplied by a factor alternating 2, 1, 2, 1, ... starting with 2, and
 * the products are added digit-wise in base 36. The check character is
 * the value that brings the total up to a multiple of 36.
 *
 * This validates the *format and checksum only*. It cannot confirm that
 * a GSTIN is registered or belongs to a particular business — that check
 * needs the GST portal.
 */
final class GstinValidator
{
    /**
     * Indian state / Union Territory codes, 01-37, with names.
     * Source: the GST state code list published by CBIC.
     */
    public const STATE_CODES = [
        '01' => 'Jammu and Kashmir',
        '02' => 'Himachal Pradesh',
        '03' => 'Punjab',
        '04' => 'Chandigarh',
        '05' => 'Uttarakhand',
        '06' => 'Haryana',
        '07' => 'Delhi',
        '08' => 'Rajasthan',
        '09' => 'Uttar Pradesh',
        '10' => 'Bihar',
        '11' => 'Sikkim',
        '12' => 'Arunachal Pradesh',
        '13' => 'Nagaland',
        '14' => 'Manipur',
        '15' => 'Mizoram',
        '16' => 'Tripura',
        '17' => 'Meghalaya',
        '18' => 'Assam',
        '19' => 'West Bengal',
        '20' => 'Jharkhand',
        '21' => 'Odisha',
        '22' => 'Chhattisgarh',
        '23' => 'Madhya Pradesh',
        '24' => 'Gujarat',
        '25' => 'Daman and Diu',
        '26' => 'Dadra and Nagar Haveli',
        '27' => 'Maharashtra',
        '28' => 'Andhra Pradesh',
        '29' => 'Karnataka',
        '30' => 'Goa',
        '31' => 'Lakshadweep',
        '32' => 'Kerala',
        '33' => 'Tamil Nadu',
        '34' => 'Puducherry',
        '35' => 'Andaman and Nicobar Islands',
        '36' => 'Telangana',
        '37' => 'Andhra Pradesh',
    ];

    private const CHECK_CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * Is this GSTIN well-formed, with a correct checksum?
     * Lowercase letters are rejected — a GSTIN is always uppercase.
     */
    public static function isValid(string $gstin): bool
    {
        return self::validationError($gstin) === null;
    }

    /**
     * @throws \InvalidArgumentException with a clear reason when the GSTIN is invalid.
     */
    public static function validate(string $gstin): void
    {
        $error = self::validationError($gstin);

        if ($error !== null) {
            throw new \InvalidArgumentException("Invalid GSTIN '{$gstin}': {$error}");
        }
    }

    /**
     * Return the state name for a GSTIN's state code, or null if the code is not a real state code.
     */
    public static function stateName(string $gstin): ?string
    {
        if (strlen($gstin) !== 15) {
            return null;
        }

        return self::STATE_CODES[substr($gstin, 0, 2)] ?? null;
    }

    /**
     * Null when the GSTIN is valid, otherwise a human-readable reason.
     */
    private static function validationError(string $gstin): ?string
    {
        if (strlen($gstin) !== 15) {
            return 'a GSTIN must be exactly 15 characters long, got ' . strlen($gstin) . '.';
        }

        $stateCode = substr($gstin, 0, 2);

        if (! isset(self::STATE_CODES[$stateCode])) {
            return "state code '{$stateCode}' is not a valid Indian state code (01-37).";
        }

        if (! preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][0-9A-Z]Z[0-9A-Z]$/', $gstin)) {
            return 'it does not match the GSTIN pattern (2-digit state code, 5 letters, 4 digits, 1 letter, 1 alphanumeric, Z, 1 alphanumeric).';
        }

        $expected = self::checksumChar(substr($gstin, 0, 14));

        if ($gstin[14] !== $expected) {
            return "checksum does not match — expected '{$expected}' as the last character, got '{$gstin[14]}'.";
        }

        return null;
    }

    /**
     * Compute the GSTIN check character for the first 14 characters.
     */
    public static function checksumChar(string $firstFourteen): string
    {
        $factor = 2;
        $sum = 0;

        for ($i = 0; $i < 14; $i++) {
            $code = strpos(self::CHECK_CHARS, $firstFourteen[$i]);
            $product = $code * $factor;
            // Add the product digit-wise in base 36.
            $sum += intdiv($product, 36) + ($product % 36);
            $factor = $factor === 2 ? 1 : 2;
        }

        return self::CHECK_CHARS[(36 - ($sum % 36)) % 36];
    }
}
