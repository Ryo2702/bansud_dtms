<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\TransactionLog;
use App\Models\User;
use App\Actions\TransactionReview\ReturnTransactionAction;

echo "=== Testing Return to Origin - Complete Flow ===" . PHP_EOL . PHP_EOL;

// Find the transaction
$transaction = Transaction::where('transaction_code', 'DTN-20260213-00001')->first();

if (!$transaction) {
    echo "❌ Transaction not found" . PHP_EOL;
    exit(1);
}

$returnAction = app(ReturnTransactionAction::class);

echo "Step 1: Current Transaction State" . PHP_EOL;
echo "  Code: {$transaction->transaction_code}" . PHP_EOL;
echo "  State: {$transaction->current_state}" . PHP_EOL;
echo "  Status: {$transaction->transaction_status}" . PHP_EOL;
echo "  Revision: {$transaction->revision_number}" . PHP_EOL;
echo PHP_EOL;

// Get the current reviewer
$currentReviewer = $transaction->currentReviewer;

if (!$currentReviewer) {
    echo "❌ No current reviewer found" . PHP_EOL;
    exit(1);
}

echo "Step 2: Current Reviewer" . PHP_EOL;
echo "  Reviewer: " . $currentReviewer->reviewer->name . PHP_EOL;
echo "  Department: " . $currentReviewer->department->name . PHP_EOL;
echo "  Received Status: {$currentReviewer->received_status}" . PHP_EOL;
echo "  Iteration: {$currentReviewer->iteration_number}" . PHP_EOL;
echo PHP_EOL;

// First, let's make the reviewer receive the transaction
if ($currentReviewer->received_status === 'pending') {
    echo "Step 3: Marking as Received by Reviewer" . PHP_EOL;
    $currentReviewer->update([
        'received_status' => 'received',
        'received_at' => now(),
    ]);
    echo "  ✓ Reviewer marked as received" . PHP_EOL;
    echo PHP_EOL;
}

// Now return to origin
echo "Step 4: Returning Transaction to Origin" . PHP_EOL;

try {
    $reviewer = User::find($currentReviewer->reviewer_id);
    
    // Use the action directly
    $result = $returnAction->execute(
        $transaction->id,
        $currentReviewer->id,
        'return_to_originator',
        'Returning to origin for corrections'
    );
    
    $transaction->refresh();
    $currentReviewer->refresh();
    
    echo "  ✓ Transaction returned to origin successfully" . PHP_EOL;
    echo "  New State: {$transaction->current_state}" . PHP_EOL;
    echo "  Reviewer Status: {$currentReviewer->status}" . PHP_EOL;
    echo "  Return Type: {$currentReviewer->return_type}" . PHP_EOL;
    echo PHP_EOL;
    
} catch (\Exception $e) {
    echo "  ❌ Error: " . $e->getMessage() . PHP_EOL;
    echo "  Trace: " . $e->getTraceAsString() . PHP_EOL;
    echo PHP_EOL;
}

// Check if the state is returned_to_*
echo "Step 5: Checking Returned State" . PHP_EOL;
$isReturnedState = str_starts_with($transaction->current_state, 'returned_to_');
echo "  Is returned state: " . ($isReturnedState ? '✓ YES' : '✗ NO') . PHP_EOL;
echo "  Current State: {$transaction->current_state}" . PHP_EOL;
echo PHP_EOL;

if ($isReturnedState) {
    echo "Step 6: Checking Receive Buttons Logic (BEFORE Resubmission)" . PHP_EOL;
    echo "  Condition: str_starts_with(current_state, 'returned_to_')" . PHP_EOL;
    echo "  Result: ✓ TRUE - Receive buttons SHOULD show" . PHP_EOL;
    echo "  Who can see: Creator/Requester can resubmit" . PHP_EOL;
    echo "  Creator: " . $transaction->creator->name . PHP_EOL;
    echo PHP_EOL;
    
    // Now resubmit via Controller Logic" . PHP_EOL;
    
    try {
        $creator = User::find($transaction->created_by);
        
        // Simulate the resubmission process manually
        // Get last returned reviewer
        $lastReturnedReviewer = $transaction->reviewers()
            ->where('status', 're_submit')
            ->latest('reviewed_at')
            ->first();
        
        if (!$lastReturnedReviewer) {
            echo "  ❌ No returned reviewer found" . PHP_EOL;
        } else {
            $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
            
            // For return_to_originator, start from Step 1
            $returningStep = $steps[0];
            $targetDepartmentId = $returningStep['department_id'];
            
            // Get the head of the target department
            $nextReviewerUser = User::where('department_id', $targetDepartmentId)
                ->where('type', 'Head')
                ->first();
            
            if ($nextReviewerUser) {
                // Create new reviewer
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
                    'iteration_number' => ($lastReturnedReviewer->iteration_number ?? 1) + 1,
                    'previous_reviewer_id' => null,
                ]);
                
                // Update transaction
                $transaction->update([
                    'current_state' => 'pending_' . strtolower(str_replace(' ', '_', $nextReviewerUser->department->name)) . '_review',
                    'transaction_status' => 'in_progress',
                    'department_id' => $nextReviewerUser->department_id,
                    'current_workflow_step' => 1,
                ]);
                
                $transaction->incrementRevision();
                
                // Create log
                TransactionLog::create([
                    'transaction_id' => $transaction->id,
                    'from_state' => 'returned_to_origin',
                    'to_state' => $transaction->current_state,
                    'action' => 'resubmit',
                    'action_by' => $creator->id,
                    'remarks' => 'Resubmitting after corrections'
                ]);
                
                echo "  ✓ Transaction resubmitted successfully" . PHP_EOL;
                echo "  New State: {$transaction->current_state}" . PHP_EOL;
                echo "  Revision Number: {$transaction->revision_number}" . PHP_EOL;
                echo "  New Reviewer: {$nextReviewerUser->name}" . PHP_EOL;
                echo "  New Reviewer Iteration: {$newReviewer->iteration_number}" . PHP_EOL;
                echo PHP_EOL;
            }
        }
        
    } catch (\Exception $e) {
        echo "  ❌ Error: " . $e->getMessage() . PHP_EOL;
        echo "  Trace: " . $e->getTraceAsString() . PHP_EOL;
        echo PHP_EOL;
    }
}

// Check the state after resubmission
$transaction->refresh();
$newCurrentReviewer = $transaction->currentReviewer;

echo "Step 8: State After Resubmission" . PHP_EOL;
echo "  Current State: {$transaction->current_state}" . PHP_EOL;
echo "  Revision Number: {$transaction->revision_number}" . PHP_EOL;

if ($newCurrentReviewer) {
    echo "  New Reviewer: " . $newCurrentReviewer->reviewer->name . PHP_EOL;
    echo "  Department: " . $newCurrentReviewer->department->name . PHP_EOL;
    echo "  Received Status: {$newCurrentReviewer->received_status}" . PHP_EOL;
    echo "  Iteration Number: {$newCurrentReviewer->iteration_number}" . PHP_EOL;
    echo PHP_EOL;
    
    echo "Step 9: Checking Receive Buttons Logic (AFTER Resubmission)" . PHP_EOL;
    $isReturnedState = str_starts_with($transaction->current_state, 'returned_to_');
    $condition1 = $isReturnedState;
    $condition2 = $newCurrentReviewer->received_status === 'pending' && 
                  $transaction->transaction_status === 'in_progress';
    
    echo "  Condition 1 (Line 55): str_starts_with('returned_to_')" . PHP_EOL;
    echo "    Result: " . ($condition1 ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
    echo "  Condition 2 (Lines 103-111): pending received_status + in_progress" . PHP_EOL;
    echo "    Result: " . ($condition2 ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
    echo PHP_EOL;
    
    if ($condition2) {
        echo "  ✓ Receive/Not Received buttons SHOULD appear!" . PHP_EOL;
        echo "  Who can see them:" . PHP_EOL;
        $usersWhoCanSee = User::where('department_id', $newCurrentReviewer->department_id)
            ->where(function($query) {
                $query->where('type', 'Head')
                      ->orWhere('type', 'Staff');
            })
            ->get();
        
        foreach ($usersWhoCanSee as $user) {
            echo "    - {$user->name} ({$user->email}) - {$user->type}" . PHP_EOL;
        }
    } else {
        echo "  ✗ Receive/Not Received buttons will NOT appear" . PHP_EOL;
        echo "  Reason: received_status is not 'pending' or status is not 'in_progress'" . PHP_EOL;
    }
}

echo PHP_EOL;
echo "=== Test Complete ===" . PHP_EOL;
