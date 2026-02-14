<?php

namespace App\Http\Controllers\Transaction;

use App\Actions\TransactionReview\UpdateDueDateAction;
use App\Actions\TransactionReview\ReassignReviewerAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionReview\UpdateDueDateRequest;
use App\Http\Requests\TransactionReview\ReassignReviewerRequest;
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
        protected ReassignReviewerAction $reassignAction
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
}
