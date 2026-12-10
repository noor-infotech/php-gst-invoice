<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice\Tests;

use InvalidArgumentException;
use NoorInfotech\GstInvoice\InvoiceNumberValidator;
use PHPUnit\Framework\TestCase;

final class InvoiceNumberValidatorTest extends TestCase
{
    public function testValidNumbers(): void
    {
        $this->assertTrue(InvoiceNumberValidator::isValid('NISS/26-27/001'));
        $this->assertTrue(InvoiceNumberValidator::isValid('INV-001'));
        $this->assertTrue(InvoiceNumberValidator::isValid('1'));
        $this->assertTrue(InvoiceNumberValidator::isValid('ABCDEFGHIJKLMNOP'));
    }

    public function testSixteenCharactersIsTheLimit(): void
    {
        // Exactly 16 characters is allowed.
        $this->assertTrue(InvoiceNumberValidator::isValid('ABCDEFGHIJKLMNOP'));
    }

    public function testSeventeenCharactersRejected(): void
    {
        $this->assertFalse(InvoiceNumberValidator::isValid('ABCDEFGHIJKLMNOPQ'));
    }

    public function testEmptyRejected(): void
    {
        $this->assertFalse(InvoiceNumberValidator::isValid(''));
    }

    public function testSpaceRejected(): void
    {
        $this->assertFalse(InvoiceNumberValidator::isValid('INV 001'));
    }

    public function testHashRejected(): void
    {
        $this->assertFalse(InvoiceNumberValidator::isValid('INV#001'));
    }

    public function testValidateThrowsWithReason(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/at most 16 characters/');

        InvoiceNumberValidator::validate('ABCDEFGHIJKLMNOPQ');
    }
}
