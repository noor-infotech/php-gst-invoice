<?php

declare(strict_types=1);

namespace NoorInfotech\GstInvoice\Tests;

use NoorInfotech\GstInvoice\Rule46Checklist;
use PHPUnit\Framework\TestCase;

final class Rule46ChecklistTest extends TestCase
{
    private function completeInvoice(): array
    {
        return [
            'supplier' => [
                'name' => 'Fictional Traders',
                'address' => '1 Market Road, Malegaon, Maharashtra',
                'gstin' => '27ABCDE1234F1Z5',
            ],
            'recipient' => [
                'name' => 'Fictional School',
                'address' => '2 College Road, Bengaluru, Karnataka',
                'gstin' => '29ABCDE1234F1Z3',
            ],
            'invoiceNumber' => 'NISS/26-27/001',
            'invoiceDate' => '2026-12-10',
            'supplierStateCode' => 27,
            'placeOfSupplyStateCode' => 29,
            'reverseCharge' => false,
            'items' => [
                ['description' => 'Item', 'hsn' => '1001', 'quantity' => 1, 'gstRate' => 18],
            ],
        ];
    }

    public function testCompleteInvoice(): void
    {
        $result = Rule46Checklist::check($this->completeInvoice());

        $this->assertTrue($result['complete']);
        $this->assertSame([], $result['missing']);
    }

    public function testMissingSupplierGstin(): void
    {
        $invoice = $this->completeInvoice();
        unset($invoice['supplier']['gstin']);

        $result = Rule46Checklist::check($invoice);

        $this->assertFalse($result['complete']);
        $this->assertContains('Supplier GSTIN', $result['missing']);
    }

    public function testInvalidSupplierGstinIsFlagged(): void
    {
        $invoice = $this->completeInvoice();
        $invoice['supplier']['gstin'] = '27ABCDE1234F1Z6';

        $result = Rule46Checklist::check($invoice);

        $this->assertFalse($result['complete']);
        $this->assertContains('Supplier GSTIN is invalid', $result['missing']);
    }

    public function testMissingSupplierNameAndAddress(): void
    {
        $invoice = $this->completeInvoice();
        unset($invoice['supplier']['name'], $invoice['supplier']['address']);

        $result = Rule46Checklist::check($invoice);

        $this->assertContains('Supplier name', $result['missing']);
        $this->assertContains('Supplier address', $result['missing']);
    }

    public function testMissingInvoiceNumberAndDate(): void
    {
        $invoice = $this->completeInvoice();
        unset($invoice['invoiceNumber'], $invoice['invoiceDate']);

        $result = Rule46Checklist::check($invoice);

        $this->assertContains('Invoice number', $result['missing']);
        $this->assertContains('Invoice date', $result['missing']);
    }

    public function testUnregisteredRecipientWithStateIsComplete(): void
    {
        $invoice = $this->completeInvoice();
        unset($invoice['recipient']['gstin']);
        $invoice['recipient']['state'] = 'Karnataka';

        $result = Rule46Checklist::check($invoice);

        $this->assertTrue($result['complete']);
    }

    public function testRecipientWithNeitherGstinNorStateIsMissing(): void
    {
        $invoice = $this->completeInvoice();
        unset($invoice['recipient']['gstin']);

        $result = Rule46Checklist::check($invoice);

        $this->assertFalse($result['complete']);
        $this->assertContains('Recipient GSTIN or state', $result['missing']);
    }

    public function testMissingPlaceOfSupplyAndReverseCharge(): void
    {
        $invoice = $this->completeInvoice();
        unset($invoice['placeOfSupplyStateCode'], $invoice['reverseCharge']);

        $result = Rule46Checklist::check($invoice);

        $this->assertContains('Place of supply', $result['missing']);
        $this->assertContains('Reverse charge flag', $result['missing']);
    }

    public function testEmptyItems(): void
    {
        $invoice = $this->completeInvoice();
        $invoice['items'] = [];

        $result = Rule46Checklist::check($invoice);

        $this->assertFalse($result['complete']);
        $this->assertContains('At least one line item', $result['missing']);
        $this->assertContains('HSN or SAC code', $result['missing']);
    }

    public function testLineMissingHsnAndDescription(): void
    {
        $invoice = $this->completeInvoice();
        $invoice['items'] = [['quantity' => 1, 'gstRate' => 18]];

        $result = Rule46Checklist::check($invoice);

        $this->assertContains('Line 1: description of goods or services', $result['missing']);
        $this->assertContains('Line 1: HSN or SAC code', $result['missing']);
    }
}
