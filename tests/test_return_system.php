<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Models\Workflow;
use App\Models\Department;
use App\Models\AssignStaff;
use App\Services\Transaction\TrasactionService;
use App\Services\Transaction\WorkflowEngineService;
use App\Actions\TransactionReview\ReturnTransactionAction;
use App\Services\ProcessingTimeService;

echo "\n=== Test Return Transaction System with Revision Numbers ===\n\n";

// Find a workflow with at least 3 steps
$workflow = Workflow::whereHas('steps', function($query) {
    $query->selectRaw('count(*) as steps_count')->havingRaw('count(*) >= 3');
})->with('steps')->first();

if (!$workflow) {
    echo "❌ No suitable workflow found (need at least 3 steps)\n";
    exit(1);
}

echo "Using Workflow: {$workflow->transaction_name}\n";
echo "Steps: " . $workflow->steps->count() . "\n\n";

// Get creator from first department
$creator = User::where('type', 'Head')->first();
if (!$creator) {
    $creator = User::first();
}

// Get assign staff
$assignStaff = AssignStaff::first();
$department = Department::first();

if (!$assignStaff || !$department) {
    echo "❌ Missing required data (assign_staff or department)\n";
    exit(1);
}

// Create a new transaction
echo "=== Creating Test Transaction ===\n";
$transactionService = app(TrasactionService::class);

try {
    $transaction = $transactionService->createTransaction([
        'workflow_id' => $workflow->id,
        'assign_staff_id' => $assignStaff->id,
        'department_id' => $department->id,
        'level_of_urgency' => 'normal',
    ], $creator);
    
    echo "✓ Transaction created: {$transaction->transaction_code}\n\n";
} catch (\Exception $e) {
    echo "❌ Failed to create transaction: {$e->getMessage()}\n";
    exit(1);
}

// Process through first two steps
$workflowEngine = app(WorkflowEngineService::class);
$processingTimeService = app(ProcessingTimeService::class);

for ($i = 1; $i <= 2; $i++) {
    echo "=== Processing Step {$i} ===\n";
    
    $currentReviewer = $transaction->reviewers()
        ->where('status', 'pending')
        ->latest('id')
        ->first();
    
    if (!$currentReviewer) {
        echo "❌ No pending reviewer at step {$i}\n";
        exit(1);
    }
    
    echo "Reviewer: {$currentReviewer->reviewer->name}\n";
    echo "Department: {$currentReviewer->department->name}\n";
    echo "Revision: #{$currentReviewer->revision_number}\n";
    
    // Mark as received
    $currentReviewer->update([
        'received_status' => 'received',
        'received_by' => $currentReviewer->reviewer_id,
        'received_at' => now(),
        'started_processing_at' => now(),
    ]);
    
    // Approve
    $processingTimeService->recordActionTaken($currentReviewer, 'approve');
    $currentReviewer->update([
        'status' => 'approved',
        'approve_type' => 'review',
        'reviewed_at' => now(),
    ]);
    
    $workflowEngine->executeAction(
        $transaction,
        'approve',
        $currentReviewer->reviewer,
        "Test approval at step {$i}"
    );
    
    $transaction->refresh();
    echo "✓ Step {$i} approved\n\n";
}

// Now we're at step 3, let's test the return functionality
echo "=== Current State ===\n";
echo "Transaction: {$transaction->transaction_code}\n";
echo "Current Step: {$transaction->current_workflow_step}\n";
echo "Current State: {$transaction->current_state}\n\n";

$currentReviewer = $transaction->reviewers()
    ->where('status', 'pending')
    ->latest('id')
    ->first();

if (!$currentReviewer) {
    echo "❌ No current pending reviewer\n";
    exit(1);
}

echo "Current Reviewer: {$currentReviewer->reviewer->name}\n";
echo "Current Department: {$currentReviewer->department->name}\n";
echo "Current Revision: #{$currentReviewer->revision_number}\n\n";

// Mark as received so we can return
$currentReviewer->update([
    'received_status' => 'received',
    'received_by' => $currentReviewer->reviewer_id,
    'received_at' => now(),
    'started_processing_at' => now(),
]);
echo "✓ Marked as received\n\n";

// Get available reviewers to return to
$availableReviewers = $transaction->reviewers()
    ->where('status', 'approved')
    ->where('revision_number', '<', $currentReviewer->revision_number)
    ->with(['reviewer', 'department'])
    ->orderBy('created_at')
    ->get();

echo "=== Available Reviewers to Return To ===\n";
foreach ($availableReviewers as $idx => $rev) {
    echo sprintf(
        "%d. %s (%s) - Rev: #%d, Step: %s\n",
        $idx + 1,
        $rev->reviewer->name,
        $rev->department->name,
        $rev->revision_number,
        $rev->approve_type
    );
}
echo "\n";

if ($availableReviewers->isEmpty()) {
    echo "❌ No available reviewers\n";
    exit(1);
}

// Test 1: Return to previous step (step 2)
$targetReviewer = $availableReviewers->last(); // Most recent approved
echo "=== Test 1: Return to Previous Step ===\n";
echo "Target: {$targetReviewer->reviewer->name} ({$targetReviewer->department->name})\n";
echo "Target Revision: #{$targetReviewer->revision_number}\n\n";

$returnAction = app(ReturnTransactionAction::class);

$data = [
    'return_target_reviewer_id' => $targetReviewer->id,
    'return_reason' => 'Test return - incomplete documentation',
    'return_reason_category' => 'incomplete_documents',
];

try {
    $returnAction->execute($currentReviewer, $currentReviewer->reviewer, $data);
    echo "✓ Return action executed successfully\n\n";
} catch (\Exception $e) {
    echo "❌ Failed: {$e->getMessage()}\n";
    exit(1);
}

// Check results
$transaction->refresh();
$currentReviewer->refresh();

echo "=== Results After Return ===\n";
echo "Transaction State: {$transaction->current_state}\n";
echo "Transaction Step: {$transaction->current_workflow_step}\n";
echo "Current Department: {$transaction->department->name}\n\n";

echo "Original Reviewer:\n";
echo "  Status: {$currentReviewer->status}\n";
echo "  Return Type: {$currentReviewer->return_type}\n";
echo "  Revision: #{$currentReviewer->revision_number}\n\n";

// Get new reviewer
$newReviewer = $transaction->reviewers()
    ->where('status', 'pending')
    ->latest('id')
    ->first();

if (!$newReviewer) {
    echo "❌ No new reviewer created\n";
    exit(1);
}

echo "New Reviewer:\n";
echo "  Name: {$newReviewer->reviewer->name}\n";
echo "  Department: {$newReviewer->department->name}\n";
echo "  Status: {$newReviewer->status}\n";
echo "  Revision Number: #{$newReviewer->revision_number}\n";
echo "  Selection Type: {$newReviewer->selection_type}\n";
echo "  Return Source: {$newReviewer->return_source}\n\n";

// Validation
$errors = [];

if ($newReviewer->revision_number !== $currentReviewer->revision_number + 1) {
    $errors[] = "❌ Revision number not incremented correctly. Expected " . ($currentReviewer->revision_number + 1) . ", got {$newReviewer->revision_number}";
} else {
    echo "✓ Revision number correctly incremented to #{$newReviewer->revision_number}\n";
}

if ($newReviewer->selection_type !== 'previous') {
    $errors[] = "❌ Selection type should be 'previous', got: {$newReviewer->selection_type}";
} else {
    echo "✓ Selection type correctly set to 'previous'\n";
}

if ($newReviewer->return_source) {
    echo "✓ Return source set: {$newReviewer->return_source}\n";
} else {
    $errors[] = "❌ Return source not set";
}

if ($transaction->current_workflow_step !== $targetReviewer->department_id) {
    // Step numbers might not match department IDs exactly, so check department
    if ($transaction->department_id === $targetReviewer->department_id) {
        echo "✓ Transaction returned to correct department\n";
    } else {
        $errors[] = "❌ Transaction not in correct department";
    }
} else {
    echo "✓ Transaction returned to correct step\n";
}

echo "\n";

if (empty($errors)) {
    echo "✅ ALL TESTS PASSED\n";
    echo "\n=== Summary ===\n";
    echo "- Return transaction action works correctly\n";
    echo "- Revision numbers are properly incremented\n";
    echo "- Selection type is correctly set\n";
    echo "- Transaction state updated correctly\n";
} else {
    echo "❌ SOME TESTS FAILED:\n";
    foreach ($errors as $error) {
        echo $error . "\n";
    }
}

echo "\n=== Test Complete ===\n";
