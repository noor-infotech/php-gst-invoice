<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice\Tests;

use InvalidArgumentException;
use NoorInfotech\GstInvoice\GstinValidator;
use PHPUnit\Framework\TestCase;

/**
 * The "valid" GSTINs below are fictional: their PAN parts were invented
 * for these tests and their check characters were computed with the
 * GSTIN checksum algorithm itself. They are not any real business's GSTIN.
 */
final class GstinValidatorTest extends TestCase
{
    public function testValidMaharashtraGstin(): void
    {
        $this->assertTrue(GstinValidator::isValid('27ABCDE1234F1Z5'));
        $this->assertSame('Maharashtra', GstinValidator::stateName('27ABCDE1234F1Z5'));
    }

    public function testValidKarnatakaGstin(): void
    {
        $this->assertTrue(GstinValidator::isValid('29ABCDE1234F1Z3'));
        $this->assertSame('Karnataka', GstinValidator::stateName('29ABCDE1234F1Z3'));
    }

    public function testValidUttarPradeshGstin(): void
    {
        $this->assertTrue(GstinValidator::isValid('09ABCDE1234F1Z7'));
    }

    public function testChecksumCharacterComputation(): void
    {
        // The check character for the first 14 characters of the fictional
        // Maharashtra GSTIN above is '5'.
        $this->assertSame('5', GstinValidator::checksumChar('27ABCDE1234F1Z'));
        $this->assertSame('3', GstinValidator::checksumChar('29ABCDE1234F1Z'));
    }

    public function testTooShortRejected(): void
    {
        $this->assertFalse(GstinValidator::isValid('27ABCDE1234F1Z'));
    }

    public function testTooLongRejected(): void
    {
        $this->assertFalse(GstinValidator::isValid('27ABCDE1234F1Z55'));
    }

    public function testStateCodeZeroZeroRejected(): void
    {
        $this->assertFalse(GstinValidator::isValid('00ABCDE1234F1Z5'));
    }

    public function testStateCodeThirtyEightRejected(): void
    {
        $this->assertFalse(GstinValidator::isValid('38ABCDE1234F1Z5'));
    }

    public function testLowercaseRejected(): void
    {
        $this->assertFalse(GstinValidator::isValid('27abcde1234f1z5'));
    }

    public function testBadChecksumRejected(): void
    {
        // Same as the valid Maharashtra GSTIN, but the last character
        // is '6' instead of the correct '5'.
        $this->assertFalse(GstinValidator::isValid('27ABCDE1234F1Z6'));
    }

    public function testBadPanPatternRejected(): void
    {
        // The PAN part must be 5 letters + 4 digits + 1 letter;
        // here the 5-letter block contains digits.
        $this->assertFalse(GstinValidator::isValid('27ABC121234F1Z5'));
    }

    public function testMissingZRejected(): void
    {
        $this->assertFalse(GstinValidator::isValid('27ABCDE1234F1A5'));
    }

    public function testValidateThrowsWithReason(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/checksum does not match/');

        GstinValidator::validate('27ABCDE1234F1Z6');
    }

    public function testValidatePassesForValidGstin(): void
    {
        // No exception is thrown.
        GstinValidator::validate('27ABCDE1234F1Z5');
        $this->assertTrue(true);
    }

    public function testStateNameForUnknownCodeIsNull(): void
    {
        $this->assertNull(GstinValidator::stateName('99ABCDE1234F1Z5'));
    }
}
