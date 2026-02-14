<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Return to Origin Functionality\n";
echo "=====================================\n\n";

// Find the transaction
$transactionCode = 'DTN-20260213-00001';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction {$transactionCode} not found.\n";
    exit(1);
}

echo "✓ Found Transaction: {$transaction->transaction_code}\n";
echo "  Current State: {$transaction->current_state}\n";
echo "  Current Step: {$transaction->current_workflow_step}\n";
echo "  Origin Department ID: {$transaction->origin_department_id}\n\n";

// Get current reviewer
$currentReviewer = $transaction->reviewers()
    ->where('status', 'pending')
    ->latest('created_at')
    ->first();

if (!$currentReviewer) {
    echo "❌ No pending reviewer found for this transaction.\n";
    exit(1);
}

echo "✓ Current Reviewer:\n";
echo "  ID: {$currentReviewer->id}\n";
echo "  Reviewer: {$currentReviewer->reviewer->name}\n";
echo "  Department: {$currentReviewer->department->name}\n";
echo "  Status: {$currentReviewer->status}\n";
echo "  Received Status: {$currentReviewer->received_status}\n";
echo "  Revision Number: {$currentReviewer->revision_number}\n\n";

// Get all reviewers for this transaction
$allReviewers = $transaction->reviewers()
    ->with(['reviewer', 'department'])
    ->orderBy('created_at', 'asc')
    ->get();

echo "All Reviewers for this transaction:\n";
foreach ($allReviewers as $rev) {
    echo "  - Rev #{$rev->id}: {$rev->reviewer->name} ({$rev->department->name}) - Status: {$rev->status}, Revision: {$rev->revision_number}\n";
}
echo "\n";

// Get workflow steps
$steps = $transaction->workflow_snapshot['steps'] ?? ($transaction->workflow ? $transaction->workflow->getWorkflowSteps() : []);
echo "Workflow Steps:\n";
foreach ($steps as $index => $step) {
    $stepNum = $index + 1;
    $deptName = \App\Models\Department::find($step['department_id'])->name ?? 'Unknown';
    echo "  Step {$stepNum}: {$deptName} (Dept ID: {$step['department_id']})\n";
}
echo "\n";

// Find original first reviewer
$originalFirstReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
    ->where('department_id', $transaction->origin_department_id ?? $steps[0]['department_id'])
    ->orderBy('created_at', 'asc')
    ->first();

if ($originalFirstReviewer) {
    echo "✓ Original First Reviewer Found:\n";
    echo "  ID: {$originalFirstReviewer->id}\n";
    echo "  Reviewer: {$originalFirstReviewer->reviewer->name}\n";
    echo "  Department: {$originalFirstReviewer->department->name}\n";
    echo "  Department ID: {$originalFirstReviewer->department_id}\n";
} else {
    echo "❌ Original first reviewer not found!\n";
}
echo "\n";

// Check if current reviewer is received
if ($currentReviewer->received_status !== 'received') {
    echo "⚠️  Current reviewer hasn't received the transaction yet.\n";
    echo "   Marking as received for testing...\n";
    
    $currentReviewer->update([
        'received_status' => 'received',
        'received_at' => now(),
        'started_processing_at' => now(),
    ]);
    echo "✓ Marked as received\n\n";
}

// Test the return to origin data
$returnData = [
    'return_target_reviewer_id' => 'origin',
    'return_reason' => 'Testing return to origin functionality',
    'return_reason_category' => 'technical_errors',
];

echo "Testing Return Data:\n";
echo "  Target: " . $returnData['return_target_reviewer_id'] . "\n";
echo "  Reason: " . $returnData['return_reason'] . "\n";
echo "  Category: " . $returnData['return_reason_category'] . "\n\n";

// Simulate the action
echo "Simulating Return to Origin Action...\n";
try {
    DB::beginTransaction();
    
    $user = $currentReviewer->reviewer;
    $returnAction = app(\App\Actions\TransactionReview\ReturnTransactionAction::class);
    
    echo "Executing return action...\n";
    $returnAction->execute($currentReviewer, $user, $returnData);
    
    DB::commit();
    
    echo "✓ Return action executed successfully!\n\n";
    
    // Refresh and check results
    $transaction->refresh();
    
    echo "After Return:\n";
    echo "  Current State: {$transaction->current_state}\n";
    echo "  Current Step: {$transaction->current_workflow_step}\n";
    echo "  Department ID: {$transaction->department_id}\n\n";
    
    // Get new reviewer
    $newReviewer = $transaction->currentReviewer;
    if ($newReviewer) {
        echo "✓ New Reviewer Assigned:\n";
        echo "  Reviewer: {$newReviewer->reviewer->name}\n";
        echo "  Department: {$newReviewer->department->name}\n";
        echo "  Status: {$newReviewer->status}\n";
        echo "  Revision Number: {$newReviewer->revision_number}\n";
    } else {
        echo "❌ No new reviewer assigned!\n";
    }
    
    // Check old reviewer status
    $currentReviewer->refresh();
    echo "\nOld Reviewer Status:\n";
    echo "  Status: {$currentReviewer->status}\n";
    echo "  Return Type: {$currentReviewer->return_type}\n";
    
} catch (\Exception $e) {
    DB::rollBack();
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n✅ Test completed successfully!\n";
