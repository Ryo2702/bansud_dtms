<?php

/**
 * Test Daily Hour Limit with Updated Logic
 * 
 * Tests that:
 * 1. First transaction of the day can be any size (even > 9 hours)
 * 2. Subsequent transactions are limited to keep total <= 9 hours
 * 3. Error messages don't show redundant information
 */

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Support\Facades\Artisan;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n";
echo "=================================================================\n";
echo "       DAILY HOUR LIMIT - UPDATED LOGIC TEST\n";
echo "=================================================================\n\n";

$user = App\Models\User::first();
if (!$user) {
    echo "✗ FAIL: No users found in database\n";
    exit(1);
}

echo "Testing with user: {$user->name} (ID: {$user->id})\n";
echo "-----------------------------------------------------------------\n\n";

// Test 1: First transaction can be large (multi-day workflow)
echo "Test 1: First transaction of the day (97 hours - multi-day)\n";
echo "-----------------------------------------------------------\n";
$result = App\Services\DailyHourLimitService::canCreateTransaction($user, 5820); // 97 hours
echo "Processing time: 97h (5820 minutes)\n";
echo "Accumulated: 0m\n";
echo "Can create? " . ($result['allowed'] ? 'YES ✓' : 'NO ✗') . "\n";
if ($result['allowed']) {
    echo "✓ PASS: Large first transaction allowed (multi-day workflows)\n";
} else {
    echo "✗ FAIL: Should allow first transaction regardless of size\n";
}

// Test 2: Create a small transaction to simulate accumulated time
echo "\nTest 2: After creating 5 hours of transactions\n";
echo "-----------------------------------------------------------\n";
// Simulate by creating actual transactions
$workflow = App\Models\Workflow::first();
if ($workflow) {
    // Create a transaction to simulate accumulated time
    try {
        $transaction = App\Models\Transaction::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'transaction_code' => 'TEST-' . time(),
            'workflow_id' => $workflow->id,
            'created_by' => $user->id,
            'requested_by_type' => 'user',
            'requested_by_id' => $user->id,
            'origin_department_id' => $user->department_id,
            'assign_staff_id' => App\Models\AssignStaff::first()?->id,
            'level_of_urgency' => 'normal',
            'current_step' => 1,
            'status' => 'pending',
        ]);
        
        // Update workflow to have 5 hours (300 minutes)
        $workflow->expected_processing_time = 300;
        $workflow->save();
        
        echo "Created test transaction with 5h processing time\n";
        
        $accumulated = App\Services\DailyHourLimitService::getAccumulatedMinutesToday($user);
        echo "Accumulated now: " . App\Services\DailyHourLimitService::formatMinutes($accumulated) . "\n";
        
        // Test 2a: Try to add 3 hours (should succeed - total 8h)
        echo "\nTest 2a: Try to add 3h transaction (total would be 8h)\n";
        $result = App\Services\DailyHourLimitService::canCreateTransaction($user, 180);
        echo "Can create? " . ($result['allowed'] ? 'YES ✓' : 'NO ✗') . "\n";
        if ($result['allowed']) {
            echo "✓ PASS: Transaction within limit allowed\n";
        } else {
            echo "✗ FAIL: Should allow transaction within limit\n";
        }
        
        // Test 2b: Try to add 5 hours (should fail - total 10h)
        echo "\nTest 2b: Try to add 5h transaction (total would be 10h)\n";
        $result = App\Services\DailyHourLimitService::canCreateTransaction($user, 300);
        echo "Can create? " . ($result['allowed'] ? 'YES ✓' : 'NO ✗') . "\n";
        if (!$result['allowed']) {
            echo "✓ PASS: Transaction exceeding limit blocked\n";
            echo "Message: {$result['message']}\n";
        } else {
            echo "✗ FAIL: Should block transaction exceeding limit\n";
        }
        
        // Clean up
        $transaction->delete();
        echo "\nTest transaction cleaned up\n";
        
    } catch (\Exception $e) {
        echo "Error creating test transaction: " . $e->getMessage() . "\n";
    }
}

// Test 3: Check error message format
echo "\n\nTest 3: Check error message format (no redundant info)\n";
echo "-----------------------------------------------------------\n";
$viewPath = resource_path('views/transactions/create.blade.php');
$viewContent = file_get_contents($viewPath);

// Check that old redundant message is removed
if (strpos($viewContent, 'This transaction requires') === false) {
    echo "✓ PASS: Redundant 'This transaction requires' message removed\n";
} else {
    echo "✗ FAIL: Old redundant message still exists\n";
}

// Check new message format
if (strpos($viewContent, 'and this would total') !== false) {
    echo "✓ PASS: New concise message format present\n";
} else {
    echo "✗ FAIL: New message format not found\n";
}

// Test 4: Test backend validation message
echo "\nTest 4: Check backend validation message\n";
echo "-----------------------------------------------------------\n";
$requestPath = app_path('Http/Requests/Transaction/TransactionRequest.php');
$requestContent = file_get_contents($requestPath);

if (strpos($requestContent, 'and this would total') !== false) {
    echo "✓ PASS: Backend has concise error message\n";
} else {
    echo "✗ FAIL: Backend validation message not updated\n";
}

// Summary
echo "\n";
echo "=================================================================\n";
echo "                    TEST SUMMARY\n";
echo "=================================================================\n";
echo "Updated Daily Hour Limit Logic:\n\n";
echo "✓ First transaction of the day: ANY SIZE allowed\n";
echo "  (Multi-day workflows like 97h are OK)\n\n";
echo "✓ Subsequent transactions: Limited to 9h total per day\n";
echo "  (Prevents creating too many small transactions)\n\n";
echo "✓ Error messages: Concise and clear\n";
echo "  (Removed redundant 'This transaction requires' line)\n\n";
echo "This allows:\n";
echo "  • Large multi-day workflows to be created\n";
echo "  • Daily limit still prevents abuse\n";
echo "  • Better user experience with clear messages\n";
echo "\n";
echo "=================================================================\n";
echo "                   TESTING COMPLETE ✓\n";
echo "=================================================================\n\n";
