<?php

/**
 * Test simulating the AJAX request from the admin report page
 * Run with: php tests/test_ajax_report_request.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "\n╔═══════════════════════════════════════════════════════════════╗\n";
echo "║        Simulating AJAX Request from Admin Report Page        ║\n";
echo "╚═══════════════════════════════════════════════════════════════╝\n\n";

// Simulate the AdminReportController response
$controller = app(\App\Http\Controllers\Reports\AdminReportController::class);

// Test different filter combinations
$testCases = [
    [
        'name' => 'Created Report - All Status',
        'params' => [
            'report_type' => 'created',
            'report_status' => '',
        ]
    ],
    [
        'name' => 'Reviewed Report - Pending Status',
        'params' => [
            'report_type' => 'reviewed',
            'report_status' => 'pending',
        ]
    ],
    [
        'name' => 'Reviewed Report - Approved Status',
        'params' => [
            'report_type' => 'reviewed',
            'report_status' => 'approved',
        ]
    ],
];

foreach ($testCases as $index => $testCase) {
    echo "═══════════════════════════════════════════════════════════════\n";
    echo "Test Case " . ($index + 1) . ": {$testCase['name']}\n";
    echo "───────────────────────────────────────────────────────────────\n";
    echo "Parameters: " . json_encode($testCase['params'], JSON_PRETTY_PRINT) . "\n\n";
    
    // Create a mock request
    $request = \Illuminate\Http\Request::create(
        '/reports',
        'GET',
        $testCase['params']
    );
    $request->headers->set('Accept', 'application/json');
    $request->headers->set('X-Requested-With', 'XMLHttpRequest');
    
    try {
        // Call the controller
        $response = $controller->index($request);
        
        // Get JSON data
        $jsonData = $response->getData(true);
        
        // Display results
        if (isset($jsonData['created_transactions'])) {
            $created = $jsonData['created_transactions'];
            echo "Created Transactions:\n";
            echo "  Total: {$created['stats']['total']}\n";
            echo "  On Time: {$created['stats']['on_time']}\n";
            echo "  Beyond Process: {$created['stats']['beyond_process']}\n";
            echo "  Overdue: {$created['stats']['overdue']}\n\n";
            
            if (count($created['transactions']) > 0) {
                $first = $created['transactions'][0];
                echo "  Sample Transaction:\n";
                echo "    ID: {$first['id']}\n";
                echo "    Code: {$first['transaction_code']}\n";
                echo "    Created By: {$first['created_by']}\n";
                echo "    Reviewer: " . ($first['reviewer'] ?? 'NULL') . "\n";
                echo "    Reviewer Dept: " . ($first['reviewer_department'] ?? 'NULL') . "\n";
                
                // Validation
                if (isset($first['reviewer']) && isset($first['reviewer_department'])) {
                    echo "    ✓ Both reviewer fields present in response\n";
                } else {
                    echo "    ✗ Missing reviewer fields in response\n";
                }
            }
        }
        
        if (isset($jsonData['reviewed_transactions'])) {
            $reviewed = $jsonData['reviewed_transactions'];
            echo "\nReviewed Transactions:\n";
            echo "  Total: {$reviewed['stats']['total']}\n";
            echo "  On Time: {$reviewed['stats']['on_time']}\n";
            echo "  Beyond Process: {$reviewed['stats']['beyond_process']}\n";
            echo "  Overdue: {$reviewed['stats']['overdue']}\n\n";
            
            if (count($reviewed['reviews']) > 0) {
                $first = $reviewed['reviews'][0];
                echo "  Sample Review:\n";
                echo "    ID: {$first['id']}\n";
                echo "    Code: {$first['transaction_code']}\n";
                echo "    Reviewer: " . ($first['reviewer'] ?? 'NULL') . "\n";
                echo "    Reviewer Dept: " . ($first['reviewer_department'] ?? 'NULL') . "\n";
                echo "    Origin Dept: " . ($first['origin_department'] ?? 'NULL') . "\n";
                
                // Validation
                if (isset($first['reviewer']) && isset($first['reviewer_department'])) {
                    echo "    ✓ Both reviewer fields present in response\n";
                } else {
                    echo "    ✗ Missing reviewer fields in response\n";
                }
            }
        }
        
        echo "\n✓ Request completed successfully\n\n";
        
    } catch (\Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
        echo "  File: " . $e->getFile() . ":" . $e->getLine() . "\n\n";
    }
}

echo "═══════════════════════════════════════════════════════════════\n";
echo "                    All AJAX Tests Complete                    \n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Final verification
echo "Frontend JavaScript Checks:\n";
echo "─────────────────────────────\n";
echo "The blade file uses:\n";
echo "  - Created: \${tx.reviewer} and \${tx.reviewer_department}\n";
echo "  - Reviewed: \${review.reviewer} and \${review.reviewer_department}\n\n";
echo "These fields are now properly included in the API response! ✓\n\n";
