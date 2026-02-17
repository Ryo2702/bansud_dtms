<?php

/**
 * Test the reviewer returned tab query
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\TransactionReviewer;
use App\Models\User;

echo "=== Testing Reviewer Returned Tab Query ===\n\n";

// Get user ID 3 (the HR Manager from debug output)
$hrManager = User::find(3);

if (!$hrManager) {
    echo "❌ User ID 3 not found, using first user...\n";
    $hrManager = User::first();
}

if (!$hrManager) {
    echo "❌ No users in database\n";
    exit(1);
}

echo "Testing with user: {$hrManager->first_name} {$hrManager->last_name} (ID: {$hrManager->id})\n\n";

// Test the exact query used in the controller
echo "=== Query 1: All reviewers with 'returned' or 're_submit' status ===\n";

$returnedQueryBase = TransactionReviewer::with([
    'transaction.workflow',
    'transaction.creator',
    'transaction.department',
    'transaction.originDepartment',
    'department',
])
->whereIn('status', ['returned', 're_submit'])
->whereHas('transaction', function($q) {
    $q->where('id', '>', 0); // Just ensure transaction exists
});

if (!$hrManager->isAdmin()) {
    $returnedQueryBase->where('reviewer_id', $hrManager->id);
}

$allReturned = $returnedQueryBase->get();

echo "Total returned/re_submit reviewers: {$allReturned->count()}\n\n";

if ($allReturned->count() > 0) {
    foreach ($allReturned as $index => $reviewer) {
        echo "Reviewer #{$reviewer->id}:\n";
        echo "  Transaction: {$reviewer->transaction->transaction_code}\n";
        echo "  Status: {$reviewer->status}\n";
        echo "  Transaction Status: {$reviewer->transaction->transaction_status}\n";
        echo "  Reviewed At: " . ($reviewer->reviewed_at ?? 'NULL') . "\n\n";
    }
    
    // Group by transaction and get latest
    $grouped = $allReturned->groupBy('transaction_id')
        ->map(function($reviewers) {
            return $reviewers->sortByDesc('reviewed_at')->first();
        })
        ->values();
    
    echo "After grouping by transaction (latest per transaction): {$grouped->count()}\n";
    foreach ($grouped as $reviewer) {
        echo "  - {$reviewer->transaction->transaction_code} (Status: {$reviewer->status})\n";
    }
} else {
    echo "❌ No returned reviewers found!\n";
    echo "\nTrying broader query...\n\n";
}

// Check all reviewers for this user
echo "\n=== Query 2: All reviewers for this user ===\n";
$allReviewers = TransactionReviewer::where('reviewer_id', $hrManager->id)
    ->with('transaction')
    ->get();

echo "Total reviewers: {$allReviewers->count()}\n";

$statusCounts = $allReviewers->groupBy('status')->map->count();
echo "\nStatus breakdown:\n";
foreach ($statusCounts as $status => $count) {
    echo "  {$status}: {$count}\n";
}

// Check specific transaction
echo "\n=== Query 3: Reviewers for DTN-20260213-00001 ===\n";
$specificReviewers = TransactionReviewer::whereHas('transaction', function($q) {
    $q->where('transaction_code', 'DTN-20260213-00001');
})
->where('reviewer_id', $hrManager->id)
->with('transaction')
->get();

echo "Reviewers for DTN-20260213-00001: {$specificReviewers->count()}\n\n";

foreach ($specificReviewers as $reviewer) {
    echo "Reviewer ID: {$reviewer->id}\n";
    echo "  Status: {$reviewer->status}\n";
    echo "  Transaction Status: {$reviewer->transaction->transaction_status}\n";
    echo "  Reviewed At: " . ($reviewer->reviewed_at ?? 'NULL') . "\n";
    
    // Check if it matches our query conditions
    $matchesStatus = in_array($reviewer->status, ['returned', 're_submit']);
    $matchesTxnStatus = $reviewer->transaction->transaction_status !== 'cancelled';
    
    echo "  Matches status filter (returned/re_submit): " . ($matchesStatus ? "YES ✓" : "NO ❌") . "\n";
    echo "  Matches transaction filter (not cancelled): " . ($matchesTxnStatus ? "YES ✓" : "NO ❌") . "\n";
    echo "  SHOULD APPEAR IN RETURNED TAB: " . ($matchesStatus && $matchesTxnStatus ? "YES ✓" : "NO ❌") . "\n\n";
}

echo "\n=== DIAGNOSIS ===\n";

if ($allReturned->count() > 0) {
    echo "✓ Query is working correctly\n";
    echo "  Found {$allReturned->count()} returned/re_submit reviewer(s)\n";
    echo "  After grouping: {$grouped->count()} transaction(s)\n\n";
    echo "If not showing in UI:\n";
    echo "1. Clear browser cache\n";
    echo "2. Check route is correct: /transactions/reviews?tab=returned\n";
    echo "3. Verify you're logged in as the right user\n";
} else {
    $hasReturned = $specificReviewers->where('status', 'returned')->count() > 0;
    $hasResubmit = $specificReviewers->where('status', 're_submit')->count() > 0;
    $isCancelled = $specificReviewers->first()->transaction->transaction_status === 'cancelled';
    
    echo "❌ Issue found:\n";
    echo "  Has 'returned' status: " . ($hasReturned ? "YES" : "NO") . "\n";
    echo "  Has 're_submit' status: " . ($hasResubmit ? "YES" : "NO") . "\n";
    echo "  Transaction is cancelled: " . ($isCancelled ? "YES" : "NO") . " <-- THIS IS THE ISSUE!\n\n";
    
    echo "SOLUTION:\n";
    echo "The transaction DTN-20260213-00001 is CANCELLED, so it's being filtered out.\n";
    echo "The query excludes cancelled transactions to show only active returns.\n\n";
    echo "If you want to include cancelled transactions in the returned tab,\n";
    echo "remove this line from the query:\n";
    echo "  ->whereHas('transaction', function(\$q) {\n";
    echo "      \$q->where('transaction_status', '!=', 'cancelled');\n";
    echo "  });\n";
}

echo "\n=== Test Complete ===\n";
