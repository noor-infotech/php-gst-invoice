<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice\Tests;

use InvalidArgumentException;
use NoorInfotech\GstInvoice\GstInvoice;
use PHPUnit\Framework\TestCase;

/**
 * Worked examples (hand-computed — see the comments):
 *
 * Example 1, intra-state Maharashtra (27 -> 27), 18%:
 *   Line 1: 10 x 500.00 = 5,000.00 taxable; CGST 9% = 450.00, SGST 9% = 450.00; total 5,900.00
 *   Line 2: 20 x 100.00 = 2,000.00 gross, less discount 100.00 = 1,900.00 taxable;
 *           CGST 9% = 171.00, SGST 9% = 171.00; total 2,242.00
 *   Totals: taxable 6,900.00, CGST 621.00, SGST 621.00, tax 1,242.00,
 *           grand total before rounding 8,142.00, round-off 0.00, grand total 8,142.
 *
 * Example 2, inter-state Maharashtra (27) -> Karnataka (29), 18%:
 *   Line 1: 1 x 25,000.00 = 25,000.00 taxable; IGST 18% = 4,500.00; total 29,500.00
 *   Totals: taxable 25,000.00, IGST 4,500.00, tax 4,500.00,
 *           grand total before rounding 29,500.00, round-off 0.00, grand total 29,500.
 */
final class GstInvoiceTest extends TestCase
{
    public function testIntraStateEighteenPercent(): void
    {
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'NISS/26-27/001',
            'invoiceDate' => '2026-12-10',
            'items' => [
                [
                    'description' => 'Cotton School Uniform',
                    'hsn' => '6201',
                    'quantity' => 10,
                    'unit' => 'NOS',
                    'unitPrice' => 500.00,
                    'discount' => 0.00,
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

        $this->assertSame('intra-state', $result['supplyType']);
        $this->assertSame('CGST+SGST', $result['taxType']);
        $this->assertSame('Maharashtra', $result['supplierState']);
        $this->assertSame('Maharashtra', $result['placeOfSupplyState']);

        // Line 1: 10 x 500 = 5,000; CGST 450, SGST 450.
        $this->assertSame(5000.00, $result['items'][0]['gross']);
        $this->assertSame(5000.00, $result['items'][0]['taxableValue']);
        $this->assertSame(450.00, $result['items'][0]['cgst']);
        $this->assertSame(450.00, $result['items'][0]['sgst']);
        $this->assertSame(0.00, $result['items'][0]['igst']);
        $this->assertSame(9.0, $result['items'][0]['cgstRate']);
        $this->assertSame(9.0, $result['items'][0]['sgstRate']);
        $this->assertSame(5900.00, $result['items'][0]['total']);

        // Line 2: 20 x 100 = 2,000 gross, -100 discount = 1,900 taxable; CGST 171, SGST 171.
        $this->assertSame(2000.00, $result['items'][1]['gross']);
        $this->assertSame(100.00, $result['items'][1]['discount']);
        $this->assertSame(1900.00, $result['items'][1]['taxableValue']);
        $this->assertSame(171.00, $result['items'][1]['cgst']);
        $this->assertSame(171.00, $result['items'][1]['sgst']);
        $this->assertSame(2242.00, $result['items'][1]['total']);

        $totals = $result['totals'];
        $this->assertSame(6900.00, $totals['taxableValue']);
        $this->assertSame(621.00, $totals['cgst']);
        $this->assertSame(621.00, $totals['sgst']);
        $this->assertSame(0.00, $totals['igst']);
        $this->assertSame(1242.00, $totals['totalTax']);
        $this->assertSame(8142.00, $totals['grandTotalBeforeRounding']);
        $this->assertSame(0.00, $totals['roundOff']);
        $this->assertSame(8142, $totals['grandTotal']);
        $this->assertSame('Rupees Eight Thousand One Hundred Forty-Two Only', $totals['amountInWords']);

        // Tax summary grouped by rate.
        $this->assertCount(1, $result['taxByRate']);
        $this->assertSame(18.0, $result['taxByRate'][0]['gstRate']);
        $this->assertSame(6900.00, $result['taxByRate'][0]['taxableValue']);
        $this->assertSame(1242.00, $result['taxByRate'][0]['tax']);
    }

    public function testInterStateEighteenPercent(): void
    {
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 29,
            'invoiceNumber' => 'NISS/26-27/002',
            'invoiceDate' => '2026-12-10',
            'items' => [
                [
                    'description' => 'School ERP Software Licence',
                    'hsn' => '9983',
                    'quantity' => 1,
                    'unit' => 'NOS',
                    'unitPrice' => 25000.00,
                    'discount' => 0.00,
                    'gstRate' => 18,
                ],
            ],
        ]);

        $this->assertSame('inter-state', $result['supplyType']);
        $this->assertSame('IGST', $result['taxType']);
        $this->assertSame('Karnataka', $result['placeOfSupplyState']);

        // 1 x 25,000 = 25,000 taxable; IGST 18% = 4,500.
        $this->assertSame(25000.00, $result['items'][0]['taxableValue']);
        $this->assertSame(0.00, $result['items'][0]['cgst']);
        $this->assertSame(0.00, $result['items'][0]['sgst']);
        $this->assertSame(4500.00, $result['items'][0]['igst']);
        $this->assertSame(18.0, $result['items'][0]['igstRate']);
        $this->assertSame(29500.00, $result['items'][0]['total']);

        $totals = $result['totals'];
        $this->assertSame(25000.00, $totals['taxableValue']);
        $this->assertSame(4500.00, $totals['igst']);
        $this->assertSame(4500.00, $totals['totalTax']);
        $this->assertSame(29500.00, $totals['grandTotalBeforeRounding']);
        $this->assertSame(0.00, $totals['roundOff']);
        $this->assertSame(29500, $totals['grandTotal']);
        $this->assertSame('Rupees Twenty-Nine Thousand Five Hundred Only', $totals['amountInWords']);
    }

    public function testUtgstInsteadOfSgst(): void
    {
        // Lakshadweep (31) is a Union Territory without a legislature:
        // intra-state supply charges CGST + UTGST, not SGST.
        $result = GstInvoice::calculate([
            'supplierStateCode' => 31,
            'placeOfSupplyStateCode' => 31,
            'isUt' => true,
            'invoiceNumber' => 'INV-001',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 1000.00, 'gstRate' => 18],
            ],
        ]);

        $this->assertSame('intra-state', $result['supplyType']);
        $this->assertSame('CGST+UTGST', $result['taxType']);
        $this->assertSame(90.00, $result['items'][0]['cgst']);
        $this->assertSame(0.00, $result['items'][0]['sgst']);
        $this->assertSame(90.00, $result['items'][0]['utgst']);
        $this->assertSame(0.00, $result['items'][0]['igst']);
        $this->assertSame(1180.00, $result['items'][0]['total']);
    }

    public function testFivePercentIntraState(): void
    {
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-002',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 1000.00, 'gstRate' => 5],
            ],
        ]);

        // 5% splits into CGST 2.5% = 25.00 and SGST 2.5% = 25.00.
        $this->assertSame(25.00, $result['items'][0]['cgst']);
        $this->assertSame(25.00, $result['items'][0]['sgst']);
        $this->assertSame(2.5, $result['items'][0]['cgstRate']);
        $this->assertSame(1050.00, $result['items'][0]['total']);
    }

    public function testFortyPercentInterState(): void
    {
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 29,
            'invoiceNumber' => 'INV-003',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 1000.00, 'gstRate' => 40],
            ],
        ]);

        // Inter-state 40% is IGST 400.00, no CGST/SGST.
        $this->assertSame(400.00, $result['items'][0]['igst']);
        $this->assertSame(1400.00, $result['items'][0]['total']);
    }

    public function testTaxRoundedToPaisaPerLine(): void
    {
        // Taxable 333.33 at 18% intra-state: each 9% half is 333.33 x 0.09
        // = 29.9997, rounded half-up to the paisa = 30.00.
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-004',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 333.33, 'gstRate' => 18],
            ],
        ]);

        $this->assertSame(30.00, $result['items'][0]['cgst']);
        $this->assertSame(30.00, $result['items'][0]['sgst']);
        $this->assertSame(393.33, $result['totals']['grandTotalBeforeRounding']);
    }

    public function testGrandTotalRoundsDownBelowFiftyPaise(): void
    {
        // Section 170: 10.49 -> 10, round-off -0.49.
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-005',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 10.49, 'gstRate' => 0],
            ],
        ]);

        $this->assertSame(10.49, $result['totals']['grandTotalBeforeRounding']);
        $this->assertSame(-0.49, $result['totals']['roundOff']);
        $this->assertSame(10, $result['totals']['grandTotal']);
    }

    public function testGrandTotalRoundsUpAtFiftyPaise(): void
    {
        // Section 170: 10.50 -> 11, round-off +0.50.
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-006',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 10.50, 'gstRate' => 0],
            ],
        ]);

        $this->assertSame(10.50, $result['totals']['grandTotalBeforeRounding']);
        $this->assertSame(0.50, $result['totals']['roundOff']);
        $this->assertSame(11, $result['totals']['grandTotal']);
        $this->assertSame('Rupees Eleven Only', $result['totals']['amountInWords']);
    }

    public function testRoundOffAlwaysWithinFiftyPaise(): void
    {
        // 99.99 rounds to 100 with round-off +0.01; the magnitude never exceeds 0.50.
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-007',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 99.99, 'gstRate' => 0],
            ],
        ]);

        $this->assertSame(0.01, $result['totals']['roundOff']);
        $this->assertSame(100, $result['totals']['grandTotal']);
        $this->assertTrue(abs($result['totals']['roundOff']) <= 0.50);
    }

    public function testReverseChargeFlagIsKept(): void
    {
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'reverseCharge' => true,
            'invoiceNumber' => 'INV-008',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'gstRate' => 18],
            ],
        ]);

        $this->assertTrue($result['reverseCharge']);
    }

    public function testTaxByRateGroupsMultipleRates(): void
    {
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-009',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'A', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 1000.00, 'gstRate' => 5],
                ['description' => 'B', 'hsn' => '1002', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 1000.00, 'gstRate' => 18],
            ],
        ]);

        $this->assertCount(2, $result['taxByRate']);
        // 5% line: taxable 1,000, tax 50. 18% line: taxable 1,000, tax 180.
        $this->assertSame(5.0, $result['taxByRate'][0]['gstRate']);
        $this->assertSame(50.00, $result['taxByRate'][0]['tax']);
        $this->assertSame(18.0, $result['taxByRate'][1]['gstRate']);
        $this->assertSame(180.00, $result['taxByRate'][1]['tax']);
    }

    public function testEmptyItemsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/at least one line item/');

        GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-010',
            'invoiceDate' => '2026-12-10',
            'items' => [],
        ]);
    }

    public function testInvalidRateRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/not an accepted GST rate/');

        GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-011',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'gstRate' => 17],
            ],
        ]);
    }

    public function testRateSixRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-012',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'gstRate' => 6],
            ],
        ]);
    }

    public function testInvalidStateCodeRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/not a valid Indian state code/');

        GstInvoice::calculate([
            'supplierStateCode' => 99,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-013',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'gstRate' => 18],
            ],
        ]);
    }

    public function testInvalidDateRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-014',
            'invoiceDate' => '10-12-2026',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'gstRate' => 18],
            ],
        ]);
    }

    public function testDiscountEqualToGrossRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/discount must be less than/');

        GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-015',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'discount' => 100.00, 'gstRate' => 18],
            ],
        ]);
    }

    public function testZeroQuantityRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-016',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 0, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'gstRate' => 18],
            ],
        ]);
    }

    public function testLongInvoiceNumberRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'ABCDEFGHIJKLMNOPQ',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'unit' => 'NOS',
                 'unitPrice' => 100.00, 'gstRate' => 18],
            ],
        ]);
    }

    public function testRupeesAcceptedAsString(): void
    {
        $result = GstInvoice::calculate([
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 27,
            'invoiceNumber' => 'INV-017',
            'invoiceDate' => '2026-12-10',
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 2, 'unit' => 'NOS',
                 'unitPrice' => '1000.50', 'gstRate' => 18],
            ],
        ]);

        // 2 x 1,000.50 = 2,001.00 taxable; CGST 180.09, SGST 180.09 (2,001 x 9% = 180.09).
        $this->assertSame(2001.00, $result['items'][0]['taxableValue']);
        $this->assertSame(180.09, $result['items'][0]['cgst']);
        $this->assertSame(2361.18, $result['items'][0]['total']);
    }
}
