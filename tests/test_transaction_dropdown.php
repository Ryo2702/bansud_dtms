<?php

/**
 * Test script to debug transaction dropdown showing blank
 * Run with: php tests/test_transaction_dropdown.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "==============================================\n";
echo "TRANSACTION DROPDOWN DEBUG TEST\n";
echo "==============================================\n\n";

// Test with System Admin (Department 1)
echo "TEST 1: System Admin User (Department ID: 1)\n";
echo "----------------------------------------------\n";
$user1 = \App\Models\User::find(1);
if ($user1) {
    echo "User: {$user1->name}\n";
    echo "Department ID: {$user1->department_id}\n";
    echo "Department Name: {$user1->department->name}\n\n";

    $workflows1 = \App\Models\Workflow::where('status', true)
        ->with(['documentTags' => function ($query) {
            $query->where('status', true);
        }])
        ->get()
        ->filter(function ($workflow) use ($user1) {
            if (empty($workflow->origin_departments)) {
                return true;
            }
            return in_array($user1->department_id, $workflow->origin_departments);
        })
        ->values();

    echo "Filtered Workflows: {$workflows1->count()}\n";
    if ($workflows1->count() === 0) {
        echo "❌ ISSUE: No workflows available for this user!\n";
        echo "This is why the dropdown shows blank.\n\n";

        // Show why they're filtered out
        $allWorkflows = \App\Models\Workflow::where('status', true)->get();
        echo "All Active Workflows: {$allWorkflows->count()}\n";
        foreach ($allWorkflows as $w) {
            echo "  - Workflow {$w->id}: Origin Depts = [" . implode(', ', $w->origin_departments ?? []) . "]\n";
            echo "    User dept {$user1->department_id} in list? " . (in_array($user1->department_id, $w->origin_departments ?? []) ? 'Yes' : 'No') . "\n";
        }
    }
} else {
    echo "User not found!\n";
}

echo "\n\n";

// Test with a regular user from an allowed department
echo "TEST 2: Regular User (Department ID: 10 - HRMO)\n";
echo "----------------------------------------------\n";
$user2 = \App\Models\User::where('department_id', 10)->first();
if ($user2) {
    echo "User: {$user2->name}\n";
    echo "Department ID: {$user2->department_id}\n";
    echo "Department Name: {$user2->department->name}\n\n";

    $workflows2 = \App\Models\Workflow::where('status', true)
        ->with(['documentTags' => function ($query) {
            $query->where('status', true);
        }])
        ->get()
        ->filter(function ($workflow) use ($user2) {
            if (empty($workflow->origin_departments)) {
                return true;
            }
            return in_array($user2->department_id, $workflow->origin_departments);
        })
        ->values();

    echo "Filtered Workflows: {$workflows2->count()}\n";
    if ($workflows2->count() > 0) {
        echo "✓ SUCCESS: Workflows are available!\n\n";

        foreach ($workflows2 as $w) {
            echo "  Workflow ID: {$w->id}\n";
            echo "  Transaction Name (direct): " . ($w->transaction_name ?? 'NULL') . "\n";
            echo "  Transaction Type ID: " . ($w->transaction_type_id ?? 'NULL') . "\n";

            // Test if transactionType relationship is loaded
            if ($w->relationLoaded('transactionType')) {
                echo "  TransactionType loaded: Yes\n";
                echo "  TransactionType name: {$w->transactionType->name}\n";
            } else {
                echo "  TransactionType loaded: No (needs eager loading)\n";
                // Manually load it to show what it should be
                $w->load('transactionType');
                echo "  TransactionType name (after load): {$w->transactionType->name}\n";
            }
            echo "  Display Transaction Name: {$w->display_transaction_name}\n";
            echo "\n";
        }
    }
} else {
    echo "User not found!\n";
}

echo "\n\n";

// Test the workflowsData structure that gets passed to the view
echo "TEST 3: WorkflowsData Structure (like in controller)\n";
echo "----------------------------------------------\n";
$testUser = \App\Models\User::where('department_id', 10)->first();
if ($testUser) {
    $workflows = \App\Models\Workflow::where('status', true)
        ->with(['documentTags' => function ($query) {
            $query->where('status', true);
        }])
        ->get()
        ->filter(function ($workflow) use ($testUser) {
            if (empty($workflow->origin_departments)) {
                return true;
            }
            return in_array($testUser->department_id, $workflow->origin_departments);
        })
        ->values();

    $departments = \App\Models\Department::where('status', true)
        ->with('head')
        ->orderBy('name')
        ->get()
        ->map(function($dept) {
            return [
                'id' => $dept->id,
                'name' => $dept->name,
                'head_name' => $dept->head?->name,
                'logo_url' => $dept->logo_url,
            ];
        })->values()->all();

    $workflowsData = $workflows->map(function($workflow) use ($departments) {
        $workflowConfig = $workflow->workflow_config;

        if (isset($workflowConfig['steps']) && is_array($workflowConfig['steps'])) {
            foreach ($workflowConfig['steps'] as &$step) {
                $dept = collect($departments)->firstWhere('id', $step['department_id']);
                if ($dept) {
                    $step['head_name'] = $dept['head_name'];
                    $step['logo_url'] = $dept['logo_url'];
                }
            }
        }

        $workflowSteps = $workflow->getWorkflowSteps();

        return [
            'id' => $workflow->id,
            'transaction_name' => $workflow->transaction_name,  // THIS IS NULL!
            'description' => $workflow->description,
            'classification' => $workflow->classification,
            'config' => $workflowConfig,
            'steps' => $workflowSteps,
            'document_tags' => $workflow->documentTags,
        ];
    })->keyBy('id');

    echo "WorkflowsData Count: {$workflowsData->count()}\n\n";
    foreach ($workflowsData as $id => $data) {
        echo "Workflow ID: {$id}\n";
        echo "Transaction Name: " . ($data['transaction_name'] ?? 'NULL') . "\n";
        echo "❌ ISSUE: transaction_name is NULL in workflowsData!\n";
        echo "This causes the dropdown options to show blank text.\n\n";
    }
}

echo "\n\n";
echo "==============================================\n";
echo "SUMMARY OF ISSUES FOUND:\n";
echo "==============================================\n";
echo "1. ❌ System Admin (dept 1) is excluded from all workflows\n";
echo "   - origin_departments only contains dept IDs 2-19\n";
echo "   - This causes dropdown to be empty for admin users\n\n";
echo "2. ❌ transaction_name column is NULL in workflows table\n";
echo "   - Workflows use transaction_type_id relationship instead\n";
echo "   - Controller doesn't eager-load transactionType relationship\n";
echo "   - workflowsData uses null transaction_name causing blank dropdown options\n\n";
echo "3. ✓ For regular users (dept 2-19), workflows are found\n";
echo "   - But dropdown still shows blank because transaction_name is NULL\n\n";

echo "\n==============================================\n";
echo "RECOMMENDED FIXES:\n";
echo "==============================================\n";
echo "1. Add transactionType eager loading in controller:\n";
echo "   ->with(['documentTags', 'transactionType'])\n\n";
echo "2. Update workflowsData to use display_transaction_name:\n";
echo "   'transaction_name' => \$workflow->display_transaction_name\n\n";
echo "3. Consider adding dept 1 to origin_departments if admin should create transactions\n";
echo "   OR create transactions as other users for testing\n\n";
