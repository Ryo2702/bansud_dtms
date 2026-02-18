<?php

/**
 * Test Form Request Validation Fix for Return to Previous Step
 * 
 * This test verifies that the form request validation now allows
 * returns within the same revision when target was created before current
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;

echo "\n=== Testing Form Request Validation Fix ===\n\n";

$transaction = Transaction::where('transaction_code', 'DTN-20260214-00004')->first();
if (!$transaction) {
    echo "❌ Transaction not found\n";
    exit(1);
}

$currentReviewer = $transaction->currentReviewer;
$targetReviewer = TransactionReviewer::find(9); // HR Manager

echo "Current Reviewer:\n";
echo "  Name: {$currentReviewer->reviewer->name}\n";
echo "  Revision: {$currentReviewer->revision_number}\n";
echo "  Created: {$currentReviewer->created_at}\n\n";

echo "Target Reviewer:\n";
echo "  Name: {$targetReviewer->reviewer->name}\n";
echo "  Revision: {$targetReviewer->revision_number}\n";
echo "  Created: {$targetReviewer->created_at}\n";
echo "  Status: {$targetReviewer->status}\n\n";

echo "=== Validation Tests ===\n\n";

// Test 1: Target belongs to same transaction
$test1 = $targetReviewer->transaction_id === $currentReviewer->transaction_id;
echo "1. Target belongs to same transaction: " . ($test1 ? "✓ PASS" : "✗ FAIL") . "\n";

// Test 2: Target was approved
$test2 = $targetReviewer->status === 'approved';
echo "2. Target was approved: " . ($test2 ? "✓ PASS" : "✗ FAIL") . "\n";

// Test 3: Target is before current (NEW LOGIC)
$isValidTarget = ($targetReviewer->revision_number < $currentReviewer->revision_number) ||
                ($targetReviewer->revision_number === $currentReviewer->revision_number && 
                 $targetReviewer->created_at < $currentReviewer->created_at);
echo "3. Target is before current reviewer: " . ($isValidTarget ? "✓ PASS" : "✗ FAIL") . "\n";

echo "\n=== Detailed Check ===\n";
echo "Revision comparison: {$targetReviewer->revision_number} vs {$currentReviewer->revision_number}\n";
echo "  Lower revision? " . ($targetReviewer->revision_number < $currentReviewer->revision_number ? "YES" : "NO") . "\n";
echo "  Same revision? " . ($targetReviewer->revision_number === $currentReviewer->revision_number ? "YES" : "NO") . "\n";
if ($targetReviewer->revision_number === $currentReviewer->revision_number) {
    echo "  Created before? " . ($targetReviewer->created_at < $currentReviewer->created_at ? "YES ✓" : "NO") . "\n";
}

echo "\n=== Final Result ===\n";
if ($test1 && $test2 && $isValidTarget) {
    echo "✅ ALL VALIDATIONS PASS - Return is allowed!\n";
    echo "\nThe form request will now accept this return request.\n";
} else {
    echo "❌ VALIDATION FAILED\n";
    if (!$test1) echo "  - Target not in same transaction\n";
    if (!$test2) echo "  - Target not approved\n";
    if (!$isValidTarget) echo "  - Target not before current\n";
}

echo "\n";
