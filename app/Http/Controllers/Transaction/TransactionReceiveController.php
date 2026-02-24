<?php

namespace App\Http\Controllers\Transaction;

use App\Actions\TransactionReview\ReceiveTransactionAction;
use App\Actions\TransactionReview\ResubmitTransactionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionReview\ReceiveTransactionRequest;
use App\Http\Requests\TransactionReview\NextReviewerReceiveRequest;
use App\Models\TransactionReviewer;
use App\Repositories\TransactionReviewerRepository;
use App\Traits\Transaction\AuthorizesTransactionActions;
use App\Traits\TransactionReview\ValidatesReviewerAuthorization;
use Illuminate\Http\Request;

class TransactionReceiveController extends Controller
{
    use AuthorizesTransactionActions;
    use ValidatesReviewerAuthorization;

    public function __construct(
        protected ReceiveTransactionAction $receiveAction,
        protected ResubmitTransactionAction $resubmitAction,
        protected TransactionReviewerRepository $reviewerRepository
    ) {}

    /**
     * Mark transaction as received or not received
     */
    public function receive(ReceiveTransactionRequest $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();
        if (!$this->canReceiveTransactions($user) && $reviewer->reviewer_id !== $user->id) {
            return back()->with('error', 'Only admins, department heads or staff can receive transactions.');
        }

        if (!$this->canAccessDepartment($user, $reviewer->reviewer->department_id)) {
            return back()->with('error', 'You can only receive transactions assigned to your department.');
        }

        // Check if review is still pending
        if ($reviewer->status !== 'pending') {
            return back()->with('error', 'This review has already been processed.');
        }
        if ($this->checkNonWorkingDay($reviewer)) {
            return redirect()->back()
                ->with('error', 'Transactions cannot be received on non-working days (weekends and holidays) for office days workflows. Please come back on the next working day.');
        }

        $validated = $request->validated();

        try {
            $result = $this->receiveAction->execute($reviewer, $user, $validated);

            $message = $result['received_status'] === 'received'
                ? "Transaction marked as received by {$result['receiver_name']} successfully."
                : 'Transaction marked as not received.';

            // If the creator is receiving their own returned transaction, redirect back to the
            // returned tab so they can immediately see and click the Review button.
            if ($reviewer->reviewer_id === $user->id && $reviewer->transaction->created_by === $user->id) {
                return redirect()->route('transactions.list', ['tab' => 'returned'])->with('success', $message);
            }

            return redirect()->route('transactions.reviews.index')->with('success', $message);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mark transaction as received/not received for the next reviewer
     */
    public function nextReviewerReceive(NextReviewerReceiveRequest $request, TransactionReviewer $reviewer)
    {
        // Ensure the current user is the assigned reviewer for current step
        if ($reviewer->reviewer_id !== $request->user()->id) {
            abort(403, 'You are not authorized to receive this transaction for the next reviewer.');
        }

        // Ensure the review is still pending
        if ($reviewer->status !== 'pending') {
            return back()->with('error', 'This review has already been processed.');
        }

        // Ensure the transaction has been received
        if ($reviewer->received_status !== 'received') {
            return back()->with('error', 'You must receive this transaction before marking for next reviewer.');
        }

        $validated = $request->validated();

        // Get the next reviewer
        $transaction = $reviewer->transaction;
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step;

        if ($currentStep >= count($steps)) {
            return back()->with('error', 'This is the last step. No next reviewer available.');
        }

        // Create or update the next reviewer record
        $nextStep = $steps[$currentStep]; // Current step (0-indexed, current_workflow_step is 1-indexed)
        $nextDepartmentId = $nextStep['department_id'];
        $nextReviewerUser = $this->reviewerRepository->findDepartmentReviewerUser($nextDepartmentId);

        if ($nextReviewerUser) {
            // Find existing next reviewer or create new one
            $nextReviewer = $this->reviewerRepository->findPendingReviewerForTransaction($transaction, $nextReviewerUser->id);

            if ($nextReviewer) {
                $nextStepConfig = $steps[$currentStep] ?? null;
                $updates = [
                    'received_status' => $validated['received_status'],
                    'received_by' => $request->user()->id,
                    'received_at' => system_now(),
                ];

                if ($validated['received_status'] === 'received') {
                    $now = system_now();

                    // Set original_started_processing_at only if this is the first time
                    if (!$nextReviewer->original_started_processing_at) {
                        $updates['original_started_processing_at'] = $now;
                    }

                    // Always set started_processing_at to current time when receiving
                    // This ensures fresh processing timer, not inherited from previous
                    $updates['started_processing_at'] = $now;

                    // Get expected processing time from step config
                    $updates['expected_processing_minutes'] = $nextStepConfig['expected_processing_minutes']
                        ?? $nextStepConfig['processing_time']
                        ?? 30;

                    if ($nextStepConfig) {
                        $updates['due_date'] = $now->copy()->addMinutes(
                            $updates['expected_processing_minutes']
                        );
                        $updates['is_overdue'] = false;
                    }

                    // Resume processing if it was paused
                    if ($nextReviewer->is_processing_paused) {
                        $processingTimeService = app(\App\Services\ProcessingTimeService::class);
                        $processingTimeService->resumeProcessing($nextReviewer);
                    }
                }

                $nextReviewer->update($updates);
            }
        }

        $message = $validated['received_status'] === 'received'
            ? 'Next reviewer marked as ready to receive.'
            : 'Next reviewer marked as not ready.';

        return back()->with('success', $message);
    }

    /**
     * Resubmit a transaction after corrections (for resubmissions)
     */
    public function resubmit(Request $request, TransactionReviewer $reviewer)
    {
        // Check if user is authorized (must be admin, head or staff)
        $user = $request->user();
        if (!$this->canReceiveTransactions($user)) {
            return back()->with('error', 'Only admins, department heads or staff can resubmit transactions.');
        }

        // Admin can resubmit from any department, others must be from same department
        if (!$this->canAccessDepartment($user, $reviewer->reviewer->department_id)) {
            return back()->with('error', 'You can only resubmit transactions assigned to your department.');
        }

        // Check if workflow uses office_days and if today is a non-working day
        if ($this->checkNonWorkingDay($reviewer)) {
            return redirect()->back()
                ->with('error', 'Transactions cannot be resubmitted/received on non-working days (weekends and holidays) for office days workflows. Please come back on the next working day.');
        }

        // Verify the status is re_submit or returned (awaiting resubmission)
        // If status is pending but it's a resubmission (revision > 1), allow if receiving not yet confirmed
        if ($reviewer->status === 'pending') {
             if ($reviewer->revision_number <= 1 && $reviewer->iteration_number <= 1 && empty($reviewer->return_source)) {
                 return back()->with('error', 'This transaction is not in resubmission status.');
             }
             // For pending resubmissions, we allow this action as a way to confirm receipt
        } elseif (!in_array($reviewer->status, ['re_submit', 'returned'])) {
            return back()->with('error', 'This transaction is not in resubmission status.');
        }
        
        if ($reviewer->revision_number <= 1 && $reviewer->iteration_number <= 1 && empty($reviewer->return_source) && !in_array($reviewer->status, ['returned', 're_submit'])) {
            return back()->with('error', 'This action is only available for resubmissions.');
        }

        $validated = $request->validate([
            'resubmission_category' => 'required|string|in:documents_completed,information_corrected,signatures_completed,compliance_resolved,budget_addressed,policy_adhered,technical_fixed,other',
            'remarks' => 'nullable|string',
        ]);

        try {
            $this->resubmitAction->execute($reviewer, $user, $validated);

            return back()->with('success', 'Transaction resubmitted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to resubmit transaction: ' . $e->getMessage());
        }
    }
}
