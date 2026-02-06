<?php

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\User;

// Get a transaction to test (first one)
$transaction = Transaction::with(['originDepartment.head', 'currentReviewer.reviewer', 'creator'])
    ->first();

if (!$transaction) {
    echo "No transactions found in the database.\n";
    exit(1);
}

echo "Testing reminder for Transaction: {$transaction->transaction_code}\n";
echo "Transaction ID: {$transaction->id}\n";
echo "Created by: {$transaction->creator->name}\n";
echo "Status: {$transaction->transaction_status}\n";
echo "Receiving Status: {$transaction->receiving_status}\n";
echo "Due Date: " . ($transaction->due_date ? $transaction->due_date->format('Y-m-d H:i:s') : 'N/A') . "\n";
echo "\n";

// Check conditions
$isBeyondProcessing = $transaction->due_date && $transaction->due_date->isPast();
$isNotReceived = $transaction->receiving_status === 'pending' && $transaction->transaction_status === 'completed';

echo "Is Beyond Processing: " . ($isBeyondProcessing ? 'YES' : 'NO') . "\n";
echo "Is Not Received: " . ($isNotReceived ? 'YES' : 'NO') . "\n";
echo "\n";

// Check relationships
echo "Origin Department: " . ($transaction->originDepartment ? $transaction->originDepartment->name : 'N/A') . "\n";
echo "Origin Department Head: " . ($transaction->originDepartment && $transaction->originDepartment->head ? $transaction->originDepartment->head->name : 'N/A') . "\n";
echo "\n";

if ($transaction->currentReviewer) {
    echo "Current Reviewer ID: {$transaction->currentReviewer->id}\n";
    if ($transaction->currentReviewer->reviewer) {
        echo "Current Reviewer User: {$transaction->currentReviewer->reviewer->name}\n";
    } else {
        echo "Current Reviewer User: NOT FOUND\n";
    }
} else {
    echo "Current Reviewer: NONE\n";
}
echo "\n";

// Determine recipients
$recipients = [];
$reminderType = '';

if ($isNotReceived) {
    if ($transaction->originDepartment && $transaction->originDepartment->head) {
        $recipients[] = $transaction->originDepartment->head;
        $reminderType = 'not_received';
    }
} elseif ($isBeyondProcessing) {
    $currentReviewer = $transaction->currentReviewer;
    if ($currentReviewer && $currentReviewer->reviewer) {
        $recipients[] = $currentReviewer->reviewer;
        $reminderType = 'overdue';
    }
}

echo "Reminder Type: " . ($reminderType ?: 'NONE') . "\n";
echo "Recipients Count: " . count($recipients) . "\n";

if (!empty($recipients)) {
    echo "\nRecipients:\n";
    foreach ($recipients as $recipient) {
        echo "  - {$recipient->name} ({$recipient->email})\n";
    }

    echo "\nTesting notification creation...\n";
    try {
        $notification = \App\Models\Notification::create([
            'user_id' => $recipients[0]->id,
            'transaction_id' => $transaction->id,
            'type' => $reminderType === 'overdue' ? 'overdue' : 'pending',
            'title' => $reminderType === 'overdue' ? 'Overdue Transaction Reminder' : 'Pending Receipt Reminder',
            'message' => $reminderType === 'overdue'
                ? "Transaction {$transaction->transaction_code} is overdue and requires your attention."
                : "Transaction {$transaction->transaction_code} has been completed and is awaiting receipt confirmation.",
            'route' => route('transactions.show', \Hashids::encode($transaction->id)),
            'is_read' => false,
        ]);

        echo "✓ Notification created successfully! ID: {$notification->id}\n";
        echo "  Route: " . route('transactions.show', \Hashids::encode($transaction->id)) . "\n";

        // Clean up test notification
        $notification->delete();
        echo "✓ Test notification deleted.\n";

    } catch (\Exception $e) {
        echo "✗ Error creating notification: " . $e->getMessage() . "\n";
        echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    }
} else {
    echo "\nNo recipients found. Cannot test notification creation.\n";
    echo "Suggestions:\n";
    if (!$isBeyondProcessing && !$isNotReceived) {
        echo "  - This transaction is not overdue and not pending receipt\n";
        echo "  - Try with a transaction that meets one of these conditions\n";
    }
    if ($isNotReceived && (!$transaction->originDepartment || !$transaction->originDepartment->head)) {
        echo "  - Origin department has no head assigned\n";
    }
    if ($isBeyondProcessing && (!$transaction->currentReviewer || !$transaction->currentReviewer->reviewer)) {
        echo "  - Current reviewer is not properly set\n";
    }
}

echo "\n=== Test Complete ===\n";
