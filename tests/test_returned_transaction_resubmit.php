<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Returned Transaction Resubmit - Approve/Return Actions\n";
echo "==============================================================\n\n";

// Find the transaction
$transactionCode = 'DTN-20260217-00002';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction {$transactionCode} not found.\n";
    echo "Available transactions:\n";
    $recentTransactions = Transaction::latest()->take(5)->get(['transaction_code', 'transaction_status', 'current_state']);
    foreach ($recentTransactions as $t) {
        echo "  - {$t->transaction_code}: {$t->transaction_status} ({$t->current_state})\n";
    }
    exit(1);
}

echo "✅ Found Transaction: {$transaction->transaction_code}\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "TRANSACTION DETAILS:\n";
echo "  Status: {$transaction->transaction_status}\n";
echo "  Current State: {$transaction->current_state}\n";
echo "  Current Step: {$transaction->current_workflow_step} / {$transaction->total_workflow_steps}\n";
echo "  Department ID: {$transaction->department_id}\n";
echo "  Origin Department ID: {$transaction->origin_department_id}\n";
echo "  Revision Number: {$transaction->revision_number}\n\n";

// Get current reviewer
$currentReviewer = $transaction->currentReviewer;

if (!$currentReviewer) {
    echo "❌ No current reviewer found\n";
    echo "\nAll reviewers for this transaction:\n";
    $allReviewers = $transaction->reviewers()->with(['reviewer', 'department'])->orderBy('created_at', 'desc')->get();
    foreach ($allReviewers as $rev) {
        echo "  - {$rev->reviewer->name} ({$rev->department->name}): {$rev->status} | Received: {$rev->received_status} | Revision: {$rev->revision_number}\n";
    }
    exit(1);
}

echo "CURRENT REVIEWER:\n";
echo "  Name: {$currentReviewer->reviewer->name}\n";
echo "  Email: {$currentReviewer->reviewer->email}\n";
echo "  Department: {$currentReviewer->department->name}\n";
echo "  Department ID: {$currentReviewer->department_id}\n";
echo "  Status: {$currentReviewer->status}\n";
echo "  Received Status: {$currentReviewer->received_status}\n";
echo "  Iteration Number: {$currentReviewer->iteration_number}\n";
echo "  Revision Number: {$currentReviewer->revision_number}\n";
echo "  Selection Type: " . ($currentReviewer->selection_type ?? 'N/A') . "\n";
echo "  Has Been Returned: " . ($currentReviewer->has_been_returned ? 'Yes' : 'No') . "\n\n";

// Check if this is a resubmission
$isResubmission = $currentReviewer->iteration_number > 1 || $currentReviewer->has_been_returned;

if ($isResubmission) {
    echo "📋 This is a RESUBMISSION (Iteration #{$currentReviewer->iteration_number})\n\n";
    
    // Find the previous reviewer who returned it
    $previousReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
        ->where('status', 'returned')
        ->where('created_at', '<', $currentReviewer->created_at)
        ->latest('reviewed_at')
        ->first();
    
    if ($previousReviewer) {
        echo "PREVIOUS RETURN DETAILS:\n";
        echo "  Returned By: {$previousReviewer->reviewer->name} ({$previousReviewer->department->name})\n";
        echo "  Return Type: " . ($previousReviewer->return_type ?? 'N/A') . "\n";
        echo "  Return Reason Category: " . ($previousReviewer->return_reason_category ?? 'N/A') . "\n";
        echo "  Return Reason: " . ($previousReviewer->return_reason ?? 'N/A') . "\n";
        echo "  Returned At: " . ($previousReviewer->reviewed_at ? $previousReviewer->reviewed_at->format('M d, Y h:i A') : 'N/A') . "\n\n";
    }
} else {
    echo "📋 This is a FIRST SUBMISSION\n\n";
}

// Test: Check if transaction can be received
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 1: Receive Transaction\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

if ($currentReviewer->received_status === 'pending') {
    echo "⚠️  Transaction not yet received by current reviewer\n";
    echo "Action: Marking as received...\n\n";
    
    $currentReviewer->update([
        'received_status' => 'received',
        'received_by' => $currentReviewer->reviewer_id,
        'received_at' => now(),
        'started_processing_at' => now(),
    ]);
    
    $currentReviewer->refresh();
    echo "✅ Transaction marked as received\n\n";
} elseif ($currentReviewer->received_status === 'received') {
    echo "✅ Transaction already received\n";
    echo "  Received At: " . ($currentReviewer->received_at ? $currentReviewer->received_at->format('M d, Y h:i A') : 'N/A') . "\n";
    echo "  Started Processing At: " . ($currentReviewer->started_processing_at ? $currentReviewer->started_processing_at->format('M d, Y h:i A') : 'N/A') . "\n\n";
}

// Test: Check available return options
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 2: Available Return Options\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Check if at origin
$isAtOrigin = $currentReviewer->department_id === $transaction->origin_department_id;
echo "Is at Origin Department: " . ($isAtOrigin ? 'YES' : 'NO') . "\n\n";

if (!$isAtOrigin) {
    echo "1️⃣  Return to Origin Available: YES\n";
    echo "    Target: {$transaction->originDepartment->name}\n";
    echo "    Department ID: {$transaction->origin_department_id}\n\n";
} else {
    echo "1️⃣  Return to Origin Available: NO (Already at origin)\n\n";
}

// Check previous reviewers
$availableReviewers = $transaction->reviewers()
    ->where('status', 'approved')
    ->where(function($query) use ($currentReviewer) {
        $query->where('revision_number', '<', $currentReviewer->revision_number)
              ->orWhere(function($q) use ($currentReviewer) {
                  $q->where('revision_number', '=', $currentReviewer->revision_number)
                    ->where('created_at', '<', $currentReviewer->created_at);
              });
    })
    ->where('id', '!=', $currentReviewer->id)
    ->with(['reviewer', 'department'])
    ->orderBy('created_at', 'desc')
    ->get();

if ($availableReviewers->isNotEmpty()) {
    echo "2️⃣  Return to Previous Reviewers Available: YES\n";
    foreach ($availableReviewers as $idx => $targetReviewer) {
        echo "    Option " . ($idx + 1) . ": {$targetReviewer->reviewer->name} - {$targetReviewer->department->name} (Rev. #{$targetReviewer->revision_number})\n";
    }
    echo "\n";
} else {
    echo "2️⃣  Return to Previous Reviewers Available: NO (No approved reviewers found)\n\n";
}

// Test: Check if last step
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 3: Check if Last Step\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$isLastStep = $transaction->current_workflow_step >= $transaction->total_workflow_steps;
echo "Is Last Step: " . ($isLastStep ? 'YES' : 'NO') . "\n";
echo "Current Step: {$transaction->current_workflow_step}\n";
echo "Total Steps: {$transaction->total_workflow_steps}\n";
echo "Approve Button Text: " . ($isLastStep ? 'Forward Submit' : 'Submit Approve') . "\n\n";

// Test: Workflow steps
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 4: Workflow Steps\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$steps = $transaction->workflow_snapshot['steps'] ?? ($transaction->workflow ? $transaction->workflow->getWorkflowSteps() : []);
foreach ($steps as $index => $step) {
    $stepNum = $index + 1;
    $deptName = \App\Models\Department::find($step['department_id'])->name ?? 'Unknown';
    $isCurrent = $stepNum === $transaction->current_workflow_step;
    $marker = $isCurrent ? '👉 ' : '   ';
    echo "{$marker}Step {$stepNum}: {$deptName} (Dept ID: {$step['department_id']})\n";
}
echo "\n";

// Test: Check form validation requirements
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "TEST 5: Form Validation Check\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "APPROVE FORM REQUIREMENTS:\n";
echo "  ✓ approve_type (required): Must select action type\n";
echo "  ✓ remarks (optional): Comments or notes\n\n";

echo "RETURN FORM REQUIREMENTS:\n";
echo "  ✓ return_target_reviewer_id (required): Must select where to return\n";
echo "  ✓ return_reason_category (required): Must select category\n";
echo "  ✓ return_reason (optional): Detailed explanation\n\n";

// Summary
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "SUMMARY\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$canApprove = $currentReviewer->received_status === 'received' && $currentReviewer->status === 'pending';
$canReturn = $currentReviewer->received_status === 'received' && $currentReviewer->status === 'pending';
$hasReturnOptions = !$isAtOrigin || $availableReviewers->isNotEmpty();

echo "Transaction: {$transaction->transaction_code}\n";
echo "Current Reviewer: {$currentReviewer->reviewer->name} ({$currentReviewer->department->name})\n";
echo "Is Resubmission: " . ($isResubmission ? 'YES' : 'NO') . "\n";
echo "Received Status: {$currentReviewer->received_status}\n";
echo "Reviewer Status: {$currentReviewer->status}\n\n";

echo "ACTION CAPABILITIES:\n";
echo "  Can Approve: " . ($canApprove ? '✅ YES' : '❌ NO') . "\n";
echo "  Can Return: " . ($canReturn && $hasReturnOptions ? '✅ YES' : '❌ NO') . "\n";
if (!$hasReturnOptions && $canReturn) {
    echo "    ⚠️  No return options available (at origin with no previous reviewers)\n";
}
echo "\n";

if ($canApprove) {
    echo "✅ Ready for Approve/Return actions\n";
    echo "   User can now approve or return this transaction via the web interface\n\n";
} else {
    echo "⚠️  Not ready for actions:\n";
    if ($currentReviewer->received_status !== 'received') {
        echo "   - Transaction must be marked as received first\n";
    }
    if ($currentReviewer->status !== 'pending') {
        echo "   - Reviewer status must be 'pending' (current: {$currentReviewer->status})\n";
    }
    echo "\n";
}

echo "TEST COMPLETED\n";
