<?php

declare(strict_types=1);

// Run after installing dependencies:
//     composer install
//     php examples/basic-usage.php

require __DIR__ . '/../vendor/autoload.php';

use NoorInfotech\GstInvoice\GstInvoice;
use NoorInfotech\GstInvoice\GstinValidator;
use NoorInfotech\GstInvoice\Rule46Checklist;

// All business names and GSTINs in this example are fictional.
// The GSTINs were generated with the checksum algorithm for testing.

// --- Example 1: intra-state, Maharashtra (27) -> Maharashtra (27), 18% ---
$intraState = GstInvoice::calculate([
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

echo "Intra-state (Maharashtra -> Maharashtra, 18%):\n";
echo json_encode($intraState, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

// --- Example 2: inter-state, Maharashtra (27) -> Karnataka (29), 18% ---
$interState = GstInvoice::calculate([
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
            'gstRate' => 18,
        ],
    ],
]);

echo "Inter-state (Maharashtra -> Karnataka, 18%):\n";
echo json_encode($interState, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

// --- GSTIN validation and the Rule 46 checklist ---
echo 'Supplier GSTIN valid: ' . (GstinValidator::isValid('27ABCDE1234F1Z5') ? 'yes' : 'no') . "\n";

$checklist = Rule46Checklist::check([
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
    'invoiceNumber' => 'NISS/26-27/002',
    'invoiceDate' => '2026-12-10',
    'supplierStateCode' => 27,
    'placeOfSupplyStateCode' => 29,
    'reverseCharge' => false,
    'items' => [
        ['description' => 'School ERP Software Licence', 'hsn' => '9983', 'quantity' => 1, 'gstRate' => 18],
    ],
]);

echo 'Rule 46 checklist complete: ' . ($checklist['complete'] ? 'yes' : 'no') . "\n";
