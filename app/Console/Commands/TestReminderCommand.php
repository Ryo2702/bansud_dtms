<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class TestReminderCommand extends Command
{
    protected $signature = 'test:reminder {transaction_id}';
    protected $description = 'Test the reminder functionality for a specific transaction';

    public function handle()
    {
        $transactionId = $this->argument('transaction_id');

        $transaction = Transaction::with(['originDepartment.head', 'currentReviewer.reviewer', 'creator'])
            ->find($transactionId);

        if (!$transaction) {
            $this->error("Transaction #{$transactionId} not found.");
            return 1;
        }

        $this->info("Testing reminder for Transaction: {$transaction->transaction_code}");
        $this->info("Created by: {$transaction->creator->name}");

        // Simulate the controller logic
        $user = $transaction->creator; // Assuming creator is the one sending reminder

        $this->info("\nChecking authorization...");
        if ($user->id !== $transaction->created_by) {
            $this->error("User is not authorized to send reminders for this transaction.");
            return 1;
        }
        $this->info("✓ Authorization passed");

        // Load relationships
        $transaction->load(['originDepartment.head', 'currentReviewer.reviewer']);

        $this->info("\nDetermining recipients...");
        $recipients = [];
        $reminderType = '';

        $isBeyondProcessing = $transaction->due_date && $transaction->due_date->isPast();
        $isNotReceived = $transaction->receiving_status === 'pending' && $transaction->transaction_status === 'completed';

        $this->info("Is Beyond Processing: " . ($isBeyondProcessing ? 'YES' : 'NO'));
        $this->info("Is Not Received: " . ($isNotReceived ? 'YES' : 'NO'));

        if ($isNotReceived) {
            if ($transaction->originDepartment && $transaction->originDepartment->head) {
                $recipients[] = $transaction->originDepartment->head;
                $reminderType = 'not_received';
                $this->info("✓ Recipient: Origin Department Head - {$transaction->originDepartment->head->name}");
            }
        } elseif ($isBeyondProcessing) {
            $currentReviewer = $transaction->currentReviewer;
            if ($currentReviewer && $currentReviewer->reviewer) {
                $recipients[] = $currentReviewer->reviewer;
                $reminderType = 'overdue';
                $this->info("✓ Recipient: Current Reviewer - {$currentReviewer->reviewer->name}");
            }
        }

        if (empty($recipients)) {
            $this->error("\n✗ No recipients found for this reminder.");
            return 1;
        }

        $this->info("\nCreating notifications...");
        try {
            foreach ($recipients as $recipient) {
                \App\Helpers\NotificationHelper::notifyTransactionReminder(
                    $transaction,
                    $recipient,
                    $reminderType,
                    $user
                );

                // Get the last notification ID
                $notification = \App\Models\Notification::where('user_id', $recipient->id)
                    ->where('transaction_id', $transaction->id)
                    ->latest()
                    ->first();

                $this->info("✓ Notification created: ID {$notification->id}");
            }

            $this->info("\nCreating transaction log...");
            $log = \App\Models\TransactionLog::create([
                'transaction_id' => $transaction->id,
                'from_state' => $transaction->current_state,
                'to_state' => $transaction->current_state,
                'action' => 'send_reminder',
                'action_by' => $user->id,
                'remarks' => "Reminder sent: " . ($reminderType === 'overdue' ? 'Transaction overdue' : 'Receipt pending'),
            ]);

            $this->info("✓ Transaction log created: ID {$log->id}");

            $this->info("\n" . str_repeat('=', 50));
            $this->info("✓ SUCCESS! Reminder sent to " . count($recipients) . " recipient(s)");
            $this->info(str_repeat('=', 50));

            return 0;

        } catch (\Exception $e) {
            $this->error("\n✗ Error: " . $e->getMessage());
            $this->error("\nStack trace:");
            $this->error($e->getTraceAsString());
            return 1;
        }
    }
}
