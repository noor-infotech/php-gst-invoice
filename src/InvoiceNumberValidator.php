<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice;

/**
 * Validate a tax invoice number under Rule 46(b) of the CGST Rules, 2017:
 * a consecutive serial number, unique for a financial year, of at most
 * 16 characters, containing letters, digits, hyphens and slashes only.
 *
 * This checks the *format* only. It cannot check that a number is
 * consecutive or unique within a financial year — the caller's invoicing
 * system owns the series.
 */
final class InvoiceNumberValidator
{
    public const MAX_LENGTH = 16;

    public static function isValid(string $invoiceNumber): bool
    {
        return self::validationError($invoiceNumber) === null;
    }

    /**
     * @throws \InvalidArgumentException with a clear reason when the invoice number is invalid.
     */
    public static function validate(string $invoiceNumber): void
    {
        $error = self::validationError($invoiceNumber);

        if ($error !== null) {
            throw new \InvalidArgumentException("Invalid invoice number '{$invoiceNumber}': {$error}");
        }
    }

    private static function validationError(string $invoiceNumber): ?string
    {
        if ($invoiceNumber === '') {
            return 'an invoice number must not be empty.';
        }

        if (strlen($invoiceNumber) > self::MAX_LENGTH) {
            return 'an invoice number must be at most 16 characters long, got ' . strlen($invoiceNumber) . '.';
        }

        if (! preg_match('/^[A-Za-z0-9\-\/]+$/', $invoiceNumber)) {
            return 'an invoice number may contain only letters, digits, hyphens (-) and slashes (/).';
        }

        return null;
    }
}
