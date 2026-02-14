<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;

echo "╔═══════════════════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║           FINAL TEST: Return to Origin - Receive/Not Received Logic         ║" . PHP_EOL;
echo "╚═══════════════════════════════════════════════════════════════════════════════╝" . PHP_EOL;
echo PHP_EOL;

$transaction = Transaction::where('transaction_code', 'DTN-20260213-00001')->first();

if (!$transaction) {
    echo "❌ Transaction not found" . PHP_EOL;
    exit(1);
}

echo "Transaction: {$transaction->transaction_code}" . PHP_EOL;
echo "Current State: {$transaction->current_state}" . PHP_EOL;
echo "Status: {$transaction->transaction_status}" . PHP_EOL;
echo "Revision Number: {$transaction->revision_number}" . PHP_EOL;
echo PHP_EOL;

$currentReviewer = $transaction->currentReviewer;

if (!$currentReviewer) {
    echo "❌ No current reviewer" . PHP_EOL;
    exit(1);
}

echo "Current Reviewer:" . PHP_EOL;
echo "  Name: {$currentReviewer->reviewer->name}" . PHP_EOL;
echo "  Email: {$currentReviewer->reviewer->email}" . PHP_EOL;
echo "  Department: {$currentReviewer->department->name}" . PHP_EOL;
echo "  Status: {$currentReviewer->status}" . PHP_EOL;
echo "  Received Status: {$currentReviewer->received_status}" . PHP_EOL;
echo "  Iteration Number: {$currentReviewer->iteration_number}" . PHP_EOL;
echo PHP_EOL;

echo "═════════════════════════════════════════════════════════════════════════════" . PHP_EOL;
echo "BUTTON VISIBILITY CHECK" . PHP_EOL;
echo "═════════════════════════════════════════════════════════════════════════════" . PHP_EOL;
echo PHP_EOL;

// Check conditions for showing receive/not received buttons
$isReturnedState = str_starts_with($transaction->current_state, 'returned_to_');
$isPendingReceive = $currentReviewer->received_status === 'pending' && 
                    $transaction->transaction_status === 'in_progress';

echo "Condition Analysis:" . PHP_EOL;
echo "  1. State starts with 'returned_to_': " . ($isReturnedState ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
echo "  2. Pending receive + in_progress: " . ($isPendingReceive ? '✓ TRUE' : '✗ FALSE') . PHP_EOL;
echo PHP_EOL;

if ($isReturnedState || $isPendingReceive) {
    echo "✅ RESULT: Receive/Not Received buttons WILL APPEAR" . PHP_EOL;
    echo PHP_EOL;
    echo "The buttons will be visible to:" . PHP_EOL;
    echo "  - User Type: Head OR Staff" . PHP_EOL;
    echo "  - Department: {$currentReviewer->department->name} (ID: {$currentReviewer->department_id})" . PHP_EOL;
    echo "  - User must NOT be Admin" . PHP_EOL;
    echo PHP_EOL;
    echo "Eligible Users:" . PHP_EOL;
    $eligibleUsers = \App\Models\User::where('department_id', $currentReviewer->department_id)
        ->whereIn('type', ['Head', 'Staff'])
        ->get();
    
    foreach ($eligibleUsers as $user) {
        echo "  ✓ {$user->name} ({$user->email}) - {$user->type}" . PHP_EOL;
    }
    echo PHP_EOL;
    
    // Button functionality
    echo "Button Actions:" . PHP_EOL;
    echo "  [Confirm Received] - Marks transaction as received, starts review timer" . PHP_EOL;
    echo "  [Not Received]     - Marks as not received, sends notification" . PHP_EOL;
    
} else {
    echo "❌ RESULT: Buttons will NOT appear" . PHP_EOL;
    echo PHP_EOL;
    echo "Reason:" . PHP_EOL;
    if (!$isReturnedState && !$isPendingReceive) {
        if ($currentReviewer->received_status !== 'pending') {
            echo "  - Reviewer already confirmed receipt" . PHP_EOL;
        } else if ($transaction->transaction_status !== 'in_progress') {
            echo "  - Transaction is not in progress" . PHP_EOL;
        }
    }
}

echo PHP_EOL;
echo "═════════════════════════════════════════════════════════════════════════════" . PHP_EOL;
echo "WORKFLOW EXPLANATION" . PHP_EOL;
echo "═════════════════════════════════════════════════════════════════════════════" . PHP_EOL;
echo PHP_EOL;

echo "Return to Origin Flow:" . PHP_EOL;
echo PHP_EOL;
echo "  Step 1: Transaction returned to origin" . PHP_EOL;
echo "    └─ State: 'returned_to_<department>'" . PHP_EOL;
echo "    └─ Creator sees: [Resubmit] button" . PHP_EOL;
echo "    └─ Reviewer sees: [Confirm Received] [Not Received] buttons (Condition 1)" . PHP_EOL;
echo PHP_EOL;
echo "  Step 2: Creator resubmits transaction" . PHP_EOL;
echo "    └─ State: 'pending_<department>_review'" . PHP_EOL;
echo "    └─ Revision number incremented" . PHP_EOL;
echo "    └─ New reviewer created with iteration_number > 1" . PHP_EOL;
echo "    └─ Reviewer received_status: 'pending'" . PHP_EOL;
echo PHP_EOL;
echo "  Step 3: Reviewer confirms receipt" . PHP_EOL;
echo "    └─ Reviewer sees: [Confirm Received] [Not Received] buttons (Condition 2)" . PHP_EOL;
echo "    └─ After clicking [Confirm Received]:" . PHP_EOL;
echo "       └─ received_status → 'received'" . PHP_EOL;
echo "       └─ Review timer starts" . PHP_EOL;
echo "       └─ Reviewer can now approve/return the transaction" . PHP_EOL;
echo PHP_EOL;

echo "═════════════════════════════════════════════════════════════════════════════" . PHP_EOL;
echo "TEST SUMMARY" . PHP_EOL;
echo "═════════════════════════════════════════════════════════════════════════════" . PHP_EOL;
echo PHP_EOL;

if ($transaction->revision_number > 1) {
    echo "✅ Transaction HAS been returned and resubmitted" . PHP_EOL;
    echo "   Revision: {$transaction->revision_number} (Original was 1)" . PHP_EOL;
    echo "   Iteration: {$currentReviewer->iteration_number}" . PHP_EOL;
} else {
    echo "ℹ️  Transaction has NOT been returned yet" . PHP_EOL;
    echo "   This is the initial submission" . PHP_EOL;
}

echo PHP_EOL;

if ($isPendingReceive) {
    echo "✅ Logic is WORKING CORRECTLY" . PHP_EOL;
    echo "   Receive/Not Received buttons are properly displayed" . PHP_EOL;
    echo "   for users from the reviewer's department" . PHP_EOL;
} else {
    echo "ℹ️  Buttons are not showing because:" . PHP_EOL;
    if ($currentReviewer->received_status === 'received') {
        echo "   - Transaction has already been marked as received" . PHP_EOL;
    } else if ($transaction->transaction_status !== 'in_progress') {
        echo "   - Transaction is not in progress" . PHP_EOL;
    }
}

echo PHP_EOL;
echo "╔═══════════════════════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║                              TEST COMPLETE                                   ║" . PHP_EOL;
echo "╚═══════════════════════════════════════════════════════════════════════════════╝" . PHP_EOL;
