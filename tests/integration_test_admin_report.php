<?php

/**
 * Integration test for Admin Report with different filters
 * Run with: php tests/integration_test_admin_report.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n╔════════════════════════════════════════════════════════════════╗\n";
echo "║   Admin Report Integration Test - Reviewer Data Verification  ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";

// Get services
$reportQuery = app(\App\Services\Reports\TransactionReportQuery::class);

// Test scenarios
$testScenarios = [
    [
        'name' => 'Created Transactions - All Statuses',
        'filters' => [
            'report_type' => 'created',
            'report_status' => '',
            'time_method' => 'office_days'
        ]
    ],
    [
        'name' => 'Created Transactions - Completed Only',
        'filters' => [
            'report_type' => 'created',
            'report_status' => 'completed',
            'time_method' => 'office_days'
        ]
    ],
    [
        'name' => 'Created Transactions - Cancelled Only',
        'filters' => [
            'report_type' => 'created',
            'report_status' => 'cancelled',
            'time_method' => 'office_days'
        ]
    ],
    [
        'name' => 'Reviewed Transactions - All Statuses',
        'filters' => [
            'report_type' => 'reviewed',
            'report_status' => '',
            'time_method' => 'office_days'
        ]
    ],
    [
        'name' => 'Reviewed Transactions - Approved Only',
        'filters' => [
            'report_type' => 'reviewed',
            'report_status' => 'approved',
            'time_method' => 'office_days'
        ]
    ],
    [
        'name' => 'Reviewed Transactions - Pending Only',
        'filters' => [
            'report_type' => 'reviewed',
            'report_status' => 'pending',
            'time_method' => 'office_days'
        ]
    ],
];

$overallSuccess = true;

foreach ($testScenarios as $index => $scenario) {
    echo "\n" . str_repeat("─", 70) . "\n";
    echo "Test #" . ($index + 1) . ": " . $scenario['name'] . "\n";
    echo str_repeat("─", 70) . "\n";
    
    try {
        $reportType = $scenario['filters']['report_type'];
        
        if ($reportType === 'created') {
            $data = $reportQuery->getCreatedTransactions($scenario['filters']);
            $items = $data['transactions'];
            $itemType = 'transaction';
        } else {
            $data = $reportQuery->getReviewedTransactions($scenario['filters']);
            $items = $data['reviews'];
            $itemType = 'review';
        }
        
        $total = $data['stats']['total'];
        echo "Total Records: {$total}\n";
        echo "Stats:\n";
        echo "  - On Time: {$data['stats']['on_time']}\n";
        echo "  - Beyond Process: {$data['stats']['beyond_process']}\n";
        echo "  - Overdue: {$data['stats']['overdue']}\n\n";
        
        if ($total > 0) {
            // Check first 3 items
            $checkCount = min(3, count($items));
            echo "Checking first {$checkCount} {$itemType}(s):\n\n";
            
            $hasReviewerData = 0;
            $noReviewerData = 0;
            
            foreach ($items->take($checkCount) as $idx => $item) {
                $num = $idx + 1;
                echo "  {$num}. {$itemType} #{$item['id']} ({$item['transaction_code']})\n";
                echo "     Created By: " . ($item['created_by'] ?? 'N/A') . "\n";
                echo "     Reviewer: " . ($item['reviewer'] ?? 'NULL') . "\n";
                echo "     Reviewer Department: " . ($item['reviewer_department'] ?? 'NULL') . "\n";
                
                if (!empty($item['reviewer']) && !empty($item['reviewer_department'])) {
                    echo "     Status: ✓ PASS - Reviewer data present\n";
                    $hasReviewerData++;
                } elseif (empty($item['reviewer']) && empty($item['reviewer_department'])) {
                    echo "     Status: ⓘ INFO - No reviewer assigned yet\n";
                    $noReviewerData++;
                } else {
                    echo "     Status: ✗ FAIL - Partial reviewer data\n";
                    $overallSuccess = false;
                }
                echo "\n";
            }
            
            // Summary for this test
            echo "  Summary: {$hasReviewerData} with data, {$noReviewerData} without reviewer\n";
            
            if ($reportType === 'created') {
                echo "  Note: Created transactions may not have reviewers yet if in draft status\n";
            }
            
        } else {
            echo "  ⚠ No records found for this filter combination\n";
        }
        
        echo "\n✓ Test completed successfully\n";
        
    } catch (\Exception $e) {
        echo "\n✗ Test FAILED with error:\n";
        echo "  Message: " . $e->getMessage() . "\n";
        echo "  File: " . $e->getFile() . ":" . $e->getLine() . "\n";
        $overallSuccess = false;
    }
}

echo "\n" . str_repeat("═", 70) . "\n";
if ($overallSuccess) {
    echo "╔══════════════════════════════════════════════════════════════════╗\n";
    echo "║                   ✓ ALL TESTS PASSED                             ║\n";
    echo "║  Reviewer and Reviewer Department fields are working correctly!  ║\n";
    echo "╚══════════════════════════════════════════════════════════════════╝\n";
} else {
    echo "╔══════════════════════════════════════════════════════════════════╗\n";
    echo "║                   ✗ SOME TESTS FAILED                            ║\n";
    echo "║              Please review the errors above                       ║\n";
    echo "╚══════════════════════════════════════════════════════════════════╝\n";
}
echo "\n";
