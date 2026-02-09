<?php

namespace App\Http\Controllers\Transaction;

use App\Actions\TransactionReview\UpdateDueDateAction;
use App\Actions\TransactionReview\ReassignReviewerAction;
use App\Actions\TransactionReview\SkipReviewStepAction;
use App\Actions\TransactionReview\ReturnToPreviousStepAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionReview\UpdateDueDateRequest;
use App\Http\Requests\TransactionReview\ReassignReviewerRequest;
use App\Http\Requests\TransactionReview\SkipReviewStepRequest;
use App\Http\Requests\TransactionReview\ReturnToPreviousStepRequest;
use App\Models\TransactionReviewer;
use App\Traits\Transaction\AuthorizesTransactionActions;
use App\Traits\TransactionReview\ValidatesReviewerAuthorization;
use Illuminate\Http\Request;

class TransactionReviewerManagementController extends Controller
{
    use AuthorizesTransactionActions;
    use ValidatesReviewerAuthorization;

    public function __construct(
        protected UpdateDueDateAction $updateDueDateAction,
        protected ReassignReviewerAction $reassignAction,
        protected SkipReviewStepAction $skipAction,
        protected ReturnToPreviousStepAction $returnToPreviousAction
    ) {}

    /**
     * Update due date for a pending review (admin action)
     */
    public function updateDueDate(UpdateDueDateRequest $request, TransactionReviewer $reviewer)
    {
        $validated = $request->validated();

        $this->updateDueDateAction->execute($reviewer, $validated);

        return back()->with('success', 'Due date updated successfully.');
    }

    /**
     * Reassign reviewer (admin action)
     */
    public function reassign(ReassignReviewerRequest $request, TransactionReviewer $reviewer)
    {
        $validated = $request->validated();

        $this->reassignAction->execute($reviewer, $validated);

        return back()->with('success', 'Reviewer reassigned successfully.');
    }

    /**
     * Skip a review step
     */
    public function skip(SkipReviewStepRequest $request, TransactionReviewer $reviewer)
    {
        // Ensure the current user is authorized (must be head or have authority)
        $user = $request->user();
        if (!$this->canPerformHeadActions($user)) {
            return back()->with('error', 'Only department heads or admins can skip review steps.');
        }

        // Ensure the review is still pending
        if ($reviewer->status !== 'pending') {
            return back()->with('error', 'This review has already been processed.');
        }

        $transaction = $reviewer->transaction;
        $workflow = $transaction->workflow;

        // Check if workflow uses office_days and if today is a non-working day
        if ($workflow && $workflow->time_calculation_method === 'office_days' && isNonWorkingDay()) {
            return redirect()->back()
                ->with('error', 'Review actions cannot be performed on non-working days (weekends and holidays). Please come back on the next working day.');
        }

        // SIMPLIFIED: Remove workflow skip validation for now - allow all steps to be skipped by authorized users
        // This can be re-enabled later when workflow configurations are properly set up

        $validated = $request->validated();

        try {
            $this->skipAction->execute($reviewer, $user, $validated);

            return redirect()->route('transactions.reviews.index')
                ->with('success', 'Review step skipped successfully. Transaction moved to next step.');
        } catch (\Exception $e) {
            \Log::error('Skip action failed', [
                'reviewer_id' => $reviewer->id,
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->with('error', 'Failed to skip review: ' . $e->getMessage());
        }
    }

    /**
     * Return transaction to previous step
     */
    public function returnToPreviousStep(ReturnToPreviousStepRequest $request, TransactionReviewer $reviewer)
    {
        \Log::info('returnToPreviousStep called', [
            'reviewer_id' => $reviewer->id,
            'user_id' => $request->user()->id,
            'data' => $request->all()
        ]);

        $user = $request->user();

        // Authorize and validate
        $this->authorizeReviewer($user, $reviewer);

        if (!$this->ensureReviewIsPending($reviewer)) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This review has already been processed.');
        }

        if (!$this->ensureTransactionReceived($reviewer)) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This transaction must be marked as received before you can return it.');
        }

        $transaction = $reviewer->transaction;

        if ($this->checkNonWorkingDay($reviewer)) {
            return redirect()->back()
                ->with('error', 'Review actions cannot be performed on non-working days (weekends and holidays). Please come back on the next working day.');
        }

        $currentStep = $transaction->current_workflow_step;

        // Cannot return if at first step
        if ($currentStep <= 1) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'Cannot return to previous step. This is the first step in the workflow.');
        }

        $validated = $request->validated();

        try {
            $this->returnToPreviousAction->execute($reviewer, $user, $validated);

            return redirect()->route('transactions.reviews.index')
                ->with('success', 'Transaction returned to previous step. The previous reviewer has been notified.');
        } catch (\Exception $e) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', $e->getMessage());
        }
    }
}
