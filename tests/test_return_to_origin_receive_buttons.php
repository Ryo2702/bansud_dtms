<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\User;

echo "=== Testing Return to Origin - Receive Buttons Logic ===" . PHP_EOL . PHP_EOL;

// Find the transaction
$transaction = Transaction::where('transaction_code', 'DTN-20260213-00001')->first();

if (!$transaction) {
    echo "❌ Transaction not found" . PHP_EOL;
    exit(1);
}

echo "Transaction Details:" . PHP_EOL;
echo "  Code: {$transaction->transaction_code}" . PHP_EOL;
echo "  Current State: {$transaction->current_state}" . PHP_EOL;
echo "  Transaction Status: {$transaction->transaction_status}" . PHP_EOL;
echo "  Receiving Status: " . ($transaction->receiving_status ?: 'null') . PHP_EOL;
echo "  Revision Number: {$transaction->revision_number}" . PHP_EOL;
echo "  Origin Department ID: {$transaction->origin_department_id}" . PHP_EOL;
echo "  Current Department ID: {$transaction->department_id}" . PHP_EOL;
echo PHP_EOL;

// Get current reviewer
$currentReviewer = $transaction->currentReviewer;

if ($currentReviewer) {
    echo "Current Reviewer Details:" . PHP_EOL;
    echo "  ID: {$currentReviewer->id}" . PHP_EOL;
    echo "  Reviewer ID: {$currentReviewer->reviewer_id}" . PHP_EOL;
    echo "  Department ID: {$currentReviewer->department_id}" . PHP_EOL;
    echo "  Status: {$currentReviewer->status}" . PHP_EOL;
    echo "  Received Status: {$currentReviewer->received_status}" . PHP_EOL;
    echo "  Iteration Number: {$currentReviewer->iteration_number}" . PHP_EOL;
    echo PHP_EOL;
    
    $reviewer = User::find($currentReviewer->reviewer_id);
    if ($reviewer) {
        echo "Reviewer User Details:" . PHP_EOL;
        echo "  Name: {$reviewer->name}" . PHP_EOL;
        echo "  Email: {$reviewer->email}" . PHP_EOL;
        echo "  Type: {$reviewer->type}" . PHP_EOL;
        echo "  Department ID: {$reviewer->department_id}" . PHP_EOL;
        echo PHP_EOL;
    }
} else {
    echo "❌ No current reviewer found" . PHP_EOL;
    echo PHP_EOL;
}

// Check the conditions from row-actions.blade.php
echo "=== Checking Row Actions Conditions ===" . PHP_EOL . PHP_EOL;

// Condition 1: Line 55 - returned_to_* state
$condition1 = str_starts_with($transaction->current_state, 'returned_to_');
echo "Condition 1 (Line 55): str_starts_with(current_state, 'returned_to_')" . PHP_EOL;
echo "  Current State: {$transaction->current_state}" . PHP_EOL;
echo "  Result: " . ($condition1 ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
echo "  This condition is for BEFORE resubmission (returned state)" . PHP_EOL;
echo PHP_EOL;

// Condition 2: Line 103-111 - in_progress with pending received_status
if ($currentReviewer) {
    $condition2 = $currentReviewer->received_status === 'pending' && 
                  $transaction->transaction_status === 'in_progress';
    
    echo "Condition 2 (Lines 103-111): reviewer->received_status === 'pending' && status === 'in_progress'" . PHP_EOL;
    echo "  Reviewer Received Status: {$currentReviewer->received_status}" . PHP_EOL;
    echo "  Transaction Status: {$transaction->transaction_status}" . PHP_EOL;
    echo "  Result: " . ($condition2 ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
    echo "  This condition should work for resubmitted transactions!" . PHP_EOL;
    echo PHP_EOL;
}

// Check if user needs to be Head or Staff
echo "User Type Requirements:" . PHP_EOL;
echo "  Both conditions require: (auth()->user()->isHead() || auth()->user()->type === 'Staff')" . PHP_EOL;
echo "  The reviewer user needs to be viewing the transaction list" . PHP_EOL;
echo PHP_EOL;

// Check the issue
echo "=== ISSUE ANALYSIS ===" . PHP_EOL . PHP_EOL;

if (!$condition1 && $currentReviewer && $currentReviewer->received_status === 'pending') {
    echo "✓ Diagnosis: Transaction is resubmitted (not in returned_to_* state anymore)" . PHP_EOL;
    echo "✓ Current State: {$transaction->current_state}" . PHP_EOL;
    echo "✓ Reviewer Status: {$currentReviewer->received_status}" . PHP_EOL;
    echo "✓ Iteration Number: {$currentReviewer->iteration_number}" . PHP_EOL;
    echo PHP_EOL;
    echo "The receive/not received buttons SHOULD appear because:" . PHP_EOL;
    echo "  1. Transaction status is 'in_progress'" . PHP_EOL;
    echo "  2. Current reviewer exists" . PHP_EOL;
    echo "  3. Current reviewer received_status is 'pending'" . PHP_EOL;
    echo "  4. Condition on lines 103-111 should be TRUE" . PHP_EOL;
    echo PHP_EOL;
    echo "If buttons are NOT showing, check:" . PHP_EOL;
    echo "  - Is the viewing user a Head or Staff member?" . PHP_EOL;
    echo "  - Is the viewing user from the correct department (ID: {$currentReviewer->department_id})?" . PHP_EOL;
    echo "  - Is Auth::user()->isAdmin() returning true? (admins are excluded)" . PHP_EOL;
    echo PHP_EOL;
    
    // Let's check what users can see the buttons
    echo "Users who should see the receive buttons:" . PHP_EOL;
    $usersWhoCanSee = User::where('department_id', $currentReviewer->department_id)
        ->where(function($query) {
            $query->where('type', 'Head')
                  ->orWhere('type', 'Staff');
        })
        ->get();
    
    foreach ($usersWhoCanSee as $user) {
        echo "  - {$user->name} ({$user->email}) - Type: {$user->type}" . PHP_EOL;
    }
}

echo PHP_EOL;
echo "=== Test Complete ===" . PHP_EOL;
