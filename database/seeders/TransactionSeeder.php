<?php

namespace Database\Seeders;

use App\Models\AssignStaff;
use App\Models\Department;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $workflows = Workflow::where('status', true)->get();
        $departments = Department::where('status', true)->where('id', '!=', 1)->get();
        $users = User::where('type', '!=', 'Admin')->get();
        $staffMembers = AssignStaff::where('is_active', true)->get();

        if ($workflows->isEmpty() || $departments->isEmpty() || $users->isEmpty() || $staffMembers->isEmpty()) {
            $this->command->warn('Workflows, Departments, Users, or Staff not found. Skipping transaction seeding.');
            return;
        }

        // 5 in_progress transactions
        $this->createInProgressTransactions($workflows, $departments, $users, $staffMembers, 8);

        // 5 cancelled transactions
        $this->createCancelledTransactions($workflows, $departments, $users, $staffMembers, 4);

        // 3 returned to origin
        $this->createReturnedToOriginTransactions($workflows, $departments, $users, $staffMembers, 10);

        // 3 returned to previous
        $this->createReturnedToPreviousTransactions($workflows, $departments, $users, $staffMembers, 13);

        // 4 approved/completed transactions (two reviewers each)
        $this->createApprovedTransactions($workflows, $departments, $users, $staffMembers, 4);

        $this->command->info('Transaction seeding completed successfully.');
    }

    /**
     * Create in_progress transactions
     */
    private function createInProgressTransactions($workflows, $departments, $users, $staffMembers, $count)
    {
        for ($i = 0; $i < $count; $i++) {
            $workflow = $workflows->random();
            $originDept = $departments->random();
            $currentDept = $departments->random();
            $reviewer = $users->random();
            $staff = $staffMembers->random();
            $requesterStaff = $staffMembers->random();

            $transaction = Transaction::create([
                'transaction_code' => Transaction::generateTransactionCode(),
                'level_of_urgency' => collect(['normal', 'urgent'])->random(),
                'workflow_id' => $workflow->id,
                'total_workflow_steps' => count($workflow->workflow_config['steps']),
                'assign_staff_id' => $staff->id,
                'department_id' => $currentDept->id,
                'origin_department_id' => $originDept->id,
                'current_workflow_step' => 1,
                'transaction_status' => 'in_progress',
                'receiving_status' => 'received',
                'overall_processing_status' => 'on_time',
                'total_processing_minutes' => 0,
                'current_state' => $this->getCurrentState($workflow),
                'revision_number' => 1,
                'created_by' => $reviewer->id,
                'requested_by' => $reviewer->id,
                'requested_by_staff_id' => $requesterStaff->id,
                'submitted_at' => system_now(),
                'received_at' => system_now(),
            ]);

            // Create pending reviewer
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer->id,
                'department_id' => $currentDept->id,
                'requested_by' => $reviewer->id,
                'status' => 'pending',
                'due_date' => system_now()->addDays(3),
                'received_status' => 'received',
                'received_by' => $reviewer->id,
                'received_at' => system_now(),
                'started_processing_at' => system_now(),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 0,
                'processing_time_status' => 'on_time',
                'original_started_processing_at' => system_now(),
                'accumulated_processing_minutes' => 0,
                'revision_number' => 1,
            ]);
        }

        $this->command->info("Created $count in_progress transactions.");
    }

    /**
     * Create cancelled transactions
     */
    private function createCancelledTransactions($workflows, $departments, $users, $staffMembers, $count)
    {
        for ($i = 0; $i < $count; $i++) {
            $workflow = $workflows->random();
            $originDept = $departments->random();
            $currentDept = $departments->random();
            $reviewer = $users->random();
            $staff = $staffMembers->random();
            $requesterStaff = $staffMembers->random();

            $transaction = Transaction::create([
                'transaction_code' => Transaction::generateTransactionCode(),
                'level_of_urgency' => collect(['normal', 'urgent'])->random(),
                'workflow_id' => $workflow->id,
                'total_workflow_steps' => count($workflow->workflow_config['steps']),
                'assign_staff_id' => $staff->id,
                'department_id' => $currentDept->id,
                'origin_department_id' => $originDept->id,
                'current_workflow_step' => 1,
                'transaction_status' => 'cancelled',
                'receiving_status' => 'received',
                'overall_processing_status' => 'on_time',
                'total_processing_minutes' => 0,
                'current_state' => 'cancelled',
                'revision_number' => 1,
                'created_by' => $reviewer->id,
                'requested_by' => $reviewer->id,
                'requested_by_staff_id' => $requesterStaff->id,
                'submitted_at' => system_now(),
                'received_at' => system_now(),
                'completed_at' => system_now(),
            ]);

            // Create cancelled reviewer
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer->id,
                'department_id' => $currentDept->id,
                'requested_by' => $reviewer->id,
                'status' => 'cancelled',
                'due_date' => system_now()->addDays(3),
                'received_status' => 'received',
                'received_by' => $reviewer->id,
                'received_at' => system_now(),
                'started_processing_at' => system_now(),
                'action_taken_at' => system_now(),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 30,
                'processing_time_status' => 'on_time',
                'original_started_processing_at' => system_now(),
                'accumulated_processing_minutes' => 30,
                'revision_number' => 1,
            ]);
        }

        $this->command->info("Created $count cancelled transactions.");
    }

    /**
     * Create returned to origin transactions
     */
    private function createReturnedToOriginTransactions($workflows, $departments, $users, $staffMembers, $count)
    {
        for ($i = 0; $i < $count; $i++) {
            $workflow = $workflows->random();
            $originDept = $departments->random();
            $currentDept = $departments->random();
            $firstReviewer = $users->random();
            $secondReviewer = $users->random();
            $staff = $staffMembers->random();
            $requesterStaff = $staffMembers->random();

            $originDeptState = 'returned_to_' . strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($originDept->name)));

            $transaction = Transaction::create([
                'transaction_code' => Transaction::generateTransactionCode(),
                'level_of_urgency' => collect(['normal', 'urgent', 'highly_urgent'])->random(),
                'workflow_id' => $workflow->id,
                'total_workflow_steps' => count($workflow->workflow_config['steps']),
                'assign_staff_id' => $staff->id,
                'department_id' => $originDept->id,
                'origin_department_id' => $originDept->id,
                'current_workflow_step' => 1,
                'transaction_status' => 'in_progress',
                'receiving_status' => 'received',
                'overall_processing_status' => 'overdue',
                'total_processing_minutes' => 120,
                'current_state' => $originDeptState,
                'revision_number' => 2,
                'created_by' => $firstReviewer->id,
                'requested_by' => $firstReviewer->id,
                'requested_by_staff_id' => $requesterStaff->id,
                'submitted_at' => system_now()->subDays(2),
                'received_at' => system_now()->subDays(2),
            ]);

            // Create first (returning) reviewer — the one who initiated the return
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $firstReviewer->id,
                'department_id' => $currentDept->id,
                'requested_by' => $firstReviewer->id,
                'status' => 'returned',
                'due_date' => system_now()->subDays(2)->addDays(3),
                'received_status' => 'received',
                'received_by' => $firstReviewer->id,
                'received_at' => system_now()->subDays(2),
                'started_processing_at' => system_now()->subDays(2),
                'action_taken_at' => system_now()->subDays(1),
                'reviewed_at' => system_now()->subDays(1),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 120,
                'processing_time_status' => 'beyond_processing',
                'original_started_processing_at' => system_now()->subDays(2),
                'accumulated_processing_minutes' => 120,
                'has_been_returned' => true,
                'return_approved_by' => $secondReviewer->id,
                'return_reason' => 'Incorrect information provided',
                'return_type' => 'return_to_originator',
                'return_source' => 'from_next_step',
                'revision_number' => 1,
            ]);

            // Create second (pending) reviewer for returned transaction — origin awaiting resubmission
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $firstReviewer->id,
                'department_id' => $originDept->id,
                'requested_by' => $secondReviewer->id,
                'status' => 'pending',
                'due_date' => system_now()->addDays(3),
                'received_status' => 'received',
                'received_by' => $firstReviewer->id,
                'received_at' => system_now(),
                'started_processing_at' => system_now(),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 0,
                'processing_time_status' => 'on_time',
                'original_started_processing_at' => system_now(),
                'accumulated_processing_minutes' => 0,
                'is_processing_paused' => false,
                'revision_number' => 2,
                'selection_type' => 'origin',
                'return_source' => 'from_next_step',
            ]);
        }

        $this->command->info("Created $count returned to origin transactions.");
    }

    /**
     * Create returned to previous transactions
     */
    private function createReturnedToPreviousTransactions($workflows, $departments, $users, $staffMembers, $count)
    {
        for ($i = 0; $i < $count; $i++) {
            $workflow = $workflows->random();
            $originDept = $departments->random();
            $dept1 = $departments->random();
            $dept2 = $departments->random();
            $reviewer1 = $users->random();
            $reviewer2 = $users->random();
            $staff = $staffMembers->random();
            $requesterStaff = $staffMembers->random();

            $dept1State = 'returned_to_' . strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($dept1->name)));

            $transaction = Transaction::create([
                'transaction_code' => Transaction::generateTransactionCode(),
                'level_of_urgency' => collect(['normal', 'urgent', 'highly_urgent'])->random(),
                'workflow_id' => $workflow->id,
                'total_workflow_steps' => count($workflow->workflow_config['steps']),
                'assign_staff_id' => $staff->id,
                'department_id' => $dept1->id,
                'origin_department_id' => $originDept->id,
                'current_workflow_step' => 1,
                'transaction_status' => 'in_progress',
                'receiving_status' => 'received',
                'overall_processing_status' => 'overdue',
                'total_processing_minutes' => 180,
                'current_state' => $dept1State,
                'revision_number' => 2,
                'created_by' => $reviewer1->id,
                'requested_by' => $reviewer1->id,
                'requested_by_staff_id' => $requesterStaff->id,
                'submitted_at' => system_now()->subDays(3),
                'received_at' => system_now()->subDays(3),
            ]);

            // Create first (returning) reviewer — the one who initiated the return from a later step
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer2->id,
                'department_id' => $dept2->id,
                'requested_by' => $reviewer1->id,
                'status' => 'returned',
                'due_date' => system_now()->subDays(3)->addDays(3),
                'received_status' => 'received',
                'received_by' => $reviewer2->id,
                'received_at' => system_now()->subDays(3),
                'started_processing_at' => system_now()->subDays(3),
                'action_taken_at' => system_now()->subDays(2),
                'reviewed_at' => system_now()->subDays(2),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 180,
                'processing_time_status' => 'beyond_processing',
                'original_started_processing_at' => system_now()->subDays(3),
                'accumulated_processing_minutes' => 180,
                'has_been_returned' => true,
                'return_approved_by' => $reviewer2->id,
                'return_reason' => 'Requires further review and adjustment',
                'return_type' => 'return_to_previous',
                'return_source' => 'from_later_step',
                'revision_number' => 1,
            ]);

            // Create second (pending) reviewer for returned to previous — awaiting re-review at previous step
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer1->id,
                'department_id' => $dept1->id,
                'requested_by' => $reviewer2->id,
                'status' => 'pending',
                'due_date' => system_now()->addDays(3),
                'received_status' => 'received',
                'received_by' => $reviewer1->id,
                'received_at' => system_now(),
                'started_processing_at' => system_now(),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => 0,
                'processing_time_status' => 'on_time',
                'original_started_processing_at' => system_now(),
                'accumulated_processing_minutes' => 0,
                'is_processing_paused' => false,
                'revision_number' => 2,
                'selection_type' => 'previous',
                'previous_reviewer_id' => $reviewer1->id,
                'return_source' => 'from_later_step',
            ]);
        }

        $this->command->info("Created $count returned to previous transactions.");
    }

    /**
     * Create approved transactions
     */
    private function createApprovedTransactions($workflows, $departments, $users, $staffMembers, $count)
    {
        $processingStatuses = ['on_time', 'overdue'];
        
        for ($i = 0; $i < $count; $i++) {
            $workflow = $workflows->random();
            $originDept = $departments->random();
            $currentDept = $departments->random();
            $reviewer1 = $users->random();
            $reviewer2 = $users->random();
            $staff = $staffMembers->random();
            $requesterStaff = $staffMembers->random();
            
            $processingStatus = $processingStatuses[$i % 2];
            $totalMinutes = ($processingStatus === 'overdue') ? 180 : 110;
            $actualMin1 = ($processingStatus === 'overdue') ? 100 : 60;
            $actualMin2 = ($processingStatus === 'overdue') ? 85 : 50;

            $transaction = Transaction::create([
                'transaction_code' => Transaction::generateTransactionCode(),
                'level_of_urgency' => collect(['normal', 'urgent', 'highly_urgent'])->random(),
                'workflow_id' => $workflow->id,
                'total_workflow_steps' => count($workflow->workflow_config['steps']),
                'assign_staff_id' => $staff->id,
                'department_id' => $currentDept->id,
                'origin_department_id' => $originDept->id,
                'current_workflow_step' => 2,
                'transaction_status' => 'completed',
                'receiving_status' => 'received',
                'overall_processing_status' => $processingStatus,
                'total_processing_minutes' => $totalMinutes,
                'current_state' => 'completed',
                'revision_number' => 1,
                'created_by' => $reviewer1->id,
                'requested_by' => $reviewer1->id,
                'requested_by_staff_id' => $requesterStaff->id,
                'submitted_at' => system_now()->subDays(5),
                'received_at' => system_now()->subDays(5),
                'completed_at' => system_now()->subDays(1),
            ]);

            // Create first approved reviewer
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer1->id,
                'department_id' => $originDept->id,
                'requested_by' => $reviewer1->id,
                'status' => 'approved',
                'due_date' => system_now()->subDays(5)->addDays(3),
                'received_status' => 'received',
                'received_by' => $reviewer1->id,
                'received_at' => system_now()->subDays(5),
                'started_processing_at' => system_now()->subDays(5),
                'action_taken_at' => system_now()->subDays(4),
                'reviewed_at' => system_now()->subDays(4),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => $actualMin1,
                'processing_time_status' => $processingStatus,
                'original_started_processing_at' => system_now()->subDays(5),
                'accumulated_processing_minutes' => $actualMin1,
                'revision_number' => 1,
            ]);

            // Create second approved reviewer
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $reviewer2->id,
                'department_id' => $currentDept->id,
                'requested_by' => $reviewer1->id,
                'status' => 'approved',
                'due_date' => system_now()->subDays(3)->addDays(3),
                'received_status' => 'received',
                'received_by' => $reviewer2->id,
                'received_at' => system_now()->subDays(3),
                'started_processing_at' => system_now()->subDays(3),
                'action_taken_at' => system_now()->subDays(1),
                'reviewed_at' => system_now()->subDays(1),
                'expected_processing_minutes' => 60,
                'actual_processing_minutes' => $actualMin2,
                'processing_time_status' => $processingStatus,
                'original_started_processing_at' => system_now()->subDays(3),
                'accumulated_processing_minutes' => $actualMin2,
                'revision_number' => 1,
            ]);
        }

        $this->command->info("Created $count approved/completed transactions.");
    }

    /**
     * Get the current state based on workflow
     */
    private function getCurrentState($workflow): string
    {
        $steps = $workflow->workflow_config['steps'] ?? [];
        if (!empty($steps)) {
            $firstStep = $steps[0];
            $deptName = $firstStep['department_name'] ?? 'Department';
            $sanitized = strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($deptName)));
            return "pending_{$sanitized}_review";
        }
        return 'pending_review';
    }
}
