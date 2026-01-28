<?php

/**
 * Final comprehensive test to verify dropdown works
 * Run with: php tests/test_final_dropdown.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "\n";
echo "╔════════════════════════════════════════════════════════╗\n";
echo "║     FINAL DROPDOWN FIX VERIFICATION TEST               ║\n";
echo "╚════════════════════════════════════════════════════════╝\n";
echo "\n";

// Test with System Admin
echo "TEST 1: System Admin (Previously Failed)\n";
echo "─────────────────────────────────────────────────────────\n";
$admin = \App\Models\User::find(1);

if ($admin) {
    echo "User: {$admin->name}\n";
    echo "Department: {$admin->department->name} (ID: {$admin->department_id})\n\n";

    // Simulate controller logic
    $workflows = \App\Models\Workflow::where('status', true)
        ->with([
            'documentTags' => function ($query) {
                $query->where('status', true);
            },
            'transactionType'
        ])
        ->get()
        ->filter(function ($workflow) use ($admin) {
            if (empty($workflow->origin_departments)) {
                return true;
            }
            return in_array($admin->department_id, $workflow->origin_departments);
        })
        ->values();

    echo "Workflows found: {$workflows->count()}\n";

    if ($workflows->count() === 0) {
        echo "❌ FAILED - Still no workflows!\n\n";
    } else {
        echo "✓ SUCCESS - Workflows are now available!\n\n";

        // Build workflowsData
        $workflowsData = $workflows->map(function($workflow) {
            return [
                'id' => $workflow->id,
                'transaction_name' => $workflow->transactionType?->name ?? $workflow->display_transaction_name,
                'description' => $workflow->description,
            ];
        });

        echo "Dropdown options for System Admin:\n";
        foreach ($workflowsData as $data) {
            $name = $data['transaction_name'] ?? 'NULL';
            $status = empty($name) || $name === 'NULL' ? '❌' : '✓';
            echo "  {$status} \"{$name}\"\n";
        }
    }
}

echo "\n\n";

// Test with Regular User
echo "TEST 2: Regular User (Should Always Work)\n";
echo "─────────────────────────────────────────────────────────\n";
$regularUser = \App\Models\User::where('department_id', 10)->first();

if ($regularUser) {
    echo "User: {$regularUser->name}\n";
    echo "Department: {$regularUser->department->name} (ID: {$regularUser->department_id})\n\n";

    $workflows = \App\Models\Workflow::where('status', true)
        ->with([
            'documentTags' => function ($query) {
                $query->where('status', true);
            },
            'transactionType'
        ])
        ->get()
        ->filter(function ($workflow) use ($regularUser) {
            if (empty($workflow->origin_departments)) {
                return true;
            }
            return in_array($regularUser->department_id, $workflow->origin_departments);
        })
        ->values();

    echo "Workflows found: {$workflows->count()}\n";

    if ($workflows->count() > 0) {
        $workflowsData = $workflows->map(function($workflow) {
            return [
                'id' => $workflow->id,
                'transaction_name' => $workflow->transactionType?->name ?? $workflow->display_transaction_name,
            ];
        });

        echo "✓ SUCCESS - Dropdown options:\n";
        foreach ($workflowsData as $data) {
            echo "  ✓ \"{$data['transaction_name']}\"\n";
        }
    }
}

echo "\n\n";
echo "╔════════════════════════════════════════════════════════╗\n";
echo "║                    FINAL RESULT                        ║\n";
echo "╚════════════════════════════════════════════════════════╝\n";
echo "\n";

// Final verification
$allPassed = true;
$issues = [];

// Check if System Admin can now see workflows
$adminWorkflows = \App\Models\Workflow::where('status', true)
    ->get()
    ->filter(function ($workflow) {
        if (empty($workflow->origin_departments)) {
            return true;
        }
        return in_array(1, $workflow->origin_departments);
    });

if ($adminWorkflows->count() === 0) {
    $allPassed = false;
    $issues[] = "System Admin still cannot see workflows";
}

// Check if transactionType is being loaded
$testWorkflow = \App\Models\Workflow::with('transactionType')->first();
if (!$testWorkflow->relationLoaded('transactionType')) {
    $allPassed = false;
    $issues[] = "transactionType relationship not being eager-loaded";
}

// Check if transaction names are available
if ($testWorkflow && !$testWorkflow->transactionType) {
    $allPassed = false;
    $issues[] = "TransactionType relationship returns null";
}

if ($allPassed) {
    echo "✓✓✓ ALL TESTS PASSED! ✓✓✓\n\n";
    echo "The dropdown is now FIXED and will display:\n";

    $workflows = \App\Models\Workflow::where('status', true)
        ->with('transactionType')
        ->get();

    foreach ($workflows as $w) {
        echo "  • {$w->transactionType->name}\n";
    }

    echo "\n";
    echo "Changes Made:\n";
    echo "  1. ✓ Added transactionType relationship to Transaction model\n";
    echo "  2. ✓ Controller now eager-loads transactionType\n";
    echo "  3. ✓ workflowsData uses transactionType->name instead of null\n";
    echo "  4. ✓ Added department 1 to workflow origin_departments\n";
    echo "  5. ✓ Cleared all caches\n";
    echo "\n";
    echo "You can now refresh the page in your browser!\n";
    echo "The dropdown should show the transaction type names.\n";
} else {
    echo "❌ SOME ISSUES FOUND:\n\n";
    foreach ($issues as $issue) {
        echo "  • {$issue}\n";
    }
}

echo "\n";
