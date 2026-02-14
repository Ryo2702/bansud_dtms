<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Actions\TransactionReview\ReturnTransactionAction;

echo "\n=== Test Return Transaction with Revision Number ===\n\n";

// Find a transaction that has multiple approved reviewers
$transaction = Transaction::whereHas('reviewers', function($query) {
    $query->where('status', 'approved');
}, '>=', 2)
    ->with('reviewers')
    ->first();

if (!$transaction) {
    echo "❌ No suitable transaction found (need at least 2 approved reviewers)\n";
    exit(1);
}

echo "Transaction: {$transaction->transaction_code}\n";
echo "Current State: {$transaction->current_state}\n";
echo "Current Step: {$transaction->current_workflow_step} / {$transaction->total_workflow_steps}\n\n";

// Get reviewers
$reviewers = $transaction->reviewers()
    ->with(['reviewer', 'department'])
    ->orderBy('created_at')
    ->get();

echo "=== Reviewers ===\n";
foreach ($reviewers as $idx => $rev) {
    echo sprintf(
        "%d. %s (%s) - Status: %s, Rev: #%d, Selection: %s\n",
        $idx + 1,
        $rev->reviewer->name ?? 'N/A',
        $rev->department->name ?? 'N/A',
        $rev->status,
        $rev->revision_number,
        $rev->selection_type ?? 'N/A'
    );
}
echo "\n";

// Get the current pending reviewer
$currentReviewer = $reviewers->where('status', 'pending')->first();

if (!$currentReviewer) {
    echo "❌ No pending reviewer found\n";
    exit(1);
}

echo "Current Reviewer: {$currentReviewer->reviewer->name} ({$currentReviewer->department->name})\n";
echo "Current Revision: #{$currentReviewer->revision_number}\n\n";

// Get available reviewers to return to (approved, with lower revision number)
$availableReviewers = $reviewers
    ->where('status', 'approved')
    ->where('revision_number', '<', $currentReviewer->revision_number);

if ($availableReviewers->isEmpty()) {
    echo "❌ No available reviewers to return to (need approved reviewers with lower revision numbers)\n";
    exit(1);
}

echo "=== Available Reviewers to Return To ===\n";
foreach ($availableReviewers as $idx => $rev) {
    echo sprintf(
        "%d. %s (%s) - Rev: #%d\n",
        $idx + 1,
        $rev->reviewer->name ?? 'N/A',
        $rev->department->name ?? 'N/A',
        $rev->revision_number
    );
}
echo "\n";

// Select the first available reviewer to return to
$targetReviewer = $availableReviewers->first();

echo "Selected Target: {$targetReviewer->reviewer->name} ({$targetReviewer->department->name}) - Rev: #{$targetReviewer->revision_number}\n\n";

// Mark current reviewer as received (required for return action)
if ($currentReviewer->received_status !== 'received') {
    echo "Marking current reviewer as received...\n";
    $currentReviewer->update([
        'received_status' => 'received',
        'received_by' => $currentReviewer->reviewer_id,
        'received_at' => now(),
        'started_processing_at' => now(),
    ]);
    echo "✓ Marked as received\n\n";
}

// Execute the return action
echo "=== Executing Return Transaction Action ===\n";

$returnAction = app(ReturnTransactionAction::class);
$currentUser = $currentReviewer->reviewer;

$data = [
    'return_target_reviewer_id' => $targetReviewer->id,
    'return_reason' => 'Test return - verifying revision number tracking',
    'return_reason_category' => 'other',
];

try {
    $returnAction->execute($currentReviewer, $currentUser, $data);
    echo "✓ Return action executed successfully\n\n";
} catch (\Exception $e) {
    echo "❌ Failed: {$e->getMessage()}\n";
    exit(1);
}

// Refresh and check results
$transaction->refresh();
$currentReviewer->refresh();

echo "=== Results ===\n";
echo "Transaction State: {$transaction->current_state}\n";
echo "Transaction Step: {$transaction->current_workflow_step}\n";
echo "Current Department: {$transaction->department->name}\n\n";

echo "Original Reviewer Status: {$currentReviewer->status}\n";
echo "Original Reviewer Return Type: {$currentReviewer->return_type}\n\n";

// Get the new reviewer
$newReviewer = $transaction->reviewers()
    ->where('status', 'pending')
    ->latest('id')
    ->first();

if ($newReviewer) {
    echo "=== New Reviewer Created ===\n";
    echo "Reviewer: {$newReviewer->reviewer->name}\n";
    echo "Department: {$newReviewer->department->name}\n";
    echo "Status: {$newReviewer->status}\n";
    echo "Revision Number: #{$newReviewer->revision_number}\n";
    echo "Selection Type: {$newReviewer->selection_type}\n";
    echo "Return Source: {$newReviewer->return_source}\n";
    echo "Previous Reviewer ID: {$newReviewer->previous_reviewer_id}\n\n";
    
    // Validate revision number
    if ($newReviewer->revision_number === $currentReviewer->revision_number + 1) {
        echo "✓ Revision number correctly incremented\n";
    } else {
        echo "❌ Revision number issue: Expected " . ($currentReviewer->revision_number + 1) . ", got {$newReviewer->revision_number}\n";
    }
    
    // Validate selection type
    if ($newReviewer->selection_type) {
        echo "✓ Selection type set: {$newReviewer->selection_type}\n";
    } else {
        echo "❌ Selection type not set\n";
    }
} else {
    echo "❌ No new reviewer created\n";
}

echo "\n=== Test Complete ===\n";
