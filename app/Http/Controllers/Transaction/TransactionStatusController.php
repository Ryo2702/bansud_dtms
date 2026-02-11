<?php

namespace App\Http\Controllers\Transaction;

use App\Helpers\NotificationHelper;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionLog;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\Transaction\TrasactionService;
use App\Traits\Transaction\AuthorizesTransactionActions;
use App\Traits\TransactionReview\CalculatesProcessingTime;
use Illuminate\Http\Request;

class TransactionStatusController extends Controller
{
    use AuthorizesTransactionActions;
    use CalculatesProcessingTime;

    public function __construct(
        protected TrasactionService $transactionService
    ) {}

    /**
     * Cancel a transaction
     */
    public function cancel(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        // Admin can cancel any transaction, otherwise check if user is the creator
        $this->authorizeTransactionAccess($user, $transaction, 'cancel');

        // Check if transaction is in_progress
        if ($transaction->transaction_status !== 'in_progress') {
            return redirect()->back()
                ->with('error', 'Only in-progress transactions can be cancelled.');
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $transaction->update([
            'transaction_status' => 'cancelled',
        ]);

        // Log the cancellation
        TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => 'in_progress',
            'to_state' => 'cancelled',
            'action' => 'cancel',
            'action_by' => $user->id,
            'remarks' => $validated['reason'],
        ]);

        // Send notification when transaction is cancelled
        NotificationHelper::notifyTransactionCancelled(
            $transaction,
            $user,
            $validated['reason']
        );

        return redirect()->route('transactions.list')
            ->with('success', 'Transaction has been cancelled successfully.');
    }

    /**
     * Confirm that a completed transaction has been received
     */
    public function confirmReceived(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        // Admin can confirm any transaction, otherwise check if user belongs to the origin department
        $this->authorizeDepartmentAccess($user, $transaction->origin_department_id, 'confirm receipt of');

        // Check if transaction is completed and pending receiving
        if ($transaction->transaction_status !== 'completed' || $transaction->receiving_status !== 'pending') {
            return redirect()->back()
                ->with('error', 'This transaction cannot be confirmed at this time.');
        }

        // Update receiving status to received
        $transaction->update([
            'receiving_status' => 'received',
            'received_at' => system_now(),
        ]);

        // Log the final confirmation
        TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $transaction->current_state,
            'to_state' => 'completed',
            'action' => 'confirm_received',
            'action_by' => $user->id,
            'remarks' => 'Transaction received and confirmed by origin department.',
        ]);

        return redirect()->back()
            ->with('success', 'Transaction has been marked as received and is now fully completed.');
    }

    /**
     * Mark a completed transaction as not received
     */
    public function markNotReceived(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        // Admin can update any transaction, otherwise check if user belongs to the origin department
        $this->authorizeDepartmentAccess($user, $transaction->origin_department_id, 'update');

        // Check if transaction is completed and pending receiving
        if ($transaction->transaction_status !== 'completed' || $transaction->receiving_status !== 'pending') {
            return redirect()->back()
                ->with('error', 'This transaction cannot be updated at this time.');
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $transaction->update([
            'receiving_status' => 'not_received',
        ]);

        // Optionally log the reason
        TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => 'completed',
            'to_state' => 'not_received',
            'action' => 'mark_not_received',
            'action_by' => $user->id,
            'remarks' => $validated['reason'],
        ]);

        return redirect()->back()
            ->with('success', 'Transaction has been marked as not received.');
    }

    /**
     * Creator resubmits a rejected transaction to continue the workflow
     */
    public function creatorResubmit(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        // Admin can resubmit any transaction, otherwise verify the user is the creator
        $this->authorizeTransactionAccess($user, $transaction, 'resubmit');

        // Verify the transaction is in a returned state
        if (!str_starts_with($transaction->current_state, 'returned_to_')) {
            return redirect()->back()
                ->with('error', 'This transaction is not in a state that can be resubmitted.');
        }

        // Get the last returned reviewer to find the department to resubmit to
        $lastReturnedReviewer = $transaction->reviewers()
            ->where('status', 're_submit')
            ->latest('reviewed_at')
            ->first();

        if (!$lastReturnedReviewer) {
            return redirect()->back()
                ->with('error', 'Unable to find resubmission information.');
        }

        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $returningDepartmentStep = null;
        $returningStep = null;

        // Check the return type to determine where to send the transaction
        if ($lastReturnedReviewer->return_type === 'return_to_originator') {
            // Return to originator means start from Step 1
            $returningDepartmentStep = 1;
            $returningStep = $steps[0];
        } else {
            // For return_to_previous or other return types, go back to the department that returned it
            foreach ($steps as $index => $step) {
                if (isset($step['department_id']) && $step['department_id'] == $lastReturnedReviewer->department_id) {
                    $returningDepartmentStep = $index + 1; // 1-indexed
                    $returningStep = $step;
                    break;
                }
            }
        }

        if (!$returningDepartmentStep || !$returningStep) {
            return redirect()->back()
                ->with('error', 'Unable to determine the correct workflow step.');
        }

        // Execute the resubmit action through workflow engine
        try {
            $this->transactionService->executeAction(
                $transaction,
                'resubmit',
                $user,
                'Transaction resubmitted after corrections by creator.'
            );

            // Determine the target department for resubmission
            $targetDepartmentId = $returningStep['department_id'];
            
            // Create a new reviewer entry for the target department
            $nextReviewerUser = null;

            // For return to originator, start fresh at Step 1
            // For return to previous, try to use the same reviewer who returned it
            if ($lastReturnedReviewer->return_type === 'return_to_originator') {
                // Get the head of Step 1 department
                $nextReviewerUser = User::where('department_id', $targetDepartmentId)
                    ->where('type', 'Head')
                    ->first();
            } else {
                // Try to use the same reviewer who returned it
                if ($lastReturnedReviewer->reviewer_id) {
                    $nextReviewerUser = User::find($lastReturnedReviewer->reviewer_id);
                }

                if (!$nextReviewerUser) {
                    $nextReviewerUser = User::where('department_id', $targetDepartmentId)
                        ->where('type', 'Head')
                        ->first();
                }
            }

            if ($nextReviewerUser) {
                // Find the previous reviewer (the one who approved before the target department)
                $previousApprovedReviewer = null;
                $returningStepIndex = $returningDepartmentStep - 1; // Convert to 0-based index

                // For return to originator (Step 1), there's no previous approved reviewer
                // For other steps, look for the approved reviewer from the step before
                if ($returningStepIndex > 0 && $lastReturnedReviewer->return_type !== 'return_to_originator') {
                    $previousStepIndex = $returningStepIndex - 1;
                    if (isset($steps[$previousStepIndex])) {
                        $previousDeptId = $steps[$previousStepIndex]['department_id'];
                        $previousApprovedReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
                            ->where('department_id', $previousDeptId)
                            ->where('status', 'approved')
                            ->latest('reviewed_at')
                            ->first();
                    }
                }

                $expectedMinutes = $returningStep['expected_processing_minutes'] ?? 30;
                $reviewer = TransactionReviewer::create([
                    'transaction_id' => $transaction->id,
                    'reviewer_id' => $nextReviewerUser->id,
                    'department_id' => $nextReviewerUser->department_id,
                    'requested_by' => $transaction->requested_by ?? $transaction->created_by,
                    'status' => 'pending',
                    'received_status' => 'pending',
                    'due_date' => $this->calculateReviewerDueDate($transaction, $expectedMinutes),
                    'expected_processing_minutes' => $expectedMinutes,
                    'iteration_number' => ($lastReturnedReviewer->iteration_number ?? 1) + 1,
                    'previous_reviewer_id' => $previousApprovedReviewer ? $previousApprovedReviewer->reviewer_id : null,
                ]);

                // Set grace period for the resubmitted reviewer
                \App\Services\GracePeriodService::setGracePeriodForReviewer($reviewer);

                // Update transaction to the correct step and department
                $transaction->update([
                    'department_id' => $nextReviewerUser->department_id,
                    'current_workflow_step' => $returningDepartmentStep,
                ]);

                // Send notification to the reviewer
                NotificationHelper::notifyNewReview($transaction, $nextReviewerUser, $reviewer);
            }

            return redirect()->route('transactions.list', ['tab' => 'in_progress'])
                ->with('success', 'Transaction resubmitted successfully and sent back for review.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to resubmit transaction: ' . $e->getMessage());
        }
    }
}
