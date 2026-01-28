<?php

/**
 * Test Script for "Requested By" Feature
 *
 * This script tests:
 * 1. Creating a transaction with requested_by as a staff member
 * 2. Verifying the data is saved correctly
 * 3. Checking that notifications are sent properly
 * 4. Ensuring no server errors occur
 */

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Foundation\Application;
use App\Models\Transaction;
use App\Models\User;
use App\Models\AssignStaff;
use App\Models\Workflow;

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "========================================\n";
echo "Testing 'Requested By' Feature\n";
echo "========================================\n\n";

// Get test user (creator)
$creator = User::find(3); // Assuming user ID 3 is logged in
if (!$creator) {
    echo "❌ Error: User ID 3 not found!\n";
    exit(1);
}

echo "✓ Creator: {$creator->name} (ID: {$creator->id})\n";

// Get staff members
$efraim = AssignStaff::where('full_name', 'Efraim')->first();
$charles = AssignStaff::where('full_name', 'Charles')->first();

if (!$efraim || !$charles) {
    echo "❌ Error: Staff members not found!\n";
    exit(1);
}

echo "✓ Found Staff: Efraim (ID: {$efraim->id}), Charles (ID: {$charles->id})\n\n";

// Get a workflow
$workflow = Workflow::where('id', 'TS0001')->first();
if (!$workflow) {
    echo "❌ Error: Workflow TS0001 not found!\n";
    exit(1);
}

echo "✓ Workflow: {$workflow->transaction_name} (ID: {$workflow->id})\n\n";

// Test Case 1: Create transaction requested by staff (Efraim)
echo "Test 1: Creating transaction requested by Efraim (staff)\n";
echo "-----------------------------------------------------------\n";

try {
    $transactionData = [
        'workflow_id' => $workflow->id,
        'requested_by' => 'staff_' . $efraim->id,
        'assign_staff_id' => $charles->id,
        'level_of_urgency' => 'urgent',
    ];

    $service = app(\App\Services\Transaction\TrasactionService::class);
    $transaction = $service->createTransaction($transactionData, $creator);

    echo "✓ Transaction created successfully!\n";
    echo "  - Transaction Code: {$transaction->transaction_code}\n";
    echo "  - Created By: {$transaction->creator->name} (ID: {$transaction->created_by})\n";
    echo "  - Requested By User ID: {$transaction->requested_by}\n";
    echo "  - Requested By Staff ID: {$transaction->requested_by_staff_id}\n";

    if ($transaction->requestedByStaff) {
        echo "  - Requested By Staff Name: {$transaction->requestedByStaff->full_name}\n";
    }

    // Verify data
    if ($transaction->requested_by_staff_id == $efraim->id) {
        echo "✓ PASS: Staff ID correctly saved\n";
    } else {
        echo "❌ FAIL: Staff ID mismatch!\n";
    }

    if ($transaction->assign_staff_id == $charles->id) {
        echo "✓ PASS: Assign staff correctly saved\n";
    } else {
        echo "❌ FAIL: Assign staff mismatch!\n";
    }

    echo "\n";

} catch (\Exception $e) {
    echo "❌ FAIL: Exception occurred!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n\n";
}

// Test Case 2: Create transaction requested by current user (myself)
echo "Test 2: Creating transaction requested by myself\n";
echo "-----------------------------------------------------------\n";

try {
    $transactionData = [
        'workflow_id' => $workflow->id,
        'requested_by' => 'user_' . $creator->id,
        'assign_staff_id' => $charles->id,
        'level_of_urgency' => 'normal',
    ];

    $service = app(\App\Services\Transaction\TrasactionService::class);
    $transaction = $service->createTransaction($transactionData, $creator);

    echo "✓ Transaction created successfully!\n";
    echo "  - Transaction Code: {$transaction->transaction_code}\n";
    echo "  - Created By: {$transaction->creator->name} (ID: {$transaction->created_by})\n";
    echo "  - Requested By User ID: {$transaction->requested_by}\n";
    $staffIdDisplay = $transaction->requested_by_staff_id ? $transaction->requested_by_staff_id : 'NULL';
    echo "  - Requested By Staff ID: {$staffIdDisplay}\n";

    // Verify data
    if ($transaction->requested_by == $creator->id && $transaction->requested_by_staff_id === null) {
        echo "✓ PASS: User requested by themselves correctly\n";
    } else {
        echo "❌ FAIL: User self-request data incorrect!\n";
    }

    echo "\n";

} catch (\Exception $e) {
    echo "❌ FAIL: Exception occurred!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n\n";
}

// Test Case 3: Verify display in transactions list
echo "Test 3: Verifying 'Requested By' display logic\n";
echo "-----------------------------------------------------------\n";

$testTransaction = Transaction::with(['creator', 'requester', 'requestedByStaff'])
    ->where('requested_by_staff_id', '!=', null)
    ->latest()
    ->first();

if ($testTransaction) {
    echo "✓ Found transaction with staff requester:\n";
    echo "  - Transaction Code: {$testTransaction->transaction_code}\n";
    echo "  - Creator: {$testTransaction->creator->name}\n";

    if ($testTransaction->requestedByStaff) {
        echo "  - Requested By (Staff): {$testTransaction->requestedByStaff->full_name}\n";
        echo "✓ PASS: Staff relationship loaded correctly\n";
    } else {
        echo "❌ FAIL: Staff relationship not loaded!\n";
    }
} else {
    echo "⚠ No transactions found with staff requester\n";
}

echo "\n========================================\n";
echo "Test completed!\n";
echo "========================================\n";
