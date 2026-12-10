<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice\Tests;

use InvalidArgumentException;
use NoorInfotech\GstInvoice\AmountInWords;
use PHPUnit\Framework\TestCase;

final class AmountInWordsTest extends TestCase
{
    public function testZero(): void
    {
        $this->assertSame('Rupees Zero Only', AmountInWords::toWords(0));
    }

    public function testSingleDigits(): void
    {
        $this->assertSame('Rupees One Only', AmountInWords::toWords(1));
        $this->assertSame('Rupees Nine Only', AmountInWords::toWords(9));
    }

    public function testTeensAndTens(): void
    {
        $this->assertSame('Rupees Eleven Only', AmountInWords::toWords(11));
        $this->assertSame('Rupees Nineteen Only', AmountInWords::toWords(19));
        $this->assertSame('Rupees Twenty Only', AmountInWords::toWords(20));
        $this->assertSame('Rupees Twenty-Three Only', AmountInWords::toWords(23));
        $this->assertSame('Rupees Ninety-Nine Only', AmountInWords::toWords(99));
    }

    public function testHundreds(): void
    {
        $this->assertSame('Rupees One Hundred Only', AmountInWords::toWords(100));
        $this->assertSame('Rupees One Hundred One Only', AmountInWords::toWords(101));
        $this->assertSame('Rupees Four Hundred Fifty-Six Only', AmountInWords::toWords(456));
    }

    public function testThousands(): void
    {
        $this->assertSame('Rupees One Thousand Only', AmountInWords::toWords(1000));
        $this->assertSame('Rupees Eight Thousand One Hundred Forty-Two Only', AmountInWords::toWords(8142));
        $this->assertSame('Rupees Twenty-Nine Thousand Five Hundred Only', AmountInWords::toWords(29500));
    }

    public function testLakhCase(): void
    {
        // 123,456 = 1 lakh, 23 thousand, 4 hundred, 56.
        $this->assertSame(
            'Rupees One Lakh Twenty-Three Thousand Four Hundred Fifty-Six Only',
            AmountInWords::toWords(123456)
        );
    }

    public function testOneLakh(): void
    {
        $this->assertSame('Rupees One Lakh Only', AmountInWords::toWords(100000));
    }

    public function testOneCrore(): void
    {
        $this->assertSame('Rupees One Crore Only', AmountInWords::toWords(10000000));
    }

    public function testTenCrore(): void
    {
        $this->assertSame('Rupees Ten Crore Only', AmountInWords::toWords(100000000));
    }

    public function testMaximum(): void
    {
        $this->assertSame(
            'Rupees Ninety-Nine Crore Ninety-Nine Lakh Ninety-Nine Thousand Nine Hundred Ninety-Nine Only',
            AmountInWords::toWords(999999999)
        );
    }

    public function testNegativeRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AmountInWords::toWords(-1);
    }

    public function testAboveMaximumRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        AmountInWords::toWords(1000000000);
    }
}
