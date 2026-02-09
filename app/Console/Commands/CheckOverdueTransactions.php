<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Helpers\NotificationHelper;
use App\Services\TimeController;
use Illuminate\Console\Command;
use Carbon\Carbon;

class CheckOverdueTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transactions:check-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for transactions beyond time processing and send notifications to pending reviewers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for transactions beyond time processing...');

        // Get all transactions with pending reviewers
        $transactions = Transaction::whereHas('reviewers', function ($query) {
            $query->where('status', 'pending');
        })->get();

        $overdueCount = 0;
        $notificationsSent = 0;

        foreach ($transactions as $transaction) {
            // Check if transaction is overdue
            if ($transaction->due_date && is_past($transaction->due_date)) {
                $this->line("Transaction {$transaction->transaction_code} is beyond time processing");
                $overdueCount++;

                // Get pending reviewers
                $pendingReviewers = $transaction->reviewers()
                    ->where('status', 'pending')
                    ->get();

                foreach ($pendingReviewers as $reviewer) {
                    // Get the user for this reviewer
                    $reviewerUser = \App\Models\User::where('department_id', $reviewer->department_id)->first();

                    if ($reviewerUser) {
                        // Check if overdue notification already sent in last 24 hours
                        $existingNotification = \App\Models\Notification::where('user_id', $reviewerUser->id)
                            ->where('transaction_id', $transaction->id)
                            ->where('type', 'overdue')
                            ->where('created_at', '>=', TimeController::now()->subDay())
                            ->first();

                        if (!$existingNotification) {
                            NotificationHelper::notifyTransactionOverdue($transaction, $reviewerUser, $reviewer);
                            $notificationsSent++;
                            $this->info("  - Sent beyond time processing notification to {$reviewerUser->name} ({$reviewer->department->name})");
                        } else {
                            $this->line("  - Beyond time processing notification already sent to {$reviewerUser->name} in last 24 hours");
                        }
                    }
                }
            }
        }

        $this->info("\nSummary:");
        $this->info("Total transactions checked: {$transactions->count()}");
        $this->info("Transactions beyond time processing found: {$overdueCount}");
        $this->info("Notifications sent: {$notificationsSent}");

        return 0;
    }
}
