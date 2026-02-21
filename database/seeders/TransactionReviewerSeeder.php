<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Database\Seeder;

class TransactionReviewerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $transactions = Transaction::all();
        $users = User::where('type', '!=', 'Admin')->get();
        $departments = Department::where('status', true)->where('id', '!=', 1)->get();

        if ($transactions->isEmpty() || $users->isEmpty() || $departments->isEmpty()) {
            $this->command->warn('Transactions, Users, or Departments not found. Skipping transaction reviewer seeding.');
            return;
        }

        $reviewerCount = 0;

        foreach ($transactions as $transaction) {
            // Add additional reviewers based on transaction status
            if ($transaction->transaction_status === 'in_progress') {
                $reviewerCount += $this->addPendingReviewers($transaction, $users, $departments, 2);
            } elseif ($transaction->transaction_status === 'completed') {
                $reviewerCount += $this->addApprovedReviewers($transaction, $users, $departments, 1);
            } elseif ($transaction->transaction_status === 'cancelled') {
                // Already has 1 cancelled reviewer, add 1 more pending before cancellation
                $reviewerCount += $this->addPendingReviewers($transaction, $users, $departments, 1);
            }
        }

        // Add some return to origin reviewers
        $reviewerCount += $this->addReturnToOriginReviewers($transactions, $users, 2);

        $this->command->info("Created {$reviewerCount} additional transaction reviewers.");
    }

    /**
     * Add pending reviewers to a transaction
     */
    private function addPendingReviewers(Transaction $transaction, $users, $departments, $count): int
    {
        $createdCount = 0;

        for ($i = 0; $i < $count; $i++) {
            $reviewer = $users->random();
            $dept = $departments->random();

            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer->id,
                'department_id' => $dept->id,
                'requested_by' => $reviewer->id,
                'status' => 'pending',
                'due_date' => now()->addDays(rand(1, 5)),
                'received_status' => rand(0, 1) ? 'received' : 'pending',
                'received_by' => rand(0, 1) ? $reviewer->id : null,
                'received_at' => rand(0, 1) ? now()->subDays(rand(0, 2)) : null,
                'started_processing_at' => rand(0, 1) ? now()->subDays(rand(0, 1)) : null,
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 0,
                'processing_time_status' => 'on_time',
                'original_started_processing_at' => now()->subDays(rand(0, 2)),
                'accumulated_processing_minutes' => 0,
                'revision_number' => 1,
            ]);

            $createdCount++;
        }

        return $createdCount;
    }

    /**
     * Add approved reviewers to a transaction
     */
    private function addApprovedReviewers(Transaction $transaction, $users, $departments, $count): int
    {
        $createdCount = 0;

        for ($i = 0; $i < $count; $i++) {
            $reviewer = $users->random();
            $dept = $departments->random();
            $processingStatus = rand(0, 1) ? 'on_time' : 'overdue';
            $actualMinutes = ($processingStatus === 'overdue') ? rand(80, 150) : rand(40, 75);

            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer->id,
                'department_id' => $dept->id,
                'requested_by' => $reviewer->id,
                'status' => 'approved',
                'due_date' => now()->subDays(rand(3, 7)),
                'received_status' => 'received',
                'received_by' => $reviewer->id,
                'received_at' => now()->subDays(rand(2, 6)),
                'started_processing_at' => now()->subDays(rand(2, 6)),
                'action_taken_at' => now()->subDays(rand(0, 2)),
                'reviewed_at' => now()->subDays(rand(0, 2)),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => $actualMinutes,
                'processing_time_status' => $processingStatus,
                'original_started_processing_at' => now()->subDays(rand(2, 6)),
                'accumulated_processing_minutes' => $actualMinutes,
                'revision_number' => 1,
            ]);

            $createdCount++;
        }

        return $createdCount;
    }

    /**
     * Add return to origin reviewers to in-progress transactions
     */
    private function addReturnToOriginReviewers($transactions, $users, $count): int
    {
        $createdCount = 0;
        $inProgressTransactions = $transactions->where('transaction_status', 'in_progress')->take($count);

        foreach ($inProgressTransactions as $transaction) {
            $reviewer = $users->random();

            // Create returned reviewer (marked as returned)
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer->id,
                'department_id' => $transaction->origin_department_id,
                'requested_by' => $reviewer->id,
                'status' => 'returned',
                'due_date' => now()->addDays(3),
                'received_status' => 'received',
                'received_by' => $reviewer->id,
                'received_at' => now(),
                'started_processing_at' => now(),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 0,
                'processing_time_status' => 'on_time',
                'original_started_processing_at' => now(),
                'accumulated_processing_minutes' => 0,
                'is_processing_paused' => false,
                'revision_number' => 2,
                'selection_type' => 'origin',
                'has_been_returned' => true,
                'return_type' => 'return_to_originator',
                'return_source' => 'from_next_step',
            ]);

            $createdCount++;
        }

        return $createdCount;
    }
}


