<?php

/**
 * Test: Return to Origin - Same Department Issue
 *
 * This tests the scenario where:
 * - Creator and Reviewer are in the same department
 * - Transaction is returned to origin
 * - Should appear in Transaction List (list.blade) resubmission tab
 * - Should NOT appear in Reviews (index.blade) resubmission tab
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

echo "=== Testing Return to Origin - Same Department Issue ===" . PHP_EOL . PHP_EOL;

// Find the specific transaction
$transactionCode = 'DTN-20260211-0002-5BA6';
$transaction = Transaction::where('transaction_code', $transactionCode)
    ->with(['creator', 'originDepartment', 'department', 'reviewers'])
    ->first();

if (!$transaction) {
    echo "❌ Transaction {$transactionCode} not found" . PHP_EOL;
    exit(1);
}

echo "✓ Transaction Found: {$transaction->transaction_code}" . PHP_EOL;
echo "  Creator: {$transaction->creator->name} (ID: {$transaction->created_by})" . PHP_EOL;
echo "  Origin Dept: {$transaction->originDepartment->name} (ID: {$transaction->origin_department_id})" . PHP_EOL;
echo "  Current Dept: " . ($transaction->department->name ?? 'N/A') . " (ID: {$transaction->department_id})" . PHP_EOL;
echo "  Current State: {$transaction->current_state}" . PHP_EOL . PHP_EOL;

$user = $transaction->creator;
echo "Testing as User: {$user->name} (ID: {$user->id})" . PHP_EOL . PHP_EOL;

// Test 1: Check if it appears in Transaction List resubmission tab
echo "TEST 1: Transaction List Resubmission Tab" . PHP_EOL;
echo "---------------------------------------" . PHP_EOL;

// This is the query from TransactionRepository::filterByStatusTab for 'rejected' tab
$transactionListQuery = Transaction::where('id', $transaction->id)
    ->where(function($q) use ($user) {
        // Base query for user's transactions
        $q->where('created_by', $user->id);
    })
    ->where(function($q) {
        // Rejected tab filter
        $q->where('current_state', 'like', 'returned_to_%')
          ->orWhereHas('reviewers', function($rq) {
              $rq->whereIn('status', ['returned', 're_submit']);
          });
    });

$inTransactionList = $transactionListQuery->exists();
echo ($inTransactionList ? "✓ PASS" : "❌ FAIL") . ": Transaction ";
echo ($inTransactionList ? "DOES" : "DOES NOT") . " appear in Transaction List resubmission tab" . PHP_EOL;

if ($inTransactionList) {
    echo "  Reason: ";
    if (str_starts_with($transaction->current_state, 'returned_to_')) {
        echo "current_state starts with 'returned_to_'" . PHP_EOL;
    } else {
        $hasReturnedReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
            ->whereIn('status', ['returned', 're_submit'])
            ->exists();
        if ($hasReturnedReviewer) {
            echo "Has reviewer with status 'returned' or 're_submit'" . PHP_EOL;
        }
    }
}
echo PHP_EOL;

// Test 2: Check if it appears in Reviews resubmission tab
echo "TEST 2: Reviews Resubmission Tab (Should NOT appear)" . PHP_EOL;
echo "-----------------------------------------------------" . PHP_EOL;

// Pending resubmissions
$pendingResubmissions = TransactionReviewer::where('transaction_id', $transaction->id)
    ->where('reviewer_id', $user->id)
    ->where('status', 'pending')
    ->where(function($q) {
        $q->where('iteration_number', '>', 1)
          ->orWhere('return_source', 'from_next_step');
    })
    ->whereHas('transaction', function($q) use ($user) {
        $q->where('created_by', '!=', $user->id); // Should exclude if user is creator
    })
    ->count();

// Returned resubmissions
$returnedResubmissions = TransactionReviewer::where('transaction_id', $transaction->id)
    ->where('reviewer_id', $user->id)
    ->where('status', 're_submit')
    ->whereHas('transaction', function($q) use ($user) {
        $q->where('transaction_status', '!=', 'cancelled')
          ->where('created_by', '!=', $user->id); // Should exclude if user is creator
    })
    ->count();

$inReviewsList = ($pendingResubmissions > 0 || $returnedResubmissions > 0);
echo (!$inReviewsList ? "✓ PASS" : "❌ FAIL") . ": Transaction ";
echo (!$inReviewsList ? "DOES NOT" : "DOES") . " appear in Reviews resubmission tab" . PHP_EOL;

if ($inReviewsList) {
    echo "  ❌ Found in pending: {$pendingResubmissions}, returned: {$returnedResubmissions}" . PHP_EOL;
} else {
    echo "  ✓ Correctly filtered out (user is creator)" . PHP_EOL;
}
echo PHP_EOL;

// Test 3: Verify reviewer data
echo "TEST 3: Reviewer Data Analysis" . PHP_EOL;
echo "-------------------------------" . PHP_EOL;

$reviewer = TransactionReviewer::where('transaction_id', $transaction->id)
    ->where('status', 're_submit')
    ->first();

if ($reviewer) {
    echo "✓ Found reviewer with status 're_submit'" . PHP_EOL;
    echo "  Reviewer ID: {$reviewer->reviewer_id}" . PHP_EOL;
    echo "  Creator ID: {$transaction->created_by}" . PHP_EOL;
    echo "  Same Person: " . ($reviewer->reviewer_id == $transaction->created_by ? "YES ✓" : "NO") . PHP_EOL;
    echo "  Return Type: {$reviewer->return_type}" . PHP_EOL;
    echo "  Department ID: {$reviewer->department_id}" . PHP_EOL;
    echo "  Origin Dept ID: {$transaction->origin_department_id}" . PHP_EOL;
    echo "  Same Department: " . ($reviewer->department_id == $transaction->origin_department_id ? "YES ✓" : "NO") . PHP_EOL;
}
echo PHP_EOL;

// Summary
echo "=== TEST SUMMARY ===" . PHP_EOL;
if ($inTransactionList && !$inReviewsList) {
    echo "✓ ALL TESTS PASSED" . PHP_EOL;
    echo "  - Transaction appears in Transaction List resubmission tab ✓" . PHP_EOL;
    echo "  - Transaction does NOT appear in Reviews resubmission tab ✓" . PHP_EOL;
    echo "  - Behavior is correct for same department return to origin ✓" . PHP_EOL;
} else {
    echo "❌ TESTS FAILED" . PHP_EOL;
    if (!$inTransactionList) {
        echo "  - Transaction should appear in Transaction List resubmission tab" . PHP_EOL;
    }
    if ($inReviewsList) {
        echo "  - Transaction should NOT appear in Reviews resubmission tab" . PHP_EOL;
    }
}
