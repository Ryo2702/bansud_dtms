<?php

/**
 * Test Return to Originator Resubmission Fix
 * 
 * This test verifies that when a transaction is returned to originator (not previous step),
 * and the creator resubmits it, the transaction should go back to Step 1, not to the
 * department that returned it.
 * 
 * Scenario:
 * 1. Transaction starts at Step 1 (HRMO) - approved
 * 2. Transaction moves to Step 2 (Mayor)
 * 3. Mayor returns to ORIGINATOR (not previous step)
 * 4. Creator resubmits
 * 5. Transaction should go back to Step 1 (HRMO), NOT to Mayor
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;

echo "==================================================\n";
echo " RETURN TO ORIGINATOR RESUBMISSION TEST\n";
echo "==================================================\n\n";

$transactionCode = 'DTN-20260211-0003-5CD5';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction not found\n";
    exit(1);
}

echo "Transaction: {$transaction->transaction_code}\n";
echo "Current State: {$transaction->current_state}\n";
echo "Current Step: {$transaction->current_workflow_step}\n";
echo "Current Department: {$transaction->department->name}\n\n";

// Get workflow steps
$steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
echo "WORKFLOW STEPS:\n";
foreach ($steps as $index => $step) {
    echo "  Step " . ($index + 1) . ": {$step['department_name']} (ID: {$step['department_id']})\n";
}
echo "\n";

// Analyze reviewers
$reviewers = $transaction->reviewers()->orderBy('id')->get();
echo "REVIEWER HISTORY:\n";
echo "-------------------\n";

$lastReturnedReviewer = null;
foreach ($reviewers as $reviewer) {
    echo "\nReviewer #{$reviewer->id}:\n";
    echo "  Department: {$reviewer->department->name} (ID: {$reviewer->department_id})\n";
    echo "  Iteration: {$reviewer->iteration_number}\n";
    echo "  Status: {$reviewer->status}\n";
    
    if ($reviewer->status === 're_submit') {
        $lastReturnedReviewer = $reviewer;
        echo "  ⚠️  RETURNED WITH TYPE: " . ($reviewer->return_type ?? 'null') . "\n";
        
        if ($reviewer->return_type === 'return_to_originator') {
            echo "  📌 This was a RETURN TO ORIGINATOR\n";
        } elseif ($reviewer->return_type === 'return_to_previous') {
            echo "  📌 This was a RETURN TO PREVIOUS STEP\n";
        }
    }
}

echo "\n==================================================\n";
echo "ANALYSIS:\n";
echo "==================================================\n\n";

if (!$lastReturnedReviewer) {
    echo "✅ No returned reviewers found. Transaction flow is normal.\n";
    exit(0);
}

echo "Last Returned Reviewer:\n";
echo "  Department: {$lastReturnedReviewer->department->name}\n";
echo "  Return Type: " . ($lastReturnedReviewer->return_type ?? 'null') . "\n\n";

// Find the resubmission reviewer (iteration > last returned)
$resubmissionReviewer = $reviewers->where('iteration_number', '>', $lastReturnedReviewer->iteration_number)->first();

if (!$resubmissionReviewer) {
    echo "ℹ️  No resubmission has occurred yet.\n";
    echo "\nEXPECTED BEHAVIOR AFTER RESUBMISSION:\n";
    
    if ($lastReturnedReviewer->return_type === 'return_to_originator') {
        echo "  → Should go to Step 1: {$steps[0]['department_name']}\n";
    } else {
        echo "  → Should go back to: {$lastReturnedReviewer->department->name}\n";
    }
    exit(0);
}

echo "Resubmission Reviewer:\n";
echo "  Department: {$resubmissionReviewer->department->name} (ID: {$resubmissionReviewer->department_id})\n";
echo "  Iteration: {$resubmissionReviewer->iteration_number}\n\n";

// Verify correct routing
$expectedDeptId = null;
$expectedDeptName = '';

if ($lastReturnedReviewer->return_type === 'return_to_originator') {
    // Should go to Step 1
    $expectedDeptId = $steps[0]['department_id'];
    $expectedDeptName = $steps[0]['department_name'];
} else {
    // Should go back to the department that returned it
    $expectedDeptId = $lastReturnedReviewer->department_id;
    $expectedDeptName = $lastReturnedReviewer->department->name;
}

echo "VERIFICATION:\n";
echo "-------------------\n";
echo "Return Type: " . ($lastReturnedReviewer->return_type ?? 'null') . "\n";
echo "Expected Target: {$expectedDeptName} (ID: {$expectedDeptId})\n";
echo "Actual Target: {$resubmissionReviewer->department->name} (ID: {$resubmissionReviewer->department_id})\n\n";

if ($resubmissionReviewer->department_id == $expectedDeptId) {
    echo "✅ PASS: Transaction was routed correctly!\n";
    echo "   The resubmission went to the correct department.\n\n";
    exit(0);
} else {
    echo "❌ FAIL: Transaction was routed incorrectly!\n";
    echo "   Expected: {$expectedDeptName} (ID: {$expectedDeptId})\n";
    echo "   Got: {$resubmissionReviewer->department->name} (ID: {$resubmissionReviewer->department_id})\n\n";
    
    echo "FIX APPLIED:\n";
    echo "-------------\n";
    echo "The creatorResubmit method in TransactionStatusController has been updated to:\n";
    echo "1. Check the return_type of the last returned reviewer\n";
    echo "2. If return_to_originator → route to Step 1\n";
    echo "3. If return_to_previous → route to the returning department\n\n";
    
    echo "To apply the fix to this transaction, you need to:\n";
    echo "1. Delete the incorrect resubmission reviewer (ID: {$resubmissionReviewer->id})\n";
    echo "2. Have the creator resubmit the transaction again\n";
    echo "3. The transaction will then be routed correctly\n\n";
    
    exit(1);
}
