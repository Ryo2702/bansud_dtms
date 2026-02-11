<?php

/**
 * Test Grace Period on Resubmission Flow
 * 
 * This script tests that grace periods are properly set when:
 * 1. A transaction is returned to creator
 * 2. Creator resubmits the transaction
 * 3. The resubmitted reviewer should have grace period set
 * 
 * Transaction: DTN-20260211-0003-5CD5 (Resubmission #2)
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Services\GracePeriodService;

echo "==================================================\n";
echo " GRACE PERIOD RESUBMISSION TEST\n";
echo "==================================================\n\n";

// Test with the transaction mentioned by the user
$transactionCode = 'DTN-20260211-0003-5CD5';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ FAIL: Transaction {$transactionCode} not found\n";
    exit(1);
}

echo "Transaction: {$transaction->transaction_code}\n";
echo "Status: {$transaction->transaction_status}\n";
echo "Current Step: {$transaction->current_workflow_step}\n\n";

echo "REVIEWERS ANALYSIS:\n";
echo "-------------------\n";

$reviewers = $transaction->reviewers()->orderBy('id')->get();
$passCount = 0;
$failCount = 0;

foreach ($reviewers as $reviewer) {
    echo "\nReviewer #{$reviewer->id}:\n";
    echo "  Department: {$reviewer->department->name}\n";
    echo "  Iteration: {$reviewer->iteration_number}\n";
    echo "  Status: {$reviewer->status} / {$reviewer->received_status}\n";
    
    // Check grace period fields
    $hasForwardedAt = !is_null($reviewer->forwarded_at);
    $hasGracePeriodMinutes = !is_null($reviewer->grace_period_minutes);
    $hasGracePeriodEndsAt = !is_null($reviewer->grace_period_ends_at);
    
    echo "  Forwarded At: " . ($reviewer->forwarded_at ? $reviewer->forwarded_at->format('Y-m-d H:i:s') : '❌ NULL') . "\n";
    echo "  Grace Period Minutes: " . ($reviewer->grace_period_minutes ?? '❌ NULL') . "\n";
    echo "  Grace Period Ends At: " . ($reviewer->grace_period_ends_at ? $reviewer->grace_period_ends_at->format('Y-m-d H:i:s') : '❌ NULL') . "\n";
    
    // For resubmissions (iteration > 1), grace period MUST be set
    if ($reviewer->iteration_number > 1) {
        echo "\n  🔍 RESUBMISSION CHECK (Iteration #{$reviewer->iteration_number}):\n";
        
        $allFieldsSet = $hasForwardedAt && $hasGracePeriodMinutes && $hasGracePeriodEndsAt;
        
        if ($allFieldsSet) {
            echo "  ✅ PASS: Grace period is properly set for resubmission\n";
            $passCount++;
            
            // Additional validation
            if ($reviewer->grace_period_minutes > 0) {
                echo "  ✅ Grace period duration is valid: {$reviewer->grace_period_minutes} minutes\n";
            }
            
            // Check if grace period calculation is correct
            if ($reviewer->forwarded_at && $reviewer->grace_period_ends_at) {
                $expectedEnd = $reviewer->forwarded_at->copy()->addMinutes($reviewer->grace_period_minutes);
                $actualEnd = $reviewer->grace_period_ends_at;
                
                if ($expectedEnd->equalTo($actualEnd)) {
                    echo "  ✅ Grace period calculation is accurate\n";
                } else {
                    echo "  ⚠️  WARNING: Grace period calculation mismatch\n";
                    echo "      Expected: {$expectedEnd->format('Y-m-d H:i:s')}\n";
                    echo "      Actual: {$actualEnd->format('Y-m-d H:i:s')}\n";
                }
            }
        } else {
            echo "  ❌ FAIL: Grace period is MISSING for resubmission\n";
            $failCount++;
            
            if (!$hasForwardedAt) echo "      - Missing: forwarded_at\n";
            if (!$hasGracePeriodMinutes) echo "      - Missing: grace_period_minutes\n";
            if (!$hasGracePeriodEndsAt) echo "      - Missing: grace_period_ends_at\n";
        }
    }
}

echo "\n==================================================\n";
echo "TEST SUMMARY:\n";
echo "==================================================\n";
echo "Total Reviewers: " . $reviewers->count() . "\n";
echo "Resubmissions Found: " . $reviewers->where('iteration_number', '>', 1)->count() . "\n";
echo "✅ Passed: {$passCount}\n";
echo "❌ Failed: {$failCount}\n\n";

if ($failCount === 0) {
    echo "🎉 ALL TESTS PASSED!\n";
    echo "Grace periods are properly set for all resubmissions.\n\n";
    exit(0);
} else {
    echo "⚠️  SOME TESTS FAILED\n";
    echo "Please review the failures above and fix the grace period setup.\n\n";
    
    // Provide fix instructions
    echo "FIX INSTRUCTIONS:\n";
    echo "-----------------\n";
    echo "If grace periods are missing for resubmissions, ensure that:\n\n";
    echo "1. In TransactionStatusController::creatorResubmit():\n";
    echo "   - After creating the reviewer, call:\n";
    echo "     \\App\\Services\\GracePeriodService::setGracePeriodForReviewer(\$reviewer);\n\n";
    echo "2. In ResubmitTransactionAction::execute():\n";
    echo "   - Call setGracePeriodForReviewer() for both office_days and regular workflows\n\n";
    echo "3. Run this test again to verify the fix\n\n";
    exit(1);
}
