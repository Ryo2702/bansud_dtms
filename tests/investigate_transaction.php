<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Illuminate\Support\Facades\DB;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\TransactionLog;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== INVESTIGATING TRANSACTION ===\n\n";

$transactionCode = 'TTN-20260130-0008-D47C';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction not found: {$transactionCode}\n";
    exit(1);
}

echo "Transaction Found: {$transaction->transaction_code}\n";
echo "ID: {$transaction->id}\n\n";

echo "=== CURRENT STATE ===\n";
echo "Transaction Status: {$transaction->transaction_status}\n";
echo "Current State: {$transaction->current_state}\n";
echo "Receiving Status: {$transaction->receiving_status}\n";
echo "Current Step: {$transaction->current_workflow_step}\n";
echo "Total Steps: {$transaction->total_workflow_steps}\n";
echo "Current Department ID: {$transaction->department_id}\n";
echo "Origin Department ID: {$transaction->origin_department_id}\n";
echo "Revision Number: {$transaction->revision_number}\n\n";

echo "=== WORKFLOW SNAPSHOT ===\n";
if ($transaction->workflow_snapshot && isset($transaction->workflow_snapshot['steps'])) {
    $steps = $transaction->workflow_snapshot['steps'];
    echo "Steps in snapshot: " . count($steps) . "\n";
    foreach ($steps as $index => $step) {
        $stepNum = $index + 1;
        $actionType = $step['action_type'] ?? 'review';
        echo "  Step {$stepNum}: {$step['department_name']} (ID: {$step['department_id']}) - {$actionType}\n";
    }
} else {
    echo "  No workflow snapshot found\n";
}
echo "\n";

echo "=== ALL REVIEWERS ===\n";
$reviewers = TransactionReviewer::where('transaction_id', $transaction->id)
    ->with(['reviewer', 'department'])
    ->orderBy('created_at', 'asc')
    ->get();

foreach ($reviewers as $reviewer) {
    echo "Reviewer ID: {$reviewer->id}\n";
    echo "  Department: {$reviewer->department->name} (ID: {$reviewer->department_id})\n";
    echo "  Reviewer: {$reviewer->reviewer->name}\n";
    echo "  Status: {$reviewer->status}\n";
    echo "  Received Status: {$reviewer->received_status}\n";
    echo "  Iteration: {$reviewer->iteration_number}\n";
    echo "  Created: {$reviewer->created_at}\n";
    echo "  Reviewed At: " . ($reviewer->reviewed_at ? $reviewer->reviewed_at : 'null') . "\n";
    echo "\n";
}

echo "=== CURRENT REVIEWER ===\n";
$currentReviewer = $transaction->currentReviewer;
if ($currentReviewer) {
    echo "Found: YES\n";
    echo "  Department: {$currentReviewer->department->name}\n";
    echo "  Reviewer: {$currentReviewer->reviewer->name}\n";
    echo "  Status: {$currentReviewer->status}\n";
    echo "  Iteration: {$currentReviewer->iteration_number}\n";
} else {
    echo "Found: NO\n";
    echo "  This is the BUG - no current reviewer found!\n";
}
echo "\n";

echo "=== TRANSACTION LOGS (Last 10) ===\n";
$logs = TransactionLog::where('transaction_id', $transaction->id)
    ->orderBy('created_at', 'desc')
    ->limit(10)
    ->get();

foreach ($logs as $log) {
    echo "[{$log->created_at}] {$log->action}\n";
    echo "  From: {$log->from_state} → To: {$log->to_state}\n";
    echo "  By: " . ($log->actionBy ? $log->actionBy->name : 'System') . "\n";
    if ($log->remarks) {
        echo "  Remarks: {$log->remarks}\n";
    }
    echo "\n";
}

echo "=== DIAGNOSIS ===\n";

// Check if receiving_status is pending_receipt (which is wrong)
if ($transaction->receiving_status === 'pending_receipt') {
    echo "❌ BUG FOUND: receiving_status is 'pending_receipt' instead of 'pending'\n";
    echo "   This is likely causing the issue!\n";
}

// Check if it should be completed
$isLastStep = $transaction->current_workflow_step >= $transaction->total_workflow_steps;
if ($isLastStep && $transaction->transaction_status !== 'completed') {
    echo "⚠️  Transaction should be completed but status is: {$transaction->transaction_status}\n";
}

// Check if department is origin
if ($transaction->department_id === $transaction->origin_department_id &&
    $transaction->transaction_status === 'completed') {
    echo "✓ Transaction is at origin department and completed\n";
    echo "  Receiving status should be 'pending'\n";
    echo "  Current receiving status: {$transaction->receiving_status}\n";
}
