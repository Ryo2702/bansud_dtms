<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Fixed Return to Origin Functionality\n";
echo "============================================\n\n";

$transactionCode = 'DTN-20260213-00001';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction not found.\n";
    exit(1);
}

echo "✓ Found Transaction: {$transaction->transaction_code}\n";
echo "  Current State: {$transaction->current_state}\n";
echo "  Current Step: {$transaction->current_workflow_step}\n";
echo "  Department ID: {$transaction->department_id}\n";
echo "  Origin Department ID: {$transaction->origin_department_id}\n\n";

// Check if there's already a pending reviewer at origin
$existingOriginReviewer = $transaction->reviewers()
    ->where('status', 'pending')
    ->where('department_id', $transaction->origin_department_id)
    ->first();

if ($existingOriginReviewer) {
    echo "✓ Found existing pending reviewer at origin:\n";
    echo "  Reviewer: {$existingOriginReviewer->reviewer->name}\n";
    echo "  Department: {$existingOriginReviewer->department->name}\n";
    echo "  Status: {$existingOriginReviewer->status}\n";
    echo "  Received Status: {$existingOriginReviewer->received_status}\n";
    echo "  Revision: {$existingOriginReviewer->revision_number}\n";
    echo "\n✅ Return to origin has created a reviewer successfully!\n";
    exit(0);
}

// If no pending reviewer, there might be an issue
// Let's check what we need to create one manually for testing
echo "⚠️  No pending reviewer at origin found.\n";
echo "Let's check the workflow configuration...\n\n";

$steps = $transaction->workflow_snapshot['steps'] ?? ($transaction->workflow ? $transaction->workflow->getWorkflowSteps() : []);
if (empty($steps)) {
    echo "❌ No workflow steps found.\n";
    exit(1);
}

$firstStep = $steps[0];
echo "First Step Configuration:\n";
echo "  Department ID: {$firstStep['department_id']}\n";
echo "  Action Type: " . ($firstStep['action_type'] ?? 'review') . "\n";
echo "  Selection Criteria: " . ($firstStep['selection_criteria'] ?? 'department_head') . "\n";
echo "  Expected Minutes: " . ($firstStep['expected_processing_minutes'] ?? 30) . "\n\n";

$originDept = \App\Models\Department::find($transaction->origin_department_id);
if ($originDept) {
    echo "Origin Department: {$originDept->name}\n";
    if ($originDept->head) {
        echo "  Head: {$originDept->head->name}\n";
    } else {
        echo "  ⚠️  No department head assigned!\n";
    }
}

echo "\nNeed to create a new reviewer for origin department.\n";
echo "You can now try returning to origin from the UI.\n";
