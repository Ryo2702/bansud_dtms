<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Checking Transaction Reviewers\n";
echo "==============================\n\n";

// Find the transaction
$transactionCode = 'DTN-20260213-00001';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction {$transactionCode} not found.\n";
    exit(1);
}

echo "Transaction: {$transaction->transaction_code}\n";
echo "Current State: {$transaction->current_state}\n";
echo "Current Step: {$transaction->current_workflow_step} / {$transaction->total_workflow_steps}\n";
echo "Department ID: {$transaction->department_id}\n";
echo "Origin Department ID: {$transaction->origin_department_id}\n\n";

// Get all reviewers
$reviewers = $transaction->reviewers()
    ->with(['reviewer', 'department'])
    ->orderBy('created_at', 'desc')
    ->get();

echo "All Reviewers (" . $reviewers->count() . " total):\n";
echo str_repeat("-", 100) . "\n";
foreach ($reviewers as $rev) {
    echo "ID: {$rev->id}\n";
    echo "  Reviewer: {$rev->reviewer->name}\n";
    echo "  Department: {$rev->department->name} (ID: {$rev->department_id})\n";
    echo "  Status: {$rev->status}\n";
    echo "  Received Status: {$rev->received_status}\n";
    echo "  Revision: {$rev->revision_number}\n";
    echo "  Iteration: {$rev->iteration_number}\n";
    echo "  Created: {$rev->created_at}\n";
    echo "  Reviewed: " . ($rev->reviewed_at ?? 'N/A') . "\n";
    echo str_repeat("-", 100) . "\n";
}

// Get current reviewer using the method from the model
$currentReviewer = $transaction->currentReviewer;
if ($currentReviewer) {
    echo "\nCurrent Reviewer (via relationship):\n";
    echo "  ID: {$currentReviewer->id}\n";
    echo "  Reviewer: {$currentReviewer->reviewer->name}\n";
    echo "  Status: {$currentReviewer->status}\n";
    echo "  Received: {$currentReviewer->received_status}\n";
} else {
    echo "\n❌ No current reviewer found via relationship!\n";
}

// Try to find pending reviewers
$pendingReviewers = $transaction->reviewers()
    ->where('status', 'pending')
    ->get();

echo "\nPending Reviewers: " . $pendingReviewers->count() . "\n";
foreach ($pendingReviewers as $pr) {
    echo "  - {$pr->reviewer->name} ({$pr->department->name})\n";
}

// Try to find received but not reviewed
$receivedReviewers = $transaction->reviewers()
    ->where('received_status', 'received')
    ->where('status', 'pending')
    ->get();

echo "\nReceived but Pending: " . $receivedReviewers->count() . "\n";
foreach ($receivedReviewers as $rr) {
    echo "  - {$rr->reviewer->name} ({$rr->department->name})\n";
}
