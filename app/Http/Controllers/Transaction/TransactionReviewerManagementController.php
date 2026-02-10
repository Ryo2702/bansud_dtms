<?php

namespace App\Http\Controllers\Transaction;

use App\Actions\TransactionReview\UpdateDueDateAction;
use App\Actions\TransactionReview\ReassignReviewerAction;
use App\Actions\TransactionReview\ReturnToPreviousStepAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionReview\UpdateDueDateRequest;
use App\Http\Requests\TransactionReview\ReassignReviewerRequest;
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
