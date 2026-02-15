<?php

/**
 * Test script to verify reviewer and reviewer_department data in reports
 * Run with: php artisan tinker < tests/test_report_reviewer_data.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n=== Testing Report Reviewer Data ===\n\n";

// Get services
$filterService = app(\App\Services\Reports\ReportFilterService::class);
$reportQuery = app(\App\Services\Reports\TransactionReportQuery::class);

// Test filters
$filters = [
    'report_type' => 'created',
    'report_status' => '',
    'time_method' => 'office_days'
];

echo "1. Testing Created Transactions Report:\n";
echo "   Filter: " . json_encode($filters, JSON_PRETTY_PRINT) . "\n\n";

try {
    $createdData = $reportQuery->getCreatedTransactions($filters);
    
    echo "   Total Transactions: " . $createdData['stats']['total'] . "\n";
    
    if (count($createdData['transactions']) > 0) {
        $firstTransaction = $createdData['transactions'][0];
        echo "\n   First Transaction Data:\n";
        echo "   - ID: " . ($firstTransaction['id'] ?? 'N/A') . "\n";
        echo "   - Transaction Code: " . ($firstTransaction['transaction_code'] ?? 'N/A') . "\n";
        echo "   - Created By: " . ($firstTransaction['created_by'] ?? 'N/A') . "\n";
        echo "   - Reviewer: " . ($firstTransaction['reviewer'] ?? 'N/A') . "\n";
        echo "   - Reviewer Department: " . ($firstTransaction['reviewer_department'] ?? 'N/A') . "\n";
        echo "   - Status: " . ($firstTransaction['status'] ?? 'N/A') . "\n";
        
        if (isset($firstTransaction['reviewer']) && $firstTransaction['reviewer']) {
            echo "\n   ✓ Reviewer field is populated!\n";
        } else {
            echo "\n   ✗ Reviewer field is NULL or empty\n";
        }
        
        if (isset($firstTransaction['reviewer_department']) && $firstTransaction['reviewer_department']) {
            echo "   ✓ Reviewer Department field is populated!\n";
        } else {
            echo "   ✗ Reviewer Department field is NULL or empty\n";
        }
    } else {
        echo "\n   No transactions found for testing.\n";
    }
} catch (\Exception $e) {
    echo "\n   Error: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

echo "\n\n2. Testing Reviewed Transactions Report:\n";

$reviewFilters = [
    'report_type' => 'reviewed',
    'report_status' => '',
    'time_method' => 'office_days'
];

echo "   Filter: " . json_encode($reviewFilters, JSON_PRETTY_PRINT) . "\n\n";

try {
    $reviewedData = $reportQuery->getReviewedTransactions($reviewFilters);
    
    echo "   Total Reviews: " . $reviewedData['stats']['total'] . "\n";
    
    if (count($reviewedData['reviews']) > 0) {
        $firstReview = $reviewedData['reviews'][0];
        echo "\n   First Review Data:\n";
        echo "   - ID: " . ($firstReview['id'] ?? 'N/A') . "\n";
        echo "   - Transaction Code: " . ($firstReview['transaction_code'] ?? 'N/A') . "\n";
        echo "   - Reviewer: " . ($firstReview['reviewer'] ?? 'N/A') . "\n";
        echo "   - Reviewer Department: " . ($firstReview['reviewer_department'] ?? 'N/A') . "\n";
        echo "   - Status: " . ($firstReview['status'] ?? 'N/A') . "\n";
        
        if (isset($firstReview['reviewer']) && $firstReview['reviewer']) {
            echo "\n   ✓ Reviewer field is populated!\n";
        } else {
            echo "\n   ✗ Reviewer field is NULL or empty\n";
        }
        
        if (isset($firstReview['reviewer_department']) && $firstReview['reviewer_department']) {
            echo "   ✓ Reviewer Department field is populated!\n";
        } else {
            echo "   ✗ Reviewer Department field is NULL or empty\n";
        }
    } else {
        echo "\n   No reviews found for testing.\n";
    }
} catch (\Exception $e) {
    echo "\n   Error: " . $e->getMessage() . "\n";
    echo "   File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

echo "\n=== Test Complete ===\n\n";
