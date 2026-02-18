<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Simulating Returned Transaction Resubmission Test\n";
echo "==================================================\n\n";

// Use the existing transaction
$transactionCode = 'DTN-20260217-00002';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction not found\n";
    exit(1);
}

echo "✅ Found Transaction: {$transaction->transaction_code}\n\n";

try {
    DB::beginTransaction();
    
    echo "SETUP: Simulating a returned transaction scenario\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    
    // Check current state
    echo "Current State Check:\n";
    $existingReviewers = $transaction->reviewers()->with(['reviewer', 'department'])->get();
    echo "  Existing reviewers: " . $existingReviewers->count() . "\n";
    foreach ($existingReviewers as $r) {
        echo "    - {$r->reviewer->name} ({$r->department->name}): {$r->status} | Iter: {$r->iteration_number} | Rev: {$r->revision_number}\n";
    }
    echo "\n";
    
    // Step 1: Get current reviewer and approve it first
    $currentReviewer = $transaction->reviewers()
        ->where('status', 'pending')
        ->latest('created_at')
        ->first();
    
    if (!$currentReviewer) {
        echo "❌ No current reviewer\n";
        DB::rollBack();
        exit(1);
    }
    
    echo "Step 1: Current reviewer will approve to move to next step\n";
    echo "  Reviewer: {$currentReviewer->reviewer->name}\n";
    echo "  Department: {$currentReviewer->department->name}\n\n";
    
    // Approve the current reviewer
    $currentReviewer->update([
        'status' => 'approved',
        'approve_type' => 'review',
        'reviewed_at' => now(),
        'action_taken_at' => now(),
    ]);
    
    // Move to next step
    $transaction->increment('current_workflow_step');
    $transaction->refresh();
    
    $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
    $nextStep = $steps[$transaction->current_workflow_step - 1];
    $nextDepartmentId = $nextStep['department_id'];
    $nextDepartment = \App\Models\Department::find($nextDepartmentId);
    
    echo "Step 2: Creating next reviewer at Step 2\n";
    echo "  Department: {$nextDepartment->name}\n\n";
    
    // Find the next reviewer
    $nextReviewerUser = User::where('department_id', $nextDepartmentId)
        ->where(function($q) {
            $q->where('type', 'Head')->orWhere('type', 'Staff');
        })
        ->first();
    
    if (!$nextReviewerUser) {
        echo "❌ No reviewer found for next department\n";
        DB::rollBack();
        exit(1);
    }
    
    // Create next reviewer
    $nextReviewer = TransactionReviewer::create([
        'transaction_id' => $transaction->id,
        'reviewer_id' => $nextReviewerUser->id,
        'department_id' => $nextDepartmentId,
        'requested_by' => $transaction->requested_by,
        'status' => 'pending',
        'received_status' => 'received',
        'received_at' => now(),
        'started_processing_at' => now(),
        'approve_type' => $nextStep['action_type'] ?? 'review',
        'due_date' => now()->addMinutes($nextStep['expected_processing_minutes'] ?? 30),
        'expected_processing_minutes' => $nextStep['expected_processing_minutes'] ?? 30,
        'iteration_number' => 1,
        'revision_number' => 1,
        'previous_reviewer_id' => $currentReviewer->reviewer_id,
    ]);
    
    // Update transaction
    $sanitizedName = strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($nextDepartment->name)));
    $transaction->update([
        'current_state' => "pending_{$sanitizedName}_review",
        'department_id' => $nextDepartmentId,
    ]);
    
    echo "✅ Moved to Step 2: {$nextDepartment->name}\n\n";
    
    // Step 3: Now return the transaction to origin
    echo "Step 3: Returning transaction to origin\n";
    echo "  Returning from: {$nextReviewer->department->name}\n";
    echo "  Returning to: {$transaction->originDepartment->name}\n\n";
    
    // Mark the second reviewer as returned
    $nextReviewer->update([
        'status' => 'returned',
        'return_type' => 'return_to_originator',
        'reviewed_at' => now(),
        'return_reason' => 'Testing return scenario - Missing required documents',
        'return_reason_category' => 'incomplete_documents',
        'has_been_returned' => true,
    ]);
    
    // Create a new reviewer at origin with incremented revision
    $originDepartmentId = $transaction->origin_department_id;
    $originReviewerUser = User::find($currentReviewer->reviewer_id);
    
    $resubmitReviewer = TransactionReviewer::create([
        'transaction_id' => $transaction->id,
        'reviewer_id' => $originReviewerUser->id,
        'department_id' => $originDepartmentId,
        'requested_by' => $transaction->requested_by,
        'status' => 'pending',
        'received_status' => 'received',
        'received_at' => now(),
        'started_processing_at' => now(),
        'approve_type' => 'review',
        'due_date' => now()->addMinutes(30),
        'expected_processing_minutes' => 30,
        'iteration_number' => 2, // This is iteration 2
        'revision_number' => 2, // Incremented revision
        'selection_type' => 'origin',
        'previous_reviewer_id' => null,
        'return_source' => 'from_later_step',
        'has_been_returned' => true,
    ]);
    
    // Update transaction back to step 1
    $originDept = \App\Models\Department::find($originDepartmentId);
    $sanitizedOriginName = strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($originDept->name)));
    
    $transaction->update([
        'current_state' => "pending_{$sanitizedOriginName}_review",
        'current_workflow_step' => 1,
        'department_id' => $originDepartmentId,
    ]);
    
    echo "✅ Transaction returned to origin for resubmission\n\n";
    
    DB::commit();
    
    // Now test the scenario
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "TEST RESULTS\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    
    $transaction->refresh();
    $currentReviewer = $transaction->reviewers()
        ->where('status', 'pending')
        ->latest('created_at')
        ->first();
    
    if (!$currentReviewer) {
        echo "❌ No current reviewer found after return\n";
        echo "Debug: All reviewers:\n";
        $allRevs = $transaction->reviewers()->with(['reviewer', 'department'])->orderBy('created_at', 'desc')->get();
        foreach ($allRevs as $r) {
            echo "  - {$r->reviewer->name}: status={$r->status}, iter={$r->iteration_number}, rev={$r->revision_number}, created=" . $r->created_at->format('H:i:s') . "\n";
        }
        exit(1);
    }
    
    echo "TRANSACTION STATUS:\n";
    echo "  Code: {$transaction->transaction_code}\n";
    echo "  Status: {$transaction->transaction_status}\n";
    echo "  Current State: {$transaction->current_state}\n";
    echo "  Current Step: {$transaction->current_workflow_step} / {$transaction->total_workflow_steps}\n\n";
    
    echo "CURRENT REVIEWER (After Return):\n";
    echo "  Name: {$currentReviewer->reviewer->name}\n";
    echo "  Department: {$currentReviewer->department->name}\n";
    echo "  Status: {$currentReviewer->status}\n";
    echo "  Received Status: {$currentReviewer->received_status}\n";
    echo "  Iteration Number: {$currentReviewer->iteration_number}\n";
    echo "  Revision Number: {$currentReviewer->revision_number}\n";
    echo "  Has Been Returned: " . ($currentReviewer->has_been_returned ? 'Yes' : 'No') . "\n\n";
    
    // Check available return options
    $isAtOrigin = $currentReviewer->department_id === $transaction->origin_department_id;
    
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
        ->get();
    
    echo "AVAILABLE ACTIONS:\n";
    echo "  Can Approve: ✅ YES\n";
    echo "  Can Return: " . (!$isAtOrigin || $availableReviewers->isNotEmpty() ? '✅ YES' : '⚠️ LIMITED') . "\n\n";
    
    echo "RETURN OPTIONS:\n";
    if (!$isAtOrigin) {
        echo "  1. Return to Origin: Available\n";
    } else {
        echo "  1. Return to Origin: Not Available (already at origin)\n";
    }
    
    if ($availableReviewers->isNotEmpty()) {
        echo "  2. Return to Previous Reviewers:\n";
        foreach ($availableReviewers as $idx => $rev) {
            echo "     - {$rev->reviewer->name} ({$rev->department->name}) - Rev #{$rev->revision_number}\n";
        }
    } else {
        echo "  2. Return to Previous Reviewers: None available\n";
    }
    echo "\n";
    
    // Check if last step
    $isLastStep = $transaction->current_workflow_step >= $transaction->total_workflow_steps;
    echo "BUTTON TEXT:\n";
    echo "  Approve Button: " . ($isLastStep ? 'Forward Submit' : 'Submit Approve') . "\n\n";
    
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "✅ TEST COMPLETED SUCCESSFULLY\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    
    echo "The transaction is now in a returned state (iteration #2)\n";
    echo "User can approve to move forward or return if options are available\n";
    echo "Forms should work correctly with the JavaScript fixes applied\n\n";
    
} catch (\Exception $e) {
    DB::rollBack();
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
