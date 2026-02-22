<?php

namespace App\Http\Controllers\Transaction;

use App\Actions\TransactionReview\ResubmitTransactionAction;
use App\Helpers\NotificationHelper;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionLog;
use App\Traits\Transaction\AuthorizesTransactionActions;
use App\Traits\TransactionReview\ValidatesReviewerAuthorization;
use Illuminate\Http\Request;

class TransactionStatusController extends Controller
{
    use AuthorizesTransactionActions;
    use ValidatesReviewerAuthorization;

    public function __construct(
        protected ResubmitTransactionAction $resubmitAction,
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
     * Creator resubmits a rejected transaction to continue the workflow.
     * Delegates to ResubmitTransactionAction — same logic used by the reviewer resubmission flow.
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

        // Find the pending reviewer record created for the creator when the transaction was returned
        $reviewer = $transaction->reviewers()
            ->where('reviewer_id', $user->id)
            ->where('status', 'pending')
            ->where('selection_type', 'origin')
            ->where('revision_number', $transaction->revision_number ?: 1)
            ->latest('created_at')
            ->first();

        if (!$reviewer) {
            return redirect()->back()
                ->with('error', 'No pending resubmission record found. Please confirm receipt of the returned transaction first.');
        }

        // Block resubmission on non-working days for office_days workflows
        if ($this->checkNonWorkingDay($reviewer)) {
            return redirect()->back()
                ->with('error', 'Transactions cannot be resubmitted on non-working days (weekends and holidays) for office days workflows. Please come back on the next working day.');
        }

        // Reviewer must have confirmed receipt before resubmitting
        if ($reviewer->received_status !== 'received') {
            return redirect()->back()
                ->with('error', 'You must confirm receipt of the returned transaction before resubmitting.');
        }

        $validated = $request->validate([
            'resubmission_category' => 'required|string|in:documents_completed,information_corrected,signatures_completed,compliance_resolved,budget_addressed,policy_adhered,technical_fixed,other',
            'remarks' => 'nullable|string',
        ]);

        try {
            $this->resubmitAction->execute($reviewer, $user, $validated);

            return redirect()->route('transactions.list', ['tab' => 'returned'])
                ->with('success', 'Transaction resubmitted successfully and sent back for review.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to resubmit transaction: ' . $e->getMessage());
        }
    }
}
