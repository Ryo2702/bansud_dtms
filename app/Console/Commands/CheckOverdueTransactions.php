<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Helpers\NotificationHelper;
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
    protected $description = 'Check for overdue transactions and send notifications to pending reviewers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for overdue transactions...');
        
        // Get all transactions with pending reviewers
        $transactions = Transaction::whereHas('reviewers', function ($query) {
            $query->where('status', 'pending');
        })->get();
        
        $overdueCount = 0;
        $notificationsSent = 0;
        
        foreach ($transactions as $transaction) {
            // Check if transaction is overdue
            if ($transaction->due_date && $transaction->due_date->isPast()) {
                $this->line("Transaction {$transaction->transaction_code} is overdue");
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
                            ->where('created_at', '>=', Carbon::now()->subDay())
                            ->first();
                        
                        if (!$existingNotification) {
                            NotificationHelper::notifyTransactionOverdue($transaction, $reviewerUser, $reviewer);
                            $notificationsSent++;
                            $this->info("  - Sent overdue notification to {$reviewerUser->name} ({$reviewer->department->name})");
                        } else {
                            $this->line("  - Overdue notification already sent to {$reviewerUser->name} in last 24 hours");
                        }
                    }
                }
            }
        }
        
        $this->info("\nSummary:");
        $this->info("Total transactions checked: {$transactions->count()}");
        $this->info("Overdue transactions found: {$overdueCount}");
        $this->info("Notifications sent: {$notificationsSent}");
        
        return 0;
    }
}
