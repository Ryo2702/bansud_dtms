<?php

/**
 * Debug script to investigate specific transaction DTN-20260213-00001
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Repositories\TransactionRepository;

echo "=== Debugging Transaction DTN-20260213-00001 ===\n\n";

$transactionCode = 'DTN-20260213-00001';

// Find the transaction
$transaction = Transaction::where('transaction_code', $transactionCode)
    ->with(['reviewers', 'creator', 'department', 'originDepartment'])
    ->first();

if (!$transaction) {
    echo "❌ Transaction {$transactionCode} not found!\n";
    exit(1);
}

echo "✓ Transaction found: {$transaction->transaction_code}\n";
echo "  ID: {$transaction->id}\n";
echo "  Current State: " . ($transaction->current_state ?? 'NULL') . "\n";
echo "  Transaction Status: {$transaction->transaction_status}\n";
echo "  Created By: " . ($transaction->creator->name ?? 'N/A') . " (ID: {$transaction->created_by})\n";
echo "  Department: " . ($transaction->department->name ?? 'N/A') . "\n";
echo "  Origin Department: " . ($transaction->originDepartment->name ?? 'N/A') . "\n";
echo "\n";

// Check if current_state matches returned pattern
$isReturned = str_starts_with($transaction->current_state ?? '', 'returned_to_');
echo "Is Returned (current_state like 'returned_to_%'): " . ($isReturned ? "YES ✓" : "NO ❌") . "\n\n";

// Check reviewers
echo "=== Transaction Reviewers ===\n";
$reviewers = TransactionReviewer::where('transaction_id', $transaction->id)
    ->with(['reviewer', 'department'])
    ->orderBy('created_at', 'desc')
    ->get();

if ($reviewers->count() > 0) {
    foreach ($reviewers as $index => $reviewer) {
        echo "\nReviewer #" . ($index + 1) . ":\n";
        echo "  Reviewer: " . ($reviewer->reviewer->name ?? 'N/A') . " (ID: {$reviewer->reviewer_id})\n";
        echo "  Department: " . ($reviewer->department->name ?? 'N/A') . "\n";
        echo "  Status: {$reviewer->status}\n";
        echo "  Received Status: {$reviewer->received_status}\n";
        echo "  Step: {$reviewer->step}\n";
        echo "  Iteration: {$reviewer->iteration_number}\n";
        echo "  Return Source: " . ($reviewer->return_source ?? 'NULL') . "\n";
        echo "  Created At: {$reviewer->created_at}\n";
        if ($reviewer->reviewed_at) {
            echo "  Reviewed At: {$reviewer->reviewed_at}\n";
        }
    }
} else {
    echo "No reviewers found for this transaction.\n";
}

echo "\n\n=== Testing Queries ===\n\n";

// Test with the creator
$creator = $transaction->creator;
if ($creator) {
    echo "Testing with creator: {$creator->name}\n\n";
    
    $repository = new TransactionRepository();
    
    // Test 1: Check if it appears in base query
    echo "Test 1: Base query for created transactions\n";
    $baseQuery = $repository->getBaseQueryForUser($creator, 'created');
    $inBase = $baseQuery->where('id', $transaction->id)->exists();
    echo "  Transaction in base query: " . ($inBase ? "YES ✓" : "NO ❌") . "\n\n";
    
    // Test 2: Check returned filter
    echo "Test 2: Returned tab filter\n";
    $returnedQuery = $repository->getBaseQueryForUser($creator, 'created');
    $returnedQuery = $repository->filterByStatusTab($returnedQuery, 'returned');
    $inReturned = $returnedQuery->where('id', $transaction->id)->exists();
    echo "  Transaction in returned filter: " . ($inReturned ? "YES ✓" : "NO ❌") . "\n\n";
    
    // Test 3: Check statistics
    echo "Test 3: Statistics\n";
    $stats = $repository->getStatistics($creator, 'created');
    echo "  Returned count: {$stats['returned']}\n";
    echo "  Rejected count: {$stats['rejected']}\n\n";
    
    // Test 4: Raw query to check for returned_to_ pattern
    echo "Test 4: Raw query for returned_to_ pattern\n";
    $rawCount = Transaction::where('created_by', $creator->id)
        ->where('current_state', 'like', 'returned_to_%')
        ->count();
    echo "  Transactions with returned_to_% pattern: {$rawCount}\n\n";
}

// Test reviewer queries
echo "\n=== Testing Reviewer Queries ===\n\n";

if ($reviewers->count() > 0) {
    foreach ($reviewers as $reviewer) {
        if ($reviewer->reviewer) {
            echo "Testing with reviewer: {$reviewer->reviewer->name} (Status: {$reviewer->status})\n";
            
            // Check if this reviewer would see it in their returned tab
            $reviewerReturnedQuery = TransactionReviewer::where('reviewer_id', $reviewer->reviewer_id)
                ->whereHas('transaction', function($q) {
                    $q->where('current_state', 'like', 'returned_to_%');
                })
                ->where('id', $reviewer->id)
                ->exists();
            
            echo "  Would appear in reviewer's returned tab: " . ($reviewerReturnedQuery ? "YES ✓" : "NO ❌") . "\n";
            echo "  Reason: Transaction current_state = " . ($transaction->current_state ?? 'NULL') . "\n\n";
        }
    }
}

// Provide diagnosis
echo "\n=== DIAGNOSIS ===\n";

if (!$isReturned) {
    echo "❌ ISSUE FOUND: Transaction current_state does NOT match 'returned_to_%' pattern\n";
    echo "   Current state: " . ($transaction->current_state ?? 'NULL') . "\n";
    echo "   Expected pattern: returned_to_<department_name>\n\n";
    
    echo "POSSIBLE CAUSES:\n";
    echo "1. Transaction was not actually returned (just rejected/resubmitted)\n";
    echo "2. Transaction state was updated to something else after being returned\n";
    echo "3. The return action did not properly set the current_state\n\n";
    
    echo "SOLUTION:\n";
    echo "- Check transaction reviewers with status 'returned' or 're_submit'\n";
    echo "- Verify the workflow engine properly sets returned_to_<dept> state\n";
    echo "- The 'returned' tab shows transactions with current_state like 'returned_to_%'\n";
    echo "- The 'rejected' tab might be more appropriate for this transaction\n";
} else {
    echo "✓ Transaction should appear in returned tab\n";
    echo "  Current state matches pattern: {$transaction->current_state}\n\n";
    
    echo "If not appearing, check:\n";
    echo "1. User permissions (transaction created_by must match current user)\n";
    echo "2. Transaction status filters (might be excluded by other conditions)\n";
    echo "3. Browser cache (clear and refresh)\n";
}

echo "\n=== Debug Complete ===\n";
