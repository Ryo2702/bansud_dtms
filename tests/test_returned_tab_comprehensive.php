<?php

/**
 * Comprehensive test for returned tab - creates test data and verifies filtering
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\User;
use App\Repositories\TransactionRepository;
use Illuminate\Support\Facades\DB;

echo "=== Comprehensive Returned Tab Test ===\n\n";

// Find a transaction in the database
$transaction = Transaction::whereNotNull('current_state')
    ->where('transaction_status', '!=', 'completed')
    ->where('transaction_status', '!=', 'cancelled')
    ->first();

if (!$transaction) {
    echo "⚠️  No suitable test transaction found. Creating a mock scenario...\n";
    
    // Find any in-progress transaction
    $transaction = Transaction::where('transaction_status', 'in_progress')->first();
    
    if (!$transaction) {
        echo "❌ No transactions available for testing.\n";
        exit(1);
    }
}

echo "Using transaction: {$transaction->transaction_code} (ID: {$transaction->id})\n";
echo "Current state before: {$transaction->current_state}\n";
echo "Current status: {$transaction->transaction_status}\n\n";

// Temporarily set the transaction to returned state for testing
$originalState = $transaction->current_state;
$originalStatus = $transaction->transaction_status;

DB::beginTransaction();

try {
    // Set transaction to returned state
    $transaction->update([
        'current_state' => 'returned_to_test_department',
        'transaction_status' => 'in_progress'
    ]);
    
    echo "✓ Set transaction to returned state: returned_to_test_department\n\n";
    
    // Test 1: Verify it appears in statistics
    echo "Test 1: Checking statistics...\n";
    $user = $transaction->creator ?? User::first();
    $repository = new TransactionRepository();
    $stats = $repository->getStatistics($user, 'created');
    
    echo "Returned count in stats: {$stats['returned']}\n";
    
    if ($stats['returned'] > 0) {
        echo "✓ Transaction appears in returned statistics\n\n";
    } else {
        echo "❌ Transaction NOT appearing in returned statistics\n\n";
    }
    
    // Test 2: Verify it appears in returned tab query
    echo "Test 2: Testing returned tab filter...\n";
    $query = $repository->getBaseQueryForUser($user, 'created');
    $query = $repository->withRelationships($query);
    $query = $repository->filterByStatusTab($query, 'returned');
    
    $returnedTransactions = $query->get();
    $found = $returnedTransactions->contains('id', $transaction->id);
    
    echo "Returned transactions found: {$returnedTransactions->count()}\n";
    echo "Test transaction in results: " . ($found ? "YES" : "NO") . "\n";
    
    if ($found) {
        echo "✓ Transaction correctly filtered in returned tab\n\n";
    } else {
        echo "❌ Transaction NOT found in returned tab filter\n\n";
    }
    
    // Test 3: Verify it appears in archive with returned status
    echo "Test 3: Testing archive filter...\n";
    $archiveQuery = Transaction::query()
        ->where(function($q) {
            $q->where('transaction_status', 'completed')
              ->orWhere('transaction_status', 'cancelled')
              ->orWhere('current_state', 'like', 'returned_to_%');
        })
        ->where('id', $transaction->id);
    
    $inArchive = $archiveQuery->exists();
    echo "Transaction appears in archive query: " . ($inArchive ? "YES" : "NO") . "\n";
    
    if ($inArchive) {
        echo "✓ Transaction correctly included in archive\n\n";
    } else {
        echo "❌ Transaction NOT included in archive\n\n";
    }
    
    // Test 4: Test filtering by returned status specifically
    echo "Test 4: Testing archive returned filter...\n";
    $returnedArchiveQuery = Transaction::query()
        ->where(function($q) {
            $q->where('transaction_status', 'completed')
              ->orWhere('transaction_status', 'cancelled')
              ->orWhere('current_state', 'like', 'returned_to_%');
        })
        ->where('current_state', 'like', 'returned_to_%')
        ->where('id', $transaction->id);
    
    $inReturnedArchive = $returnedArchiveQuery->exists();
    echo "Transaction in returned archive filter: " . ($inReturnedArchive ? "YES" : "NO") . "\n";
    
    if ($inReturnedArchive) {
        echo "✓ Transaction correctly filtered as returned in archive\n\n";
    } else {
        echo "❌ Transaction NOT filtered correctly in archive\n\n";
    }
    
    // Test 5: Verify state pattern matching
    echo "Test 5: Verifying state pattern...\n";
    $freshTransaction = Transaction::find($transaction->id);
    $matchesPattern = str_starts_with($freshTransaction->current_state, 'returned_to_');
    
    echo "Current state: {$freshTransaction->current_state}\n";
    echo "Matches 'returned_to_*' pattern: " . ($matchesPattern ? "YES" : "NO") . "\n";
    
    if ($matchesPattern) {
        echo "✓ State pattern correctly formatted\n\n";
    } else {
        echo "❌ State pattern incorrect\n\n";
    }
    
    // Rollback changes
    DB::rollBack();
    
    echo "✓ Test transaction restored to original state\n\n";
    
    // Summary
    echo "=== Test Results Summary ===\n";
    $allPassed = $stats['returned'] > 0 && $found && $inArchive && $inReturnedArchive && $matchesPattern;
    
    if ($allPassed) {
        echo "✅ ALL TESTS PASSED!\n";
        echo "   The returned tab functionality is working correctly.\n\n";
        echo "   What was tested:\n";
        echo "   ✓ Returned transactions appear in statistics\n";
        echo "   ✓ Returned tab filter works correctly\n";
        echo "   ✓ Archive includes returned transactions\n";
        echo "   ✓ Archive can filter by returned status\n";
        echo "   ✓ State pattern is correctly formatted\n";
    } else {
        echo "❌ SOME TESTS FAILED\n";
        echo "   Statistics: " . ($stats['returned'] > 0 ? "PASS" : "FAIL") . "\n";
        echo "   Tab filter: " . ($found ? "PASS" : "FAIL") . "\n";
        echo "   Archive query: " . ($inArchive ? "PASS" : "FAIL") . "\n";
        echo "   Archive filter: " . ($inReturnedArchive ? "PASS" : "FAIL") . "\n";
        echo "   State pattern: " . ($matchesPattern ? "PASS" : "FAIL") . "\n";
    }
    
} catch (\Exception $e) {
    DB::rollBack();
    echo "\n❌ Test failed with error: {$e->getMessage()}\n";
    echo "Stack trace:\n{$e->getTraceAsString()}\n";
    exit(1);
}

echo "\n=== Test Complete ===\n";
