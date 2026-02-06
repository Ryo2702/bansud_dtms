<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== FIXING BROKEN TRANSACTION TTN-20260130-0008-D47C ===\n\n";

$transaction = Transaction::where('transaction_code', 'TTN-20260130-0008-D47C')->first();

if (!$transaction) {
    echo "❌ Transaction not found\n";
    exit(1);
}

echo "Transaction: {$transaction->transaction_code}\n";
echo "Current Status: {$transaction->transaction_status}\n";
echo "Current State: {$transaction->current_state}\n";
echo "Current Step: {$transaction->current_workflow_step}\n";
echo "Receiving Status: {$transaction->receiving_status}\n\n";

// Check workflow
$steps = $transaction->workflow_snapshot['steps'];
echo "Workflow has " . count($steps) . " steps:\n";
foreach ($steps as $index => $step) {
    $stepNum = $index + 1;
    echo "  Step {$stepNum}: {$step['department_name']} (ID: {$step['department_id']})\n";
}
echo "\n";

// Check existing reviewers
echo "Existing Reviewers:\n";
$reviewers = TransactionReviewer::where('transaction_id', $transaction->id)
    ->with(['reviewer', 'department'])
    ->orderBy('created_at')
    ->get();

foreach ($reviewers as $r) {
    echo "  - {$r->department->name}: {$r->status} (Iteration {$r->iteration_number})\n";
}
echo "\n";

// The problem: Transaction was approved at step 1 (HRMO) but should have moved to step 2 (Mayor's Office)
// Instead, it was marked as completed and received

echo "=== DIAGNOSIS ===\n";
echo "Problem: Transaction approved at Step 1 (HRMO) but went straight to 'completed'\n";
echo "Expected: Should have created reviewer for Step 2 (Office of the Municipal Mayor)\n";
echo "Cause: Bug in isLastStep logic (used >= instead of >)\n\n";

echo "=== FIXING ===\n";

// Step 1: Reset the transaction to step 2 (where it should be)
echo "1. Updating transaction status to in_progress...\n";
$transaction->update([
    'transaction_status' => 'in_progress',
    'receiving_status' => null,
    'received_at' => null,
    'completed_at' => null,
]);

// Step 2: Find step 2 department (Office of the Municipal Mayor)
$step2 = $steps[1]; // 0-indexed
$step2DepartmentId = $step2['department_id'];
echo "2. Step 2 Department: {$step2['department_name']} (ID: {$step2DepartmentId})\n";

// Step 3: Find the department head for step 2
$reviewer = User::where('department_id', $step2DepartmentId)
    ->where('type', 'Head')
    ->first();

if (!$reviewer) {
    echo "❌ No head found for department {$step2DepartmentId}\n";
    echo "   Trying to find any user in that department...\n";
    $reviewer = User::where('department_id', $step2DepartmentId)->first();
}

if (!$reviewer) {
    echo "❌ No user found for department {$step2DepartmentId}\n";
    exit(1);
}

echo "3. Reviewer for Step 2: {$reviewer->name}\n";

// Step 4: Create the missing reviewer record for step 2
echo "4. Creating TransactionReviewer record for step 2...\n";

$dueDate = now()->addDays(3);

$newReviewer = TransactionReviewer::create([
    'transaction_id' => $transaction->id,
    'reviewer_id' => $reviewer->id,
    'department_id' => $step2DepartmentId,
    'requested_by' => $transaction->requested_by,
    'status' => 'pending',
    'approve_type' => 'review',
    'received_status' => 'pending',
    'due_date' => $dueDate,
    'iteration_number' => $transaction->revision_number ?: 1,
    'previous_reviewer_id' => $reviewers->where('status', 'approved')->first()->reviewer_id ?? null,
]);

echo "✅ Created reviewer record ID: {$newReviewer->id}\n";

// Step 5: Update transaction department to step 2
echo "5. Updating transaction department to step 2...\n";
$transaction->update([
    'department_id' => $step2DepartmentId,
]);

echo "\n=== VERIFICATION ===\n";
$transaction->refresh();

echo "Transaction Status: {$transaction->transaction_status}\n";
echo "Current State: {$transaction->current_state}\n";
echo "Current Step: {$transaction->current_workflow_step}\n";
echo "Current Department ID: {$transaction->department_id}\n";
echo "Receiving Status: " . ($transaction->receiving_status ?? 'null') . "\n\n";

$currentReviewer = $transaction->currentReviewer;
if ($currentReviewer) {
    echo "✅ Current Reviewer Found:\n";
    echo "  Department: {$currentReviewer->department->name}\n";
    echo "  Reviewer: {$currentReviewer->reviewer->name}\n";
    echo "  Status: {$currentReviewer->status}\n";
} else {
    echo "❌ No current reviewer found!\n";
}

echo "\n✅ TRANSACTION FIXED!\n";
echo "The transaction is now at Step 2 awaiting review from {$step2['department_name']}\n";
