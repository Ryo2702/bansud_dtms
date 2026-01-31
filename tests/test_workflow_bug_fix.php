<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\Transaction\WorkflowEngineService;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== TESTING WORKFLOW BUG FIX ===\n\n";

// Find a 2-step workflow transaction that's at step 1
$transaction = Transaction::whereHas('workflow', function($q) {
    $q->whereRaw('JSON_LENGTH(workflow_snapshot->"$.steps") = 2');
})
->where('current_workflow_step', 1)
->where('transaction_status', 'in_progress')
->with(['workflow', 'reviewers'])
->first();

if (!$transaction) {
    echo "❌ No suitable test transaction found\n";
    echo "   Need: 2-step workflow, currently at step 1, status in_progress\n";
    exit(1);
}

echo "Found Test Transaction: {$transaction->transaction_code}\n";
echo "Workflow: {$transaction->workflow->name}\n";
echo "Current Step: {$transaction->current_workflow_step} / {$transaction->total_workflow_steps}\n";
echo "Current State: {$transaction->current_state}\n\n";

// Show workflow steps
echo "=== WORKFLOW STEPS ===\n";
$steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
foreach ($steps as $index => $step) {
    $stepNum = $index + 1;
    echo "  Step {$stepNum}: {$step['department_name']} (ID: {$step['department_id']})\n";
}
echo "\n";

// Get current reviewer
$currentReviewer = $transaction->reviewers()
    ->where('status', 'pending')
    ->where('iteration_number', $transaction->revision_number ?: 1)
    ->latest('created_at')
    ->first();

if (!$currentReviewer) {
    echo "❌ No pending reviewer found!\n";
    exit(1);
}

echo "Current Reviewer:\n";
echo "  Department: {$currentReviewer->department->name}\n";
echo "  Reviewer: {$currentReviewer->reviewer->name}\n";
echo "  Status: {$currentReviewer->status}\n";
echo "  Received: {$currentReviewer->received_status}\n\n";

// Mark as received if not yet
if ($currentReviewer->received_status !== 'received') {
    echo "Marking as received...\n";
    $currentReviewer->update([
        'received_status' => 'received',
        'received_by' => $currentReviewer->reviewer_id,
        'received_at' => now(),
    ]);
}

// Now approve
echo "=== APPROVING TRANSACTION (STEP 1) ===\n";
$workflowEngine = app(WorkflowEngineService::class);

try {
    // Store initial values
    $initialStep = $transaction->current_workflow_step;
    $initialState = $transaction->current_state;

    echo "Before Approval:\n";
    echo "  Step: {$initialStep}\n";
    echo "  State: {$initialState}\n";
    echo "  Status: {$transaction->transaction_status}\n\n";

    // Update reviewer status
    $currentReviewer->update([
        'status' => 'approved',
        'reviewed_at' => now(),
    ]);

    // Execute workflow action
    $workflowEngine->executeAction(
        $transaction,
        'approve',
        $currentReviewer->reviewer,
        'Test approval for bug fix'
    );

    $transaction->refresh();

    echo "After Workflow Engine:\n";
    echo "  Step: {$transaction->current_workflow_step}\n";
    echo "  State: {$transaction->current_state}\n";
    echo "  Status: {$transaction->transaction_status}\n\n";

    // Check if this should create next reviewer
    $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
    $currentStep = $transaction->current_workflow_step;

    // BUG WAS HERE: Using >= instead of >
    $isLastStepOLD = $currentStep >= count($steps);
    $isLastStepNEW = $currentStep > count($steps) || $transaction->current_state === 'completed';

    echo "=== CHECKING LAST STEP LOGIC ===\n";
    echo "  Current Step: {$currentStep}\n";
    echo "  Total Steps: " . count($steps) . "\n";
    echo "  OLD Logic (>=): " . ($isLastStepOLD ? 'TRUE - Would skip next reviewer!' : 'FALSE - Would create next reviewer') . "\n";
    echo "  NEW Logic (>):  " . ($isLastStepNEW ? 'TRUE - Skip next reviewer' : 'FALSE - Create next reviewer') . "\n\n";

    if (!$isLastStepNEW) {
        echo "✅ Should create next reviewer for step 2\n";

        // Check if next reviewer was created
        $nextReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
            ->where('status', 'pending')
            ->where('iteration_number', $transaction->revision_number ?: 1)
            ->latest('created_at')
            ->first();

        if ($nextReviewer) {
            echo "✅ Next reviewer found!\n";
            echo "  Department: {$nextReviewer->department->name}\n";
            echo "  Reviewer: {$nextReviewer->reviewer->name}\n";
        } else {
            echo "❌ Next reviewer NOT created (this is the bug!)\n";
        }
    } else {
        echo "Transaction completed!\n";
    }

} catch (\Exception $e) {
    echo "❌ Error: {$e->getMessage()}\n";
    echo $e->getTraceAsString() . "\n";
}

echo "\n=== TEST COMPLETE ===\n";
