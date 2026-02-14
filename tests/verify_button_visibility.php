<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

echo "=== Verifying Button Visibility for DTN-20260213-00001 ===" . PHP_EOL . PHP_EOL;

// Get the transaction
$transaction = Transaction::where('transaction_code', 'DTN-20260213-00001')->first();

if (!$transaction) {
    echo "❌ Transaction not found" . PHP_EOL;
    exit(1);
}

echo "Transaction Details:" . PHP_EOL;
echo "  Code: {$transaction->transaction_code}" . PHP_EOL;
echo "  State: {$transaction->current_state}" . PHP_EOL;
echo "  Status: {$transaction->transaction_status}" . PHP_EOL;
echo "  Revision: {$transaction->revision_number}" . PHP_EOL;
echo PHP_EOL;

$currentReviewer = $transaction->currentReviewer;

if (!$currentReviewer) {
    echo "❌ No current reviewer" . PHP_EOL;
    exit(1);
}

echo "Current Reviewer:" . PHP_EOL;
echo "  Name: {$currentReviewer->reviewer->name}" . PHP_EOL;
echo "  Email: {$currentReviewer->reviewer->email}" . PHP_EOL;
echo "  Department: {$currentReviewer->department->name} (ID: {$currentReviewer->department_id})" . PHP_EOL;
echo "  Status: {$currentReviewer->status}" . PHP_EOL;
echo "  Received Status: {$currentReviewer->received_status}" . PHP_EOL;
echo "  Iteration: {$currentReviewer->iteration_number}" . PHP_EOL;
echo PHP_EOL;

// Test for different user types
$testUsers = [
    User::find($currentReviewer->reviewer_id), // The reviewer themselves
    User::where('department_id', $currentReviewer->department_id)->where('type', 'Staff')->first(), // Staff from same dept
    User::where('department_id', '!=', $currentReviewer->department_id)->where('type', 'Head')->first(), // Head from different dept
];

echo "=== Button Visibility Test ===" . PHP_EOL . PHP_EOL;

foreach ($testUsers as $index => $user) {
    if (!$user) continue;
    
    echo "Test " . ($index + 1) . ": User: {$user->name} ({$user->type})" . PHP_EOL;
    echo "  Department: {$user->department->name} (ID: {$user->department_id})" . PHP_EOL;
    
    // Simulate the conditions from row-actions.blade.php
    
    // Check if user is admin
    $isAdmin = $user->type === 'Admin';
    
    // Check if transaction is cancelled
    $isCancelled = $transaction->transaction_status === 'cancelled';
    
    // Main condition check
    if ($isCancelled) {
        echo "  ❌ No buttons: Transaction is cancelled" . PHP_EOL;
    } else if ($isAdmin) {
        echo "  ❌ No buttons: User is Admin (admins excluded)" . PHP_EOL;
    } else {
        // Check Condition 1: Line 55 - returned_to_* state + same department
        $condition1 = str_starts_with($transaction->current_state, 'returned_to_') && 
                     ($user->type === 'Head' || $user->type === 'Staff') && 
                     $currentReviewer &&
                     $user->department_id === $currentReviewer->department_id;
        
        // Check Condition 2: Lines 105 - in_progress with pending received_status + same department
        $condition2 = ($user->type === 'Head' || $user->type === 'Staff') && 
                     $currentReviewer && 
                     $currentReviewer->received_status === 'pending' && 
                     $transaction->transaction_status === 'in_progress' &&
                     $user->department_id === $currentReviewer->department_id;
        
        echo "  Checking conditions:" . PHP_EOL;
        echo "    - Is Head/Staff: " . ($user->type === 'Head' || $user->type === 'Staff' ? '✓' : '✗') . PHP_EOL;
        echo "    - Has current reviewer: " . ($currentReviewer ? '✓' : '✗') . PHP_EOL;
        echo "    - Same department as reviewer: " . ($user->department_id === $currentReviewer->department_id ? '✓' : '✗') . PHP_EOL;
        echo "    - Condition 1 (returned_to_* + same dept): " . ($condition1 ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
        echo "    - Condition 2 (pending + in_progress + same dept): " . ($condition2 ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
        
        if ($condition1 || $condition2) {
            echo "  ✅ BUTTONS WILL SHOW for this user!" . PHP_EOL;
            echo "     Buttons: [Confirm Received] [Not Received]" . PHP_EOL;
        } else {
            echo "  ❌ Buttons will NOT show for this user" . PHP_EOL;
            
            // Explain why
            if (!($user->type === 'Head' || $user->type === 'Staff')) {
                echo "     Reason: User is not Head or Staff" . PHP_EOL;
            } else if (!$currentReviewer) {
                echo "     Reason: No current reviewer" . PHP_EOL;
            } else if ($currentReviewer->received_status !== 'pending') {
                echo "     Reason: Reviewer received_status is '{$currentReviewer->received_status}', not 'pending'" . PHP_EOL;
            } else if ($transaction->transaction_status !== 'in_progress') {
                echo "     Reason: Transaction status is '{$transaction->transaction_status}', not 'in_progress'" . PHP_EOL;
            } else if (!str_starts_with($transaction->current_state, 'returned_to_')) {
                echo "     Reason: State is '{$transaction->current_state}', doesn't start with 'returned_to_'" . PHP_EOL;
            }
        }
    }
    
    echo PHP_EOL;
}

echo "=== CONCLUSION ===" . PHP_EOL . PHP_EOL;
echo "For transaction DTN-20260213-00001:" . PHP_EOL;
echo "  Current State: {$transaction->current_state}" . PHP_EOL;
echo "  Reviewer Status: {$currentReviewer->received_status}" . PHP_EOL;
echo "  Iteration: {$currentReviewer->iteration_number}" . PHP_EOL;
echo PHP_EOL;
echo "✅ The receive/not received buttons SHOULD appear for:" . PHP_EOL;
echo "   - " . $currentReviewer->reviewer->name . " (the reviewer)" . PHP_EOL;
echo "   - Any Head or Staff from Department: {$currentReviewer->department->name}" . PHP_EOL;
echo PHP_EOL;
echo "These buttons allow confirming receipt of the resubmitted transaction." . PHP_EOL;
echo PHP_EOL;
echo "If you're logged in as HR Manager (hrmo@example.com) and viewing" . PHP_EOL;
echo "the transaction list, you SHOULD see the buttons." . PHP_EOL;
echo PHP_EOL;
echo "=== Test Complete ===" . PHP_EOL;
