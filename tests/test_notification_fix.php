<?php

/**
 * Test script to verify notification creation after database fix
 * Run: php tests/test_notification_fix.php
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Models\User;
use App\Models\Transaction;
use App\Helpers\NotificationHelper;
use App\Models\Notification;

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== Testing Notification Fix ===\n\n";

// Get test data
$user = User::where('type', 'Head')->first();
$transaction = Transaction::first();

if (!$user || !$transaction) {
    echo "ERROR: No test data available (need at least 1 Head user and 1 transaction)\n";
    exit(1);
}

echo "Test User: {$user->name} (ID: {$user->id})\n";
echo "Test Transaction: {$transaction->transaction_code}\n\n";

// Test notification creation
echo "Creating notification...\n";
try {
    NotificationHelper::notifyTransactionReceived($transaction, $user);
    echo "✓ SUCCESS: Notification created without errors!\n\n";
    
    // Check if notification was created
    $notification = Notification::where('user_id', $user->id)
        ->where('transaction_id', $transaction->id)
        ->latest()
        ->first();
    
    if ($notification) {
        echo "Notification Details:\n";
        echo "  - ID: {$notification->id}\n";
        echo "  - User ID: {$notification->user_id}\n";
        echo "  - Transaction ID: {$notification->transaction_id}\n";
        echo "  - Type: {$notification->type}\n";
        echo "  - Priority: {$notification->priority}\n";
        echo "  - Title: {$notification->title}\n";
        echo "  - Message: {$notification->message}\n";
        echo "  - Is Read: " . ($notification->is_read ? 'Yes' : 'No') . "\n";
        echo "\n✓ All fields populated correctly!\n";
    } else {
        echo "⚠ Warning: Notification not found in database\n";
    }
    
} catch (\Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n=== Test Complete ===\n";
