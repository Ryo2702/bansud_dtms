<?php

namespace App\Http\Controllers\Transaction;

use App\Helpers\NotificationHelper;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionLog;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\Transaction\WorkflowEngineService;
use App\Services\TimeCalculationService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TransactionReviewerController extends Controller
{
    protected WorkflowEngineService $workflowEngine;

    public function __construct(WorkflowEngineService $workflowEngine)
    {
        $this->workflowEngine = $workflowEngine;
    }

    /**
     * List pending reviews for the authenticated user
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $userId = $user->id;
        $tab = $request->get('tab', 'pending');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $transactionCode = $request->get('transaction_code');
        $transactionType = $request->get('transaction_type');
        $workflowId = $request->get('workflow_id');
        $sortBy = $request->get('sort_by', 'due_date');
        $sortOrder = $request->get('sort_order', 'asc');

        // Pending reviews - Admin can see all pending reviews from all departments
        $pendingReviewsQuery = TransactionReviewer::with([
            'transaction.workflow',
            'transaction.creator',
            'transaction.requester',
            'transaction.requestedByStaff',
            'transaction.department',
            'transaction.originDepartment',
            'department',
            'receivedBy',
            'previousReviewer',
            'previousReviewer.department'
        ]);

        // Only filter by reviewer if not admin
        if (!$user->isAdmin()) {
            $pendingReviewsQuery->forReviewer($userId);
        }

        $pendingReviewsQuery->where('status', 'pending')
            ->whereHas('transaction', function($query) {
                $query->where('transaction_status', '!=', 'cancelled');
            });

        // Apply transaction code filter to pending reviews
        if ($transactionCode) {
            $pendingReviewsQuery->whereHas('transaction', function ($query) use ($transactionCode) {
                $query->where('transaction_code', 'like', '%' . $transactionCode . '%');
            });
        }

        // Apply transaction type filter
        if ($transactionType) {
            $pendingReviewsQuery->whereHas('transaction.workflow.transactionType', function ($query) use ($transactionType) {
                $query->where('name', 'like', '%' . $transactionType . '%');
            });
        }

        // Apply workflow ID filter
        if ($workflowId) {
            $pendingReviewsQuery->whereHas('transaction', function ($query) use ($workflowId) {
                $query->where('workflow_id', 'like', '%' . $workflowId . '%');
            });
        }

        // Apply date filters to pending reviews
        if ($dateFrom) {
            $pendingReviewsQuery->whereDate('transaction_reviewers.created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $pendingReviewsQuery->whereDate('transaction_reviewers.created_at', '<=', $dateTo);
        }

        // Apply sorting
        $this->applySorting($pendingReviewsQuery, $sortBy, $sortOrder);

        $pendingReviews = $pendingReviewsQuery->paginate(20)->appends($request->except('page'));

        // Reviewed by me - Admin can see all approved reviews from all departments
        $reviewedByMeQuery = TransactionReviewer::with([
            'transaction.workflow',
            'transaction.creator',
            'transaction.requester',
            'transaction.requestedByStaff',
            'transaction.department',
            'transaction.originDepartment',
            'transaction.transactionType',
            'department',
            'receivedBy',
            'receivedByStaff',
            'previousReviewer',
            'previousReviewer.department'
        ]);

        // Only filter by reviewer if not admin
        if (!$user->isAdmin()) {
            $reviewedByMeQuery->forReviewer($userId);
        }

        $reviewedByMeQuery->where('status', 'approved'); // Only show approved reviews

        // Apply transaction code filter to reviewed by me
        if ($transactionCode) {
            $reviewedByMeQuery->whereHas('transaction', function ($query) use ($transactionCode) {
                $query->where('transaction_code', 'like', '%' . $transactionCode . '%');
            });
        }

        // Apply transaction type filter
        if ($transactionType) {
            $reviewedByMeQuery->whereHas('transaction.workflow.transactionType', function ($query) use ($transactionType) {
                $query->where('name', 'like', '%' . $transactionType . '%');
            });
        }

        // Apply workflow ID filter
        if ($workflowId) {
            $reviewedByMeQuery->whereHas('transaction', function ($query) use ($workflowId) {
                $query->where('workflow_id', 'like', '%' . $workflowId . '%');
            });
        }

        // Apply date filters to reviewed by me
        if ($dateFrom) {
            $reviewedByMeQuery->whereDate('transaction_reviewers.created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $reviewedByMeQuery->whereDate('transaction_reviewers.created_at', '<=', $dateTo);
        }

        // Apply sorting
        $this->applySorting($reviewedByMeQuery, $sortBy, $sortOrder);

        // Get all reviewed records first
        $allReviewed = $reviewedByMeQuery->get();

        // Filter to keep only the latest review per transaction (in case of resubmissions)
        $reviewedByMeFiltered = $allReviewed->groupBy('transaction_id')
            ->map(function ($reviews) {
                // Return the latest review (highest iteration_number or latest reviewed_at)
                return $reviews->sortByDesc('iteration_number')
                    ->sortByDesc('reviewed_at')
                    ->first();
            })
            ->values();

        // Manually paginate the filtered results
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $currentPageItems = $reviewedByMeFiltered->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $reviewedByMe = new LengthAwarePaginator(
            $currentPageItems,
            $reviewedByMeFiltered->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        // All reviews - Admin can see all reviews from all departments
        $allReviewsQuery = TransactionReviewer::with([
            'transaction.workflow',
            'transaction.creator',
            'transaction.requester',
            'transaction.requestedByStaff',
            'transaction.department',
            'transaction.originDepartment',
            'department',
            'receivedBy',
            'previousReviewer',
            'previousReviewer.department'
        ]);

        // Only filter by reviewer if not admin
        if (!$user->isAdmin()) {
            $allReviewsQuery->forReviewer($userId);
        }

        $allReviewsQuery->whereHas('transaction', function($query) {
                $query->where('transaction_status', '!=', 'cancelled');
            });

        // Apply transaction code filter to all reviews
        if ($transactionCode) {
            $allReviewsQuery->whereHas('transaction', function ($query) use ($transactionCode) {
                $query->where('transaction_code', 'like', '%' . $transactionCode . '%');
            });
        }

        // Apply transaction type filter
        if ($transactionType) {
            $allReviewsQuery->whereHas('transaction.workflow.transactionType', function ($query) use ($transactionType) {
                $query->where('name', 'like', '%' . $transactionType . '%');
            });
        }

        // Apply workflow ID filter
        if ($workflowId) {
            $allReviewsQuery->whereHas('transaction', function ($query) use ($workflowId) {
                $query->where('workflow_id', 'like', '%' . $workflowId . '%');
            });
        }

        // Apply date filters to all reviews
        if ($dateFrom) {
            $allReviewsQuery->whereDate('transaction_reviewers.created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $allReviewsQuery->whereDate('transaction_reviewers.created_at', '<=', $dateTo);
        }

        // Apply sorting
        $this->applySorting($allReviewsQuery, $sortBy, $sortOrder);

        // Get all reviews first
        $allReviewsAll = $allReviewsQuery->get();

        // Filter to keep only the latest review per transaction (in case of resubmissions)
        $allReviewsFiltered = $allReviewsAll->groupBy('transaction_id')
            ->map(function ($reviews) {
                // Return the latest review (highest iteration_number or latest created_at)
                return $reviews->sortByDesc('iteration_number')
                    ->sortByDesc('created_at')
                    ->first();
            })
            ->values();

        // Manually paginate the filtered results
        $currentPageAllReviews = LengthAwarePaginator::resolveCurrentPage();
        $perPageAllReviews = 20;
        $currentPageItemsAllReviews = $allReviewsFiltered->slice(($currentPageAllReviews - 1) * $perPageAllReviews, $perPageAllReviews)->values();
        $allReviews = new LengthAwarePaginator(
            $currentPageItemsAllReviews,
            $allReviewsFiltered->count(),
            $perPageAllReviews,
            $currentPageAllReviews,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        // Stats - count only pending for accurate stats
        $pendingCount = $pendingReviews->total();
        $stats = [
            'pending' => $pendingCount,
            'due_today' => $pendingReviews->getCollection()
                ->where('status', 'pending')
                ->where('received_status', 'received')
                ->filter(fn($r) => $r->due_date && $r->due_date->isToday())
                ->count(),
            'overdue' => $pendingReviews->getCollection()
                ->where('status', 'pending')
                ->where('received_status', 'received')
                ->filter(fn($r) => $r->isOverdue())
                ->count(),
            'all' => $allReviews->total(),
            'reviewed' => $reviewedByMe->total(),
        ];

        return view('transactions.reviews.index', compact(
            'pendingReviews',
            'reviewedByMe',
            'allReviews',
            'stats',
            'tab'
        ));
    }
    /**
     * Show the review action page where user can approve/reject
     */
    public function review(Request $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();

        // Admin can access any review, otherwise ensure the current user is the assigned reviewer
        if (!$user->isAdmin() && $reviewer->reviewer_id !== $user->id) {
            abort(403, 'You are not authorized to review this transaction.');
        }

        // Ensure the review is still pending
        if ($reviewer->status !== 'pending') {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This review has already been processed.');
        }

        // Start processing timer if not already started (first time accessing review page)
        // Only start if transaction has been received
        if ($reviewer->received_status === 'received' && !$reviewer->started_processing_at) {
            $reviewer->update([
                'started_processing_at' => now(),
            ]);
        }

        $reviewer->load([
            'transaction.workflow',
            'transaction.workflow.transactionType',
            'transaction.transactionType',
            'transaction.creator',
            'transaction.requester',
            'transaction.requestedByStaff',
            'transaction.originDepartment',
            'transaction.department',
            'department',
            'previousReviewer',
            'previousReviewer.department'
        ]);

        // Get workflow progress
        $workflowProgress = $this->workflowEngine->getWorkflowProgress($reviewer->transaction);

        // Get next reviewer if this is not the last step
        $nextReviewer = null;
        $nextReviewerRecord = null;
        $transaction = $reviewer->transaction;
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step;
        // Fix: Use > instead of >= because being AT the last step means we still need to approve it
        $isLastStep = $currentStep > count($steps);

        if (!$isLastStep && $currentStep < count($steps)) {
            $nextStep = $steps[$currentStep]; // Next step (0-indexed, current_workflow_step is 1-indexed)
            $nextDepartmentId = $nextStep['department_id'];
            $nextReviewer = User::where('department_id', $nextDepartmentId)
                ->where(function($q) {
                    $q->where('type', 'Head')->orWhere('type', 'Staff');
                })
                ->first();

            // Also try to find the existing TransactionReviewer record for the next step (if it exists)
            if ($nextReviewer) {
                $nextReviewerRecord = $transaction->reviewers()
                    ->where('reviewer_id', $nextReviewer->id)
                    ->where('status', 'pending')
                    ->first();
            }
        }

        // Get document tags for current reviewer's department
        $documentTags = \App\Models\DocumentTag::where('status', true)
            ->whereHas('departments', function($query) use ($reviewer) {
                $query->where('departments.id', $reviewer->department_id);
            })
            ->orderBy('name')
            ->get();

        return view('transactions.reviews.review', compact('reviewer', 'workflowProgress', 'nextReviewer', 'nextReviewerRecord', 'isLastStep', 'documentTags'));
    }

    /**
     * Approve the transaction review
     */
    public function approve(Request $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();

        // Admin can approve any review, otherwise ensure the current user is the assigned reviewer
        if (!$user->isAdmin() && $reviewer->reviewer_id !== $user->id) {
            abort(403, 'You are not authorized to review this transaction.');
        }

        // Ensure the review is still pending
        if ($reviewer->status !== 'pending') {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This review has already been processed.');
        }

        // Ensure the transaction has been received
        if ($reviewer->received_status !== 'received') {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This transaction must be marked as received before it can be reviewed.');
        }

        $validated = $request->validate([
            'approve_type' => 'required|in:review,validate,approve,certify',
            'remarks' => 'nullable|string|max:1000',
            'document_attachments' => 'nullable|array',
            'document_attachments.*' => 'string',
            'other_documents' => 'nullable|string|max:500',
        ]);

        // Process document attachments
        $documentAttachments = [];
        if (!empty($validated['document_attachments'])) {
            $documentAttachments = $validated['document_attachments'];
        }

        // Add other documents if provided
        if (!empty($validated['other_documents'])) {
            $otherDocs = array_map('trim', explode(',', $validated['other_documents']));
            $documentAttachments = array_merge($documentAttachments, array_filter($otherDocs));
        }

        // Calculate processing time and status
        $actionTakenAt = now();
        $actualProcessingMinutes = null;
        $processingTimeStatus = null;

        if ($reviewer->started_processing_at) {
            $workflow = $reviewer->transaction->workflow;

            // Use workflow's time calculation method
            $actualProcessingMinutes = $workflow->calculateProcessingMinutes(
                $reviewer->started_processing_at,
                $actionTakenAt
            );

            $expectedMinutes = $reviewer->expected_processing_minutes ?? 30;

            // Simplified status determination: on_time or overdue
            $processingTimeStatus = TimeCalculationService::determineStatus(
                $actualProcessingMinutes,
                $expectedMinutes
            );
        }

        // Update the reviewer record
        $reviewer->update([
            'status' => 'approved',
            'approve_type' => $validated['approve_type'],
            'reviewed_at' => now(),
            'action_taken_at' => $actionTakenAt,
            'actual_processing_minutes' => $actualProcessingMinutes,
            'processing_time_status' => $processingTimeStatus,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        $transaction = $reviewer->transaction;

        // Update transaction's overall processing status
        $transaction->updateOverallProcessingStatus();

        // Execute the workflow action to move to next department
        try {
            $transaction = $reviewer->transaction;
            $workflow = $transaction->workflow;

            // Execute the workflow state transition
            $this->workflowEngine->executeAction(
                $transaction,
                'approve',
                $request->user(),
                $validated['remarks'] ?? null
            );

            // Refresh transaction to get updated state from workflow engine
            $transaction->refresh();

            // Check if workflow is completed AFTER the state transition
            $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
            $currentStep = $transaction->current_workflow_step;

            // Fix: Properly check if workflow is completed
            // currentStep is 1-indexed. If currentStep > total steps, we finished all steps
            // Example: With 2 steps, being at step 2 means we're AT the last step (not finished yet)
            //          Only when currentStep becomes 3 (after approving step 2) are we done
            $isLastStep = $currentStep > count($steps) || $transaction->current_state === 'completed';

            // Check if this is the final step (workflow completed)
            if ($isLastStep) {
                // Workflow is completed - set receiving status to pending for origin department
                $transaction->update([
                    'transaction_status' => 'completed',
                    'receiving_status' => 'pending',
                    'department_id' => $transaction->origin_department_id, // Return to origin department
                    'completed_at' => now(),
                ]);
                $transaction->refresh();

                // Send notification for completed transaction
                NotificationHelper::notifyTransactionCompleted($transaction);
            } else {
                // Check if this approval is completing a "return to previous" workflow
                // If so, we need to return the transaction to the reviewer who originally returned it
                $returnedReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
                    ->where('status', 'returned')
                    ->where('return_type', 'return_to_previous')
                    ->where('is_processing_paused', true)
                    ->first();

                if ($returnedReviewer) {
                    // This was returned from a next step, now return it back to that step
                    // Create a new pending reviewer for the step that returned it
                    $returnStep = null;
                    foreach ($steps as $stepIndex => $step) {
                        if ($step['department_id'] == $returnedReviewer->department_id) {
                            $returnStep = $step;
                            break;
                        }
                    }

                    if ($returnStep) {
                        $newReviewer = TransactionReviewer::create([
                            'transaction_id' => $transaction->id,
                            'reviewer_id' => $returnedReviewer->reviewer_id,
                            'department_id' => $returnedReviewer->department_id,
                            'requested_by' => $transaction->requested_by ?? $transaction->created_by,
                            'status' => 'pending',
                            'received_status' => 'pending',
                            'due_date' => $this->calculateDueDate(
                                $returnStep['process_time_value'] ?? 3,
                                $returnStep['process_time_unit'] ?? 'days'
                            ),
                            'iteration_number' => $reviewer->iteration_number,
                            'previous_reviewer_id' => $reviewer->reviewer_id,
                            'return_source' => null, // Not using enum for return-to-previous scenario
                            'expected_processing_minutes' => $returnedReviewer->expected_processing_minutes,
                            'started_processing_at' => $returnedReviewer->started_processing_at,
                            'total_paused_minutes' => $returnedReviewer->total_paused_minutes,
                            'pause_count' => $returnedReviewer->pause_count,
                            'pause_history' => $returnedReviewer->pause_history,
                            'is_processing_paused' => true, // Will be resumed on receive
                        ]);

                        // Update transaction department
                        $transaction->update([
                            'department_id' => $returnedReviewer->department_id,
                        ]);

                        // Send notification to reviewer
                        $reviewerUser = User::find($returnedReviewer->reviewer_id);
                        if ($reviewerUser) {
                            NotificationHelper::notifyNewReview($transaction, $reviewerUser, $newReviewer);
                        }
                    }
                } else {
                    // Normal workflow progression - assign the next reviewer
                    $this->assignNextReviewer($transaction, $reviewer, $reviewer->iteration_number);

                    // Send notification to the new reviewer
                    $transaction->refresh();
                    $nextReviewer = $transaction->currentReviewer;
                    if ($nextReviewer && $nextReviewer->reviewer) {
                        NotificationHelper::notifyNewReview($transaction, $nextReviewer->reviewer, $nextReviewer);
                    }
                }
            }

            // Send notification for approval
            NotificationHelper::notifyTransactionApproved($transaction, $request->user());

        } catch (\Exception $e) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'Failed to progress workflow: ' . $e->getMessage());
        }

        $successMessage = $isLastStep
            ? 'Transaction approved and completed. Awaiting confirmation from origin department.'
            : 'Transaction approved and forwarded to the next department.';

        return redirect()->route('transactions.reviews.index')
            ->with('success', $successMessage);
    }

    /**
     * Assign the next reviewer based on workflow configuration
     *
     * @param Transaction $transaction The transaction to assign reviewer for
     * @param TransactionReviewer $currentReviewer The reviewer who just approved
     * @param int $iterationNumber The current iteration number (for resubmissions)
     */
    protected function assignNextReviewer(Transaction $transaction, TransactionReviewer $currentReviewer, int $iterationNumber = 1): void
    {
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step; // 1-indexed after increment

        // The current step after increment points to the next department (1-indexed)
        // So we need to use (currentStep - 1) as 0-indexed array access
        $nextStepIndex = $currentStep - 1;

        // Check if the next step exists
        if (!isset($steps[$nextStepIndex])) {
            return; // No more steps, workflow should be completed
        }

        $nextStep = $steps[$nextStepIndex];
        $nextDepartmentId = $nextStep['department_id'];

        // Calculate due date based on step's process time configuration
        $processTimeValue = $nextStep['process_time_value'] ?? 3;
        $processTimeUnit = $nextStep['process_time_unit'] ?? 'days';
        $dueDate = $this->calculateDueDate($processTimeValue, $processTimeUnit);

        // Calculate expected processing minutes
        $expectedProcessingMinutes = $this->calculateExpectedProcessingMinutes($processTimeValue, $processTimeUnit);

        // Find the department head (or designated reviewer) for the next department
        $nextReviewerUser = \App\Models\User::where('department_id', $nextDepartmentId)
            ->where('type', 'Head')
            ->first();

        if ($nextReviewerUser) {
            // Determine the correct iteration number for the next reviewer
            // If this is a resubmission flow (iteration > 1), keep the same iteration
            // Otherwise, use the current revision number
            $nextIterationNumber = $iterationNumber > 1 ? $iterationNumber : $transaction->revision_number;

            // Create a new reviewer entry for the next department
            // Keep received_status pending; timer starts when the next reviewer clicks receive
            TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $nextReviewerUser->id,
                'department_id' => $nextDepartmentId,
                'requested_by' => $transaction->requested_by,
                'status' => 'pending',
                'approve_type' => $nextStep['action_type'] ?? 'review',
                'received_status' => 'pending',
                'due_date' => $dueDate,
                'expected_processing_minutes' => $expectedProcessingMinutes,
                'iteration_number' => $nextIterationNumber,
                'previous_reviewer_id' => $currentReviewer->reviewer_id,
            ]);

            // Update transaction's current department
            $transaction->update([
                'department_id' => $nextDepartmentId,
            ]);
        }
    }

    /**
     * Return the transaction for resubmission
     */
    public function reject(Request $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();

        // Admin can reject any review, otherwise ensure the current user is the assigned reviewer
        if (!$user->isAdmin() && $reviewer->reviewer_id !== $user->id) {
            abort(403, 'You are not authorized to review this transaction.');
        }

        // Ensure the review is still pending
        if ($reviewer->status !== 'pending') {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This review has already been processed.');
        }

        // Ensure the transaction has been received
        if ($reviewer->received_status !== 'received') {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This transaction must be marked as received before it can be reviewed.');
        }

        $validated = $request->validate([
            'approve_type' => 'required|in:return_revision,resubmit',
            'rejection_reason' => 'nullable|string|max:1000',
            'rejection_reason_category' => 'required|in:incomplete_documents,incorrect_information,missing_signatures,compliance_issues,budget_concerns,policy_violation,technical_errors,other',
            'resubmission_deadline' => 'nullable|date|after:today',
        ]);

        // Calculate processing time and status
        $actionTakenAt = now();
        $actualProcessingMinutes = null;
        $processingTimeStatus = null;

        if ($reviewer->started_processing_at) {
            $workflow = $reviewer->transaction->workflow;

            // Use workflow's time calculation method
            $actualProcessingMinutes = $workflow->calculateProcessingMinutes(
                $reviewer->started_processing_at,
                $actionTakenAt
            );

            $expectedMinutes = $reviewer->expected_processing_minutes ?? 30;

            // Simplified status determination: on_time or overdue
            $processingTimeStatus = TimeCalculationService::determineStatus(
                $actualProcessingMinutes,
                $expectedMinutes
            );
        }

        // Update the reviewer record with resubmission details
        $reviewer->update([
            'status' => 're_submit',
            'approve_type' => $validated['approve_type'],
            'reviewed_at' => now(),
            'action_taken_at' => $actionTakenAt,
            'actual_processing_minutes' => $actualProcessingMinutes,
            'processing_time_status' => $processingTimeStatus,
            'rejection_reason' => $validated['rejection_reason'],
            'rejection_reason_category' => $validated['rejection_reason_category'],
            'resubmission_deadline' => $validated['resubmission_deadline'] ?? null,
        ]);

        $transaction = $reviewer->transaction;

        // Update transaction's overall processing status
        $transaction->updateOverallProcessingStatus();

        // Send notification when transaction is returned for resubmission
        NotificationHelper::notifyTransactionRejected(
            $transaction,
            $request->user(),
            $validated['rejection_reason']
        );
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step; // 1-indexed

        // Get the previous step (return destination)
        $returnOptions = $this->workflowEngine->getReturnOptions($transaction);
        $returnToDepartmentId = !empty($returnOptions) ? $returnOptions[0]['department_id'] : null;

        // If returned at first step, send back to creator
        if ($currentStep === 1) {
            // Get the old state before updating
            $oldState = $transaction->current_state;

            // Mark transaction as returned to creator
            $transaction->update([
                'current_state' => 'returned_to_creator',
                'department_id' => $transaction->origin_department_id, // Return to originating department
            ]);

            // Log the return to creator
            \App\Models\TransactionLog::create([
                'transaction_id' => $transaction->id,
                'from_state' => $oldState,
                'to_state' => 'returned_to_creator',
                'action' => 'return_first_step',
                'action_by' => $request->user()->id,
                'remarks' => 'Transaction returned at first step to creator: ' . $validated['rejection_reason'],
            ]);
        }
        // Only decrement if we're not at the first step
        elseif ($currentStep > 1) {
            $transaction->decrement('current_workflow_step');

            // Assign the transaction back to the previous department for resubmission
            $this->assignPreviousReviewer($transaction, $reviewer, $validated['resubmission_deadline'] ?? null);
        }

        // Try to execute the workflow state transition if workflow engine supports it
        // This is optional - the manual state update above is the primary mechanism
        try {
            $this->workflowEngine->executeAction(
                $transaction,
                'reject',
                $request->user(),
                $validated['rejection_reason'],
                $returnToDepartmentId
            );
        } catch (\Exception $e) {
            // Log the error but continue - the manual state update has already succeeded
            \Log::warning('Workflow engine action skipped (not in transition table): ' . $e->getMessage());
        }

        return redirect()->route('transactions.reviews.index')
            ->with('success', 'Transaction returned for resubmission. The submitter will be notified.');
    }

    /**
     * Assign the transaction back to the previous department for resubmission
     *
     * @param Transaction $transaction The transaction being rejected
     * @param TransactionReviewer $currentReviewer The reviewer who rejected
     * @param string|null $resubmissionDeadline Optional deadline for resubmission
     */
    protected function assignPreviousReviewer(
        Transaction $transaction,
        TransactionReviewer $currentReviewer,
        ?string $resubmissionDeadline = null
    ): void {
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step; // 1-indexed, after decrement

        // After decrement, current_workflow_step points to the previous department
        // Use (currentStep - 1) for 0-indexed array access
        $prevStepIndex = $currentStep - 1;

        if (!isset($steps[$prevStepIndex])) {
            return; // Cannot go back further (at first step)
        }

        $prevStep = $steps[$prevStepIndex];
        $prevDepartmentId = $prevStep['department_id'];

        // Calculate due date for resubmission
        $dueDate = $resubmissionDeadline
            ? \Carbon\Carbon::parse($resubmissionDeadline)
            : $this->calculateDueDate(
                $prevStep['process_time_value'] ?? 3,
                $prevStep['process_time_unit'] ?? 'days'
            );

        // Determine who should receive the rejected transaction
        $prevReviewerUser = null;

        // First priority: Send back to the previous reviewer who forwarded this transaction
        if ($currentReviewer->previous_reviewer_id) {
            $prevReviewerUser = \App\Models\User::find($currentReviewer->previous_reviewer_id);
        }

        // Second priority: If no previous reviewer found, find a department head in the previous department
        if (!$prevReviewerUser) {
            $prevReviewerUser = \App\Models\User::where('department_id', $prevDepartmentId)
                ->where('type', 'Head')
                ->first();
        }

        // If still no reviewer found, use the origin department creator as fallback
        if (!$prevReviewerUser) {
            $prevReviewerUser = $transaction->creator;
        }

        if ($prevReviewerUser) {
            // Create a new reviewer entry for resubmission with incremented iteration
            $newReviewer = TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $prevReviewerUser->id,
                'department_id' => $prevReviewerUser->department_id,
                'requested_by' => $transaction->requested_by,
                'status' => 'pending',
                'action_type' => $prevStep['action_type'] ?? 'review',
                'due_date' => $dueDate,
                'iteration_number' => ($currentReviewer->iteration_number ?? 1) + 1,
                'previous_reviewer_id' => $currentReviewer->reviewer_id,
            ]);

            // Update transaction's current department
            $transaction->update([
                'department_id' => $prevReviewerUser->department_id,
            ]);

            // Send notification to the reviewer
            NotificationHelper::notifyNewReview($transaction, $prevReviewerUser, $newReviewer);
        }
    }

    /**
     * Update due date for a pending review (admin action)
     */
    public function updateDueDate(Request $request, TransactionReviewer $reviewer)
    {
        $validated = $request->validate([
            'due_date' => 'required|date|after:now',
        ]);

        $reviewer->update([
            'due_date' => $validated['due_date'],
            'is_overdue' => false, // Reset overdue flag if extending
        ]);

        return back()->with('success', 'Due date updated successfully.');
    }

    /**
     * Reassign reviewer (admin action)
     */
    public function reassign(Request $request, TransactionReviewer $reviewer)
    {
        $validated = $request->validate([
            'reviewer_id' => 'required|exists:users,id',
        ]);

        $reviewer->update([
            'previous_reviewer_id' => $reviewer->reviewer_id,
            'reviewer_id' => $validated['reviewer_id'],
        ]);

        return back()->with('success', 'Reviewer reassigned successfully.');
    }

    /**
     * Apply sorting to the query based on sort parameters
     */
    protected function applySorting($query, string $sortBy, string $sortOrder): void
    {
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc']) ? strtolower($sortOrder) : 'asc';

        switch ($sortBy) {
            case 'id':
                $query->orderBy('transaction_reviewers.id', $sortOrder);
                break;
            case 'workflow_id':
                $query->join('transactions as t_sort', 't_sort.id', '=', 'transaction_reviewers.transaction_id')
                    ->orderBy('t_sort.workflow_id', $sortOrder)
                    ->select('transaction_reviewers.*');
                break;
            case 'transaction_code':
                $query->join('transactions as t_sort', 't_sort.id', '=', 'transaction_reviewers.transaction_id')
                    ->orderBy('t_sort.transaction_code', $sortOrder)
                    ->select('transaction_reviewers.*');
                break;
            case 'urgency':
                $query->join('transactions as t_sort', 't_sort.id', '=', 'transaction_reviewers.transaction_id')
                    ->orderByRaw("FIELD(t_sort.level_of_urgency, 'highly_urgent', 'urgent', 'normal') " . ($sortOrder === 'asc' ? 'DESC' : 'ASC'))
                    ->select('transaction_reviewers.*');
                break;
            case 'due_date':
                $query->orderBy('transaction_reviewers.due_date', $sortOrder);
                break;
            case 'received_status':
                $query->orderBy('transaction_reviewers.received_status', $sortOrder);
                break;
            case 'status':
                $query->orderBy('transaction_reviewers.status', $sortOrder);
                break;
            case 'reviewed_at':
                $query->orderBy('transaction_reviewers.reviewed_at', $sortOrder);
                break;
            case 'iteration':
                $query->orderBy('transaction_reviewers.iteration_number', $sortOrder);
                break;
            default:
                $query->orderBy('transaction_reviewers.due_date', 'asc');
                break;
        }
    }

    /**
     * Get review history for a transaction
     */
    public function history(Transaction $transaction)
    {
        $reviewHistory = $transaction->reviewers()
            ->with(['reviewer', 'department', 'previousReviewer'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('transactions.reviews.history', compact('transaction', 'reviewHistory'));
    }

    /**
     * Mark transaction as received or not received
     */
    public function receive(Request $request, TransactionReviewer $reviewer)
    {
        // Check if user is authorized (must be admin, head or staff)
        $user = $request->user();
        if (!$user->isAdmin() && !$user->isHead() && $user->type !== 'Staff') {
            return back()->with('error', 'Only admins, department heads or staff can receive transactions.');
        }

        // Admin can receive from any department, others must be from same department
        if (!$user->isAdmin() && $reviewer->reviewer->department_id !== $user->department_id) {
            return back()->with('error', 'You can only receive transactions assigned to your department.');
        }

        $validated = $request->validate([
            'received_status' => 'required|in:received,not_received',
            'receive_type' => 'nullable|in:myself,staff',
            'staff_id' => 'nullable|required_if:receive_type,staff|string',
        ]);

        $transaction = $reviewer->transaction;
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $currentStepIndex = max(0, ($transaction->current_workflow_step ?? 1) - 1);
        $currentStep = $steps[$currentStepIndex] ?? null;

        // Determine who receives the transaction
        $receivedBy = $user->id;
        $receivedByStaffId = null;

        if (isset($validated['receive_type']) && $validated['receive_type'] === 'staff' && isset($validated['staff_id'])) {
            $staffId = $validated['staff_id'];

            // Check if it's a User (prefixed with 'user_') or AssignStaff (prefixed with 'assigned_')
            if (str_starts_with($staffId, 'user_')) {
                // User account staff
                $userId = str_replace('user_', '', $staffId);
                $staffUser = User::find($userId);
                if (!$staffUser || $staffUser->department_id !== $user->department_id) {
                    return back()->with('error', 'Selected staff must be from your department.');
                }
                $receivedBy = $userId;
            } elseif (str_starts_with($staffId, 'assigned_')) {
                // Assigned staff from assign_staff table
                $assignedStaffId = str_replace('assigned_', '', $staffId);
                $assignedStaff = \App\Models\AssignStaff::find($assignedStaffId);
                if (!$assignedStaff || $assignedStaff->department_id !== $user->department_id) {
                    return back()->with('error', 'Selected staff must be from your department.');
                }
                $receivedByStaffId = $assignedStaffId;
                // Keep receivedBy as the current user since assigned staff don't have user accounts
            } else {
                return back()->with('error', 'Invalid staff selection.');
            }
        }

        $updates = [
            'received_status' => $validated['received_status'],
            'received_by' => $receivedBy,
            'received_by_staff_id' => $receivedByStaffId,
            'received_at' => now(),
        ];

        // Get expected processing time from workflow (but don't start timer yet)
        if ($validated['received_status'] === 'received' && $currentStep) {
            // Calculate expected processing time in minutes from step configuration
            $processTimeValue = $currentStep['process_time_value'] ?? 3;
            $processTimeUnit = $currentStep['process_time_unit'] ?? 'days';

            $expectedMinutes = match($processTimeUnit) {
                'minutes' => $processTimeValue,
                'hours' => $processTimeValue * 60,
                'days' => $processTimeValue * 60 * 24,
                'weeks' => $processTimeValue * 60 * 24 * 7,
                default => $processTimeValue * 60 * 24,
            };

            $updates['expected_processing_minutes'] = $expectedMinutes;
            $updates['due_date'] = $this->calculateDueDate(
                $processTimeValue,
                $processTimeUnit,
                $updates['received_at']
            );
            $updates['is_overdue'] = false;
            // Note: started_processing_at will be set when reviewer actually opens the review page
        }

        $reviewer->update($updates);

        // Check if this reviewer was previously paused (due to returning transaction to previous step)
        // If so, resume the processing timer
        if ($validated['received_status'] === 'received' && $reviewer->is_processing_paused) {
            $reviewer->resumeProcessing();
        }

        // Send notification when transaction is received
        if ($validated['received_status'] === 'received') {
            $notifyUser = User::find($receivedBy);
            if ($notifyUser) {
                NotificationHelper::notifyTransactionReceived($transaction, $notifyUser);
            }
        }

        $receiverName = $receivedBy === $user->id ? 'you' : User::find($receivedBy)->name ?? 'the selected staff';
        $message = $validated['received_status'] === 'received'
            ? "Transaction marked as received by {$receiverName} successfully."
            : 'Transaction marked as not received.';

        return back()->with('success', $message);
    }

    /**
     * Mark transaction as received/not received for the next reviewer
     */
    public function nextReviewerReceive(Request $request, TransactionReviewer $reviewer)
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

        $validated = $request->validate([
            'received_status' => 'required|in:received,not_received',
        ]);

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
        $nextReviewerUser = \App\Models\User::where('department_id', $nextDepartmentId)
            ->where(function($q) {
                $q->where('type', 'Head')->orWhere('type', 'Staff');
            })
            ->first();

        if ($nextReviewerUser) {
            // Find existing next reviewer or create new one
            $nextReviewer = $transaction->reviewers()
                ->where('reviewer_id', $nextReviewerUser->id)
                ->where('status', 'pending')
                ->first();

            if ($nextReviewer) {
                $nextStepConfig = $steps[$currentStep] ?? null;
                $updates = [
                    'received_status' => $validated['received_status'],
                    'received_by' => $request->user()->id,
                    'received_at' => now(),
                ];

                if ($validated['received_status'] === 'received') {
                    $updates['started_processing_at'] = now();

                    // Get expected processing time from workflow
                    $workflow = $transaction->workflow;
                    $updates['expected_processing_minutes'] = $workflow->expected_processing_time ?? 30;

                    if ($nextStepConfig) {
                        $updates['due_date'] = $this->calculateDueDate(
                            $nextStepConfig['process_time_value'] ?? 3,
                            $nextStepConfig['process_time_unit'] ?? 'days',
                            $updates['received_at']
                        );
                        $updates['is_overdue'] = false;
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
     * This marks the transaction as received and ready for the next review cycle
     */
    public function resubmit(Request $request, TransactionReviewer $reviewer)
    {
        // Check if user is authorized (must be admin, head or staff)
        $user = $request->user();
        if (!$user->isAdmin() && !$user->isHead() && $user->type !== 'Staff') {
            return back()->with('error', 'Only admins, department heads or staff can resubmit transactions.');
        }

        // Admin can resubmit from any department, others must be from same department
        if (!$user->isAdmin() && $reviewer->reviewer->department_id !== $user->department_id) {
            return back()->with('error', 'You can only resubmit transactions assigned to your department.');
        }

        // Verify this is actually a resubmission (iteration_number > 1)
        if ($reviewer->iteration_number <= 1) {
            return back()->with('error', 'This action is only available for resubmissions.');
        }

        // Mark as received and ready for review
        $transaction = $reviewer->transaction;
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $currentStepIndex = max(0, ($transaction->current_workflow_step ?? 1) - 1);
        $currentStep = $steps[$currentStepIndex] ?? null;

        $updates = [
            'received_status' => 'received',
            'received_by' => $user->id,
            'received_at' => now(),
            'started_processing_at' => now(),
        ];

        // Get expected processing time from current step
        if ($currentStep) {
            // Calculate expected processing time in minutes from step configuration
            $processTimeValue = $currentStep['process_time_value'] ?? 3;
            $processTimeUnit = $currentStep['process_time_unit'] ?? 'days';

            $expectedMinutes = match($processTimeUnit) {
                'minutes' => $processTimeValue,
                'hours' => $processTimeValue * 60,
                'days' => $processTimeValue * 60 * 24,
                'weeks' => $processTimeValue * 60 * 24 * 7,
                default => $processTimeValue * 60 * 24,
            };

            $updates['expected_processing_minutes'] = $expectedMinutes;
            $updates['due_date'] = $this->calculateDueDate(
                $processTimeValue,
                $processTimeUnit,
                $updates['received_at']
            );
            $updates['is_overdue'] = false;
        }

        $reviewer->update($updates);

        return back()->with('success', 'Transaction resubmitted successfully.');
    }

    /**
     * Skip a review step
     */
    public function skip(Request $request, TransactionReviewer $reviewer)
    {
        // Ensure the current user is authorized (must be head or have authority)
        $user = $request->user();
        if (!$user->isHead() && !$user->isAdmin()) {
            return back()->with('error', 'Only department heads or admins can skip review steps.');
        }

        // Ensure the review is still pending
        if ($reviewer->status !== 'pending') {
            return back()->with('error', 'This review has already been processed.');
        }

        $transaction = $reviewer->transaction;
        $workflow = $transaction->workflow;

        // Check if workflow allows skipping
        if (!$workflow->allowsSkipping()) {
            return back()->with('error', 'Step skipping is not allowed for this workflow.');
        }

        // Check if this specific step can be skipped
        $currentStep = $transaction->current_workflow_step;
        if (!$workflow->canSkipStep($currentStep)) {
            return back()->with('error', 'This step cannot be skipped according to workflow rules.');
        }

        $validated = $request->validate([
            'skip_reason' => 'required|string|max:1000',
            'skip_category' => 'required|in:urgent_priority,reviewer_unavailable,not_applicable,emergency_bypass,delegated_authority,technical_issue,pre_approved,duplicate_review,temporary_skip,other',
        ]);

        // Check skip conditions
        $context = [
            'urgency' => $transaction->level_of_urgency,
            'user_level' => $user->isAdmin() ? 'admin' : ($user->isHead() ? 'head' : 'staff'),
        ];

        if (!$workflow->canSkipStepWithConditions($currentStep, $context)) {
            return back()->with('error', 'Skip conditions are not met for this step.');
        }

        // Mark reviewer as skipped
        $reviewer->update([
            'status' => 'skipped',
            'action_type' => 'skip',
            'was_skipped' => true,
            'skipped_by' => $user->id,
            'skipped_at' => now(),
            'skip_reason' => $validated['skip_reason'],
            'skip_category' => $validated['skip_category'],
        ]);

        // Move to next step
        $transaction->increment('current_workflow_step');

        // Create next reviewer if not at end
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $nextStepIndex = $transaction->current_workflow_step - 1;

        if (isset($steps[$nextStepIndex])) {
            $nextStep = $steps[$nextStepIndex];

            // Find the reviewer for the next step
            $nextReviewerId = $nextStep['reviewer_id'] ?? null;
            if ($nextReviewerId) {
                TransactionReviewer::create([
                    'transaction_id' => $transaction->id,
                    'reviewer_id' => $nextReviewerId,
                    'department_id' => $nextStep['department_id'],
                    'requested_by' => $transaction->requested_by ?? $transaction->created_by,
                    'status' => 'pending',
                    'due_date' => $this->calculateDueDate(
                        $nextStep['process_time_value'] ?? 3,
                        $nextStep['process_time_unit'] ?? 'days'
                    ),
                    'iteration_number' => $transaction->revision_number,
                ]);

                // Send notification to next reviewer
                $nextReviewer = User::find($nextReviewerId);
                if ($nextReviewer) {
                    NotificationHelper::notifyNewReview($transaction, $nextReviewer);
                }
            }
        } else {
            // Workflow completed
            $transaction->update([
                'transaction_status' => 'completed',
                'completed_at' => now(),
                'current_state' => 'completed',
            ]);
        }

        // Log the skip action
        TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $transaction->current_state,
            'to_state' => isset($steps[$nextStepIndex]) ? 'pending_next_step' : 'completed',
            'action' => 'skip_step',
            'action_by' => $user->id,
            'remarks' => "Step {$currentStep} skipped: {$validated['skip_reason']} (Category: {$validated['skip_category']})",
        ]);

        return redirect()->route('transactions.reviews.index')
            ->with('success', 'Review step skipped successfully. Transaction moved to next step.');
    }

    /**
     * Calculate due date based on process time
     */
    protected function calculateDueDate(int $value, string $unit, ?\Carbon\Carbon $startDate = null): \Carbon\Carbon
    {
        $date = $startDate ?? now();

        return match($unit) {
            'minutes' => $date->copy()->addMinutes($value),
            'hours' => $date->copy()->addHours($value),
            'days' => $date->copy()->addDays($value),
            'weeks' => $date->copy()->addWeeks($value),
            default => $date->copy()->addDays($value),
        };
    }

    /**
     * Calculate expected processing minutes from time value and unit
     */
    protected function calculateExpectedProcessingMinutes(int $value, string $unit): int
    {
        return match ($unit) {
            'minutes' => $value,
            'hours' => $value * 60,
            'days' => $value * 1440,
            'weeks' => $value * 10080,
            default => $value * 1440, // default to days
        };
    }
    /**
     * Return transaction to previous step
     */
    public function returnToPreviousStep(Request $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();

        // Admin can return any review, otherwise ensure the current user is the assigned reviewer
        if (!$user->isAdmin() && $reviewer->reviewer_id !== $user->id) {
            abort(403, 'You are not authorized to review this transaction.');
        }

        // Ensure the review is still pending
        if ($reviewer->status !== 'pending') {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This review has already been processed.');
        }

        // Ensure the transaction has been received
        if ($reviewer->received_status !== 'received') {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This transaction must be marked as received before you can return it.');
        }

        $transaction = $reviewer->transaction;
        $currentStep = $transaction->current_workflow_step;

        // Cannot return if at first step
        if ($currentStep <= 1) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'Cannot return to previous step. This is the first step in the workflow.');
        }

        $validated = $request->validate([
            'return_reason' => 'required|string|max:1000',
            'return_reason_category' => 'required|in:missing_information,requires_clarification,incorrect_documents,needs_correction,additional_review_needed,other',
        ]);

        // Pause the current reviewer's processing time
        $reviewer->pauseProcessing();

        // Update the current reviewer to "returned" status
        $reviewer->update([
            'status' => 'returned',
            'action_taken_at' => now(),
            'return_reason' => $validated['return_reason'],
            'return_type' => 'return_to_previous',
        ]);

        // Get the workflow steps to find the previous step
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();

        // Get previous step index (current step is 1-indexed)
        $prevStepIndex = $currentStep - 2; // -1 for previous, -1 for 0-indexed

        if (!isset($steps[$prevStepIndex])) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'Previous step not found.');
        }

        $prevStep = $steps[$prevStepIndex];
        $prevDepartmentId = $prevStep['department_id'];

        // Find the previous reviewer who processed this transaction
        $previousReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
            ->where('department_id', $prevDepartmentId)
            ->where('iteration_number', $reviewer->iteration_number)
            ->whereIn('status', ['approved', 'returned'])
            ->orderBy('reviewed_at', 'desc')
            ->first();

        if (!$previousReviewer) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'Previous reviewer not found.');
        }

        // Create a new reviewer record for the previous step with status "pending"
        // This is essentially resubmitting to the previous reviewer
        $newReviewer = TransactionReviewer::create([
            'transaction_id' => $transaction->id,
            'reviewer_id' => $previousReviewer->reviewer_id,
            'department_id' => $prevDepartmentId,
            'requested_by' => $transaction->requested_by ?? $transaction->created_by,
            'status' => 'pending',
            'received_status' => 'pending',
            'due_date' => $this->calculateDueDate(
                $prevStep['process_time_value'] ?? 3,
                $prevStep['process_time_unit'] ?? 'days'
            ),
            'iteration_number' => $reviewer->iteration_number,
            'previous_reviewer_id' => $reviewer->reviewer_id,
            'returned_after_skip' => false,
            'return_source' => 'from_next_step',
            'expected_processing_minutes' => ($prevStep['process_time_value'] ?? 3) *
                match($prevStep['process_time_unit'] ?? 'days') {
                    'minutes' => 1,
                    'hours' => 60,
                    'days' => 1440,
                    'weeks' => 10080,
                    default => 1440,
                },
        ]);

        // Update the current reviewer to link back to the new reviewer that will return to them
        $reviewer->update([
            'returned_to_reviewer_id' => $newReviewer->id,
        ]);

        // Update transaction to stay at current step (don't move backward)
        // The transaction stays at the current step, but the previous reviewer needs to reprocess
        $transaction->update([
            'department_id' => $prevDepartmentId,
        ]);

        // Log the return action
        TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $transaction->current_state,
            'to_state' => 'returned_to_previous',
            'action' => 'return_to_previous_step',
            'action_by' => $request->user()->id,
            'remarks' => "Returned to previous step (Department: {$prevStep['department_name']}): {$validated['return_reason']}",
        ]);

        // Send notification to the previous reviewer
        $prevReviewerUser = User::find($previousReviewer->reviewer_id);
        if ($prevReviewerUser) {
            NotificationHelper::notifyTransactionReturned(
                $transaction,
                $prevReviewerUser,
                $request->user(),
                $validated['return_reason']
            );
        }

        return redirect()->route('transactions.reviews.index')
            ->with('success', 'Transaction returned to previous step. The previous reviewer has been notified.');
    }
}

