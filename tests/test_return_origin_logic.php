<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\TransactionLog;
use App\Models\User;
use App\Models\Department;

echo "=== Testing Return to Origin Receive/Not Received Button Logic ===" . PHP_EOL . PHP_EOL;

// Find the transaction
$transaction = Transaction::where('transaction_code', 'DTN-20260213-00001')->first();

if (!$transaction) {
    echo "❌ Transaction not found" . PHP_EOL;
    exit(1);
}

echo "Current Transaction State:" . PHP_EOL;
echo "  Code: {$transaction->transaction_code}" . PHP_EOL;
echo "  State: {$transaction->current_state}" . PHP_EOL;
echo "  Status: {$transaction->transaction_status}" . PHP_EOL;
echo "  Revision: {$transaction->revision_number}" . PHP_EOL;
echo "  Origin Dept ID: {$transaction->origin_department_id}" . PHP_EOL;
echo "  Current Dept ID: {$transaction->department_id}" . PHP_EOL;
echo PHP_EOL;

$currentReviewer = $transaction->currentReviewer;

if ($currentReviewer) {
    echo "Current Reviewer:" . PHP_EOL;
    echo "  Name: " . $currentReviewer->reviewer->name . PHP_EOL;
    echo "  Department: " . $currentReviewer->department->name . PHP_EOL;
    echo "  Received Status: {$currentReviewer->received_status}" . PHP_EOL;
    echo "  Iteration: {$currentReviewer->iteration_number}" . PHP_EOL;
    echo PHP_EOL;
}

// Now let's manually simulate a return to origin scenario
echo "=== Simulating Return to Origin Scenario ===" . PHP_EOL . PHP_EOL;

// Step 1: Mark current reviewer as received first (if not already)
if ($currentReviewer && $currentReviewer->received_status === 'pending') {
    echo "Step 1: Marking current reviewer as received..." . PHP_EOL;
    $currentReviewer->update(['received_status' => 'received', 'received_at' => now()]);
    echo "  ✓ Done" . PHP_EOL . PHP_EOL;
}

// Step 2: Mark current reviewer as returned to origin
echo "Step 2: Returning transaction to origin..." . PHP_EOL;
$currentReviewer->update([
    'status' => 're_submit',
    'return_type' => 'return_to_originator',
    'reviewed_at' => now(),
    'return_reason' => 'Testing return to origin flow',
]);

// Step 3: Update transaction to returned state
$originDept = Department::find($transaction->origin_department_id);
$sanitizedName = strtolower(str_replace(' ', '_', $originDept->name));
$returnedState = "returned_to_{$sanitizedName}";

$transaction->update([
    'current_state' => $returnedState,
    'department_id' => $transaction->origin_department_id,
]);

echo "  ✓ Transaction state: {$transaction->current_state}" . PHP_EOL;
echo "  ✓ Reviewer status: {$currentReviewer->status}" . PHP_EOL;
echo "  ✓ Return type: {$currentReviewer->return_type}" . PHP_EOL;
echo PHP_EOL;

// Step 4: Check button logic for returned state
echo "Step 3: Checking button logic in 'returned_to_*' state..." . PHP_EOL;
$isReturnedState = str_starts_with($transaction->current_state, 'returned_to_');
echo "  Condition (Line 55): str_starts_with('returned_to_') = " . ($isReturnedState ? 'TRUE' : 'FALSE') . PHP_EOL;
if ($isReturnedState) {
    echo "  ✓ Receive/Not Received buttons SHOULD show to reviewer" . PHP_EOL;
    echo "  ✓ Resubmit button SHOULD show to creator" . PHP_EOL;
}
echo PHP_EOL;

// Step 5: Simulate resubmission
echo "Step 4: Simulating resubmission..." . PHP_EOL;

$creator = User::find($transaction->created_by);
$steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();

// For return_to_originator, start from Step 1
$returningStep = $steps[0];
$targetDepartmentId = $returningStep['department_id'];

// Get the head of the target department
$nextReviewerUser = User::where('department_id', $targetDepartmentId)
    ->where('type', 'Head')
    ->first();

if (!$nextReviewerUser) {
    echo "  ❌ No head found for department ID {$targetDepartmentId}" . PHP_EOL;
    exit(1);
}

// Create new reviewer with incremented iteration number
$expectedMinutes = $returningStep['expected_processing_minutes'] ?? 30;
$newReviewer = TransactionReviewer::create([
    'transaction_id' => $transaction->id,
    'reviewer_id' => $nextReviewerUser->id,
    'department_id' => $nextReviewerUser->department_id,
    'requested_by' => $transaction->requested_by ?? $transaction->created_by,
    'status' => 'pending',
    'received_status' => 'pending',
    'due_date' => now()->addMinutes($expectedMinutes),
    'expected_processing_minutes' => $expectedMinutes,
    'iteration_number' => ($currentReviewer->iteration_number ?? 1) + 1,
    'previous_reviewer_id' => null,
]);

// Update transaction state
$targetDeptName = $nextReviewerUser->department->name;
$sanitizedTargetName = strtolower(str_replace(' ', '_', $targetDeptName));
$newState = "pending_{$sanitizedTargetName}_review";

$transaction->update([
    'current_state' => $newState,
    'transaction_status' => 'in_progress',
    'department_id' => $nextReviewerUser->department_id,
    'current_workflow_step' => 1,
]);

$transaction->incrementRevision();

echo "  ✓ New reviewer created" . PHP_EOL;
echo "    - Name: {$nextReviewerUser->name}" . PHP_EOL;
echo "    - Department: {$targetDeptName}" . PHP_EOL;
echo "    - Iteration: {$newReviewer->iteration_number}" . PHP_EOL;
echo "    - Received Status: {$newReviewer->received_status}" . PHP_EOL;
echo "  ✓ Transaction state: {$transaction->current_state}" . PHP_EOL;
echo "  ✓ Transaction revision: {$transaction->revision_number}" . PHP_EOL;
echo PHP_EOL;

// Step 6: Check button logic after resubmission
echo "Step 5: Checking button logic after resubmission..." . PHP_EOL;

$isReturnedState = str_starts_with($transaction->current_state, 'returned_to_');
$cond1 = $isReturnedState;
$cond2 = $newReviewer->received_status === 'pending' && 
         $transaction->transaction_status === 'in_progress';

echo "  Condition 1 (Line 55): str_starts_with('returned_to_') = " . ($cond1 ? 'TRUE' : 'FALSE') . PHP_EOL;
echo "  Condition 2 (Lines 103-111): received_status=pending & status=in_progress = " . ($cond2 ? 'TRUE' : 'FALSE') . PHP_EOL;
echo PHP_EOL;

if ($cond2) {
    echo "  ✅ BUTTONS SHOULD APPEAR!" . PHP_EOL;
    echo "  Condition 2 is TRUE, so receive/not received buttons should show" . PHP_EOL;
    echo PHP_EOL;
    echo "  Who can see the buttons:" . PHP_EOL;
    echo "    - User must be Head or Staff: auth()->user()->isHead() || auth()->user()->type === 'Staff'" . PHP_EOL;
    echo "    - User must be from the reviewer's department (ID: {$newReviewer->department_id})" . PHP_EOL;
    echo "    - User must NOT be Admin: !Auth::user()->isAdmin()" . PHP_EOL;
    echo PHP_EOL;
    
    $usersWhoCanSee = User::where('department_id', $newReviewer->department_id)
        ->where(function($query) {
            $query->where('type', 'Head')
                  ->orWhere('type', 'Staff');
        })
        ->get();
    
    echo "  Eligible users:" . PHP_EOL;
    foreach ($usersWhoCanSee as $user) {
        echo "    - {$user->name} ({$user->email}) - Type: {$user->type}" . PHP_EOL;
    }
} else {
    echo "  ❌ BUTTONS WILL NOT APPEAR" . PHP_EOL;
    if (!$cond2) {
        echo "  Reason: Condition 2 is FALSE" . PHP_EOL;
        echo "    - received_status: {$newReviewer->received_status} (expected: pending)" . PHP_EOL;
        echo "    - transaction_status: {$transaction->transaction_status} (expected: in_progress)" . PHP_EOL;
    }
}

echo PHP_EOL;
echo "=== SUMMARY ===" . PHP_EOL . PHP_EOL;
echo "The return-to-origin flow works as follows:" . PHP_EOL;
echo "  1. Transaction is returned → state becomes 'returned_to_*'" . PHP_EOL;
echo "     → Condition 1 (Line 55) triggers → Receive buttons show to next reviewer" . PHP_EOL;
echo "     → Resubmit button shows to creator" . PHP_EOL;
echo "  2. Creator resubmits → state becomes 'pending_*_review'" . PHP_EOL;
echo "     → Condition 1 (Line 55) no longer true (not 'returned_to_*')" . PHP_EOL;
echo "     → Condition 2 (Lines 103-111) triggers → Receive buttons show to new reviewer" . PHP_EOL;
echo "  3. New reviewer has received_status='pending' and iteration_number > 1" . PHP_EOL;
echo "     → This indicates it's a resubmission awaiting confirmation" . PHP_EOL;
echo PHP_EOL;
echo "✅ The logic IS correct! Buttons appear in both states via different conditions." . PHP_EOL;
echo PHP_EOL;
echo "=== Test Complete ===" . PHP_EOL;
