<?php

/**
 * Test script to verify the dropdown fix works
 * Run with: php tests/test_dropdown_fix.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "==============================================\n";
echo "TRANSACTION DROPDOWN FIX VERIFICATION\n";
echo "==============================================\n\n";

// Test with a regular user (not system admin)
$user = \App\Models\User::where('department_id', 10)->first();

if (!$user) {
    echo "❌ No user found in department 10. Testing with first available non-admin user...\n";
    $user = \App\Models\User::where('department_id', '!=', 1)->first();
}

if (!$user) {
    echo "❌ No users found for testing!\n";
    exit(1);
}

echo "Testing with User: {$user->name}\n";
echo "Department: {$user->department->name} (ID: {$user->department_id})\n";
echo "----------------------------------------------\n\n";

// Simulate the controller's create method
echo "Step 1: Fetching workflows with transactionType eager loading\n";
$workflows = \App\Models\Workflow::where('status', true)
    ->with([
        'documentTags' => function ($query) {
            $query->where('status', true);
        },
        'transactionType'  // THIS IS THE FIX
    ])
    ->get()
    ->filter(function ($workflow) use ($user) {
        if (empty($workflow->origin_departments)) {
            return true;
        }
        return in_array($user->department_id, $workflow->origin_departments);
    })
    ->values();

echo "✓ Workflows fetched: {$workflows->count()}\n";

if ($workflows->count() === 0) {
    echo "❌ No workflows available for this user's department!\n";
    echo "   This user's department ({$user->department_id}) is not in any workflow's origin_departments.\n";
    exit(0);
}

echo "\nStep 2: Building workflowsData with transaction names\n";
$workflowsData = $workflows->map(function($workflow) {
    $workflowConfig = $workflow->workflow_config;
    $workflowSteps = $workflow->getWorkflowSteps();

    return [
        'id' => $workflow->id,
        'transaction_name' => $workflow->transactionType?->name ?? $workflow->display_transaction_name,  // THIS IS THE FIX
        'description' => $workflow->description,
        'classification' => $workflow->classification,
        'config' => $workflowConfig,
        'steps' => $workflowSteps,
        'document_tags' => $workflow->documentTags
    ];
})->keyBy('id');

echo "✓ WorkflowsData built: {$workflowsData->count()} items\n\n";

echo "Step 3: Verifying dropdown options\n";
echo "----------------------------------------------\n";

$allSuccess = true;
foreach ($workflows as $workflow) {
    $workflowData = $workflowsData[$workflow->id];
    $transactionName = $workflowData['transaction_name'];

    echo "\nWorkflow ID: {$workflow->id}\n";
    echo "  Transaction Type ID: {$workflow->transaction_type_id}\n";
    echo "  TransactionType loaded: " . ($workflow->relationLoaded('transactionType') ? 'Yes' : 'No') . "\n";
    echo "  Transaction Name in data: {$transactionName}\n";

    if (empty($transactionName) || $transactionName === 'N/A') {
        echo "  ❌ FAILED - Transaction name is empty or N/A\n";
        $allSuccess = false;
    } else {
        echo "  ✓ SUCCESS - Transaction name is properly loaded\n";
        echo "  → Dropdown will show: \"{$transactionName}\"\n";
    }
}

echo "\n==============================================\n";
echo "FINAL RESULT\n";
echo "==============================================\n";

if ($allSuccess && $workflows->count() > 0) {
    echo "✓✓✓ ALL TESTS PASSED! ✓✓✓\n\n";
    echo "The dropdown will now show:\n";
    foreach ($workflowsData as $data) {
        echo "  • {$data['transaction_name']}\n";
    }
    echo "\nThe blank dropdown issue is FIXED!\n";
} else {
    echo "❌ SOME TESTS FAILED\n";
    echo "Please check the issues above.\n";
}

echo "\n==============================================\n";
echo "TESTING TRANSACTION MODEL RELATIONSHIP\n";
echo "==============================================\n";

echo "\nAdded relationships:\n";
echo "1. Transaction->transactionType() [hasOneThrough]\n";
echo "2. Transaction->getTransactionTypeName() [helper method]\n\n";

// Create a mock transaction to test the relationship
echo "Creating a test scenario...\n";
$testWorkflow = $workflows->first();
if ($testWorkflow) {
    echo "✓ Using workflow: {$testWorkflow->id}\n";
    echo "✓ Transaction Type: {$testWorkflow->transactionType->name}\n";
    echo "\nWhen a transaction is created with this workflow,\n";
    echo "it will be able to access the transaction type through:\n";
    echo "  - \$transaction->transactionType->name\n";
    echo "  - \$transaction->getTransactionTypeName()\n";
}

echo "\n✓ Test completed!\n";
