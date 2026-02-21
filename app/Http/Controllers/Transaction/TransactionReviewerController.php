<?php

namespace App\Http\Controllers\Transaction;

use App\Actions\TransactionReview\ApproveReviewAction;
use App\Actions\TransactionReview\ReturnTransactionAction;
use App\Queries\TransactionReview\PendingReviewsQuery;
use App\Queries\TransactionReview\ReviewedByMeQuery;
use App\Queries\TransactionReview\AllReviewsQuery;
use App\Queries\TransactionReview\ReviewSortingQuery;
use App\Traits\TransactionReview\CalculatesProcessingTime;
use App\Traits\TransactionReview\ValidatesReviewerAuthorization;
use App\Traits\TransactionReview\HandlesOfficeDaysAutoUpdate;
use App\Traits\TransactionReview\GetsWorkflowProgress;
use App\Traits\Transaction\AuthorizesTransactionActions;
use App\Http\Requests\TransactionReview\ApproveReviewRequest;
use App\Http\Requests\TransactionReview\ReturnReviewRequest;
use App\DataTransferObjects\TransactionReview\ReviewFiltersDTO;
use App\DataTransferObjects\TransactionReview\ReviewStatsDTO;
use App\DataTransferObjects\TransactionReview\NextReviewerInfoDTO;
use App\DataTransferObjects\TransactionReview\SortingOptionsDTO;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Services\Transaction\WorkflowEngineService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class TransactionReviewerController extends Controller
{
    use CalculatesProcessingTime;
    use ValidatesReviewerAuthorization;
    use HandlesOfficeDaysAutoUpdate;
    use GetsWorkflowProgress;
    use AuthorizesTransactionActions;

    public function __construct(
        protected WorkflowEngineService $workflowEngine,
        protected ApproveReviewAction $approveAction,
        protected ReturnTransactionAction $returnAction,
        protected PendingReviewsQuery $pendingReviewsQuery,
        protected ReviewedByMeQuery $reviewedByMeQuery,
        protected AllReviewsQuery $allReviewsQuery,
        protected ReviewSortingQuery $sortingQuery
    ) {}

    /**
     * List pending reviews for the authenticated user
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->get('tab', 'pending');

        // Process expired grace periods automatically
        \App\Services\GracePeriodService::processExpiredGracePeriods();

        // Use DTOs for filters and sorting
        $filters = ReviewFiltersDTO::fromRequest($request->all());
        $sorting = SortingOptionsDTO::fromRequest($request->all());

        // Pending reviews
        $pendingQuery = $this->pendingReviewsQuery->get($user, $filters->toArray());
        $this->sortingQuery->apply($pendingQuery, $sorting->sortBy, $sorting->sortOrder);
        $pendingReviews = $pendingQuery->paginate(20)->appends($request->except('page'));
        $this->pendingReviewsQuery->autoUpdateOfficeDaysReviews($pendingReviews, $user);

        // Reviewed by me
        $reviewedQuery = $this->reviewedByMeQuery->get($user, $filters->toArray());
        $this->sortingQuery->apply($reviewedQuery, $sorting->sortBy, $sorting->sortOrder);
        $allReviewed = $reviewedQuery->get();
        $reviewedByMeFiltered = $this->reviewedByMeQuery->filterLatestPerTransaction($allReviewed);

        // Manually paginate
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;
        $currentPageItems = $reviewedByMeFiltered->slice((int)(($currentPage - 1) * $perPage), $perPage)->values();
        $reviewedByMe = new LengthAwarePaginator(
            $currentPageItems,
            $reviewedByMeFiltered->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        // Resubmission reviews - includes:
        // 1. Pending reviews with iteration > 1 (already resubmitted)
        // 2. Pending reviews returned from next step
        // 3. Reviews that current user returned (re_submit status) - to track what they sent back
        // BUT exclude transactions where the user is the creator
        // AND only show if received (not pending receive)
        $resubmissionQueryPending = $this->pendingReviewsQuery->get($user, $filters->toArray())
            ->where(function($q) {
                $q->where('iteration_number', '>', 1)
                  ->orWhere('return_source', 'from_next_step');
            })
            ->where('received_status', 'received') // Only show resubmissions that have been received
            ->whereHas('transaction', function($q) use ($user) {
                $q->where('created_by', '!=', $user->id); // Exclude if user is creator
            });

        // Also get reviews where this user returned them (status = re_submit)
        // BUT exclude transactions where this user is the creator (those should only show in transactions list)
        $resubmissionQueryReturned = TransactionReviewer::with([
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
        ])
        ->where('status', 're_submit')
        ->whereHas('transaction', function($q) use ($user) {
            $q->where('transaction_status', '!=', 'cancelled')
              ->where('created_by', '!=', $user->id); // Exclude if user is creator
        });

        if (!$user->isAdmin()) {
            $resubmissionQueryReturned->forReviewer($user->id);
        }

        // Apply filters to returned query
        if (!empty($filters->transactionCode)) {
            $resubmissionQueryReturned->whereHas('transaction', function ($q) use ($filters) {
                $q->where('transaction_code', 'like', '%' . $filters->transactionCode . '%');
            });
        }

        if (!empty($filters->transactionType)) {
            $resubmissionQueryReturned->whereHas('transaction.workflow.transactionType', function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters->transactionType . '%');
            });
        }

        if (!empty($filters->workflowId)) {
            $resubmissionQueryReturned->whereHas('transaction', function ($q) use ($filters) {
                $q->where('workflow_id', 'like', '%' . $filters->workflowId . '%');
            });
        }

        // Merge both queries and keep only latest reviewer per transaction
        $allResubmissions = $resubmissionQueryPending->get()
            ->merge($resubmissionQueryReturned->get())
            ->unique('id') // Remove duplicates by reviewer id
            ->groupBy('transaction_id')
            ->map(function($reviewers) {
                // For each transaction, prefer pending status over re_submit
                // This ensures we show the current pending reviewer if it exists
                $pending = $reviewers->where('status', 'pending')->first();
                return $pending ?: $reviewers->first();
            })
            ->values(); // Reset keys

        // Apply sorting
        $sortBy = $sorting->sortBy ?? 'created_at';
        $sortOrder = $sorting->sortOrder ?? 'desc';
        $allResubmissions = $allResubmissions->sortBy($sortBy, SORT_REGULAR, $sortOrder === 'desc')->values();

        // Manually paginate
        $currentPageResubmission = LengthAwarePaginator::resolveCurrentPage();
        $perPageResubmission = 20;
        $currentPageItemsResubmission = $allResubmissions->slice(($currentPageResubmission - 1) * $perPageResubmission, $perPageResubmission)->values();
        $resubmissionReviews = new LengthAwarePaginator(
            $currentPageItemsResubmission,
            $allResubmissions->count(),
            $perPageResubmission,
            $currentPageResubmission,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        $this->pendingReviewsQuery->autoUpdateOfficeDaysReviews($resubmissionReviews, $user);

        // Returned reviews shows two types of records for the current user:
        // 1. Records where THIS USER returned the transaction (their record has 'returned'/'re_submit'
        //    status) AND the transaction is still actively in a returned_to_* state.
        // 2. Records where the transaction was returned BACK TO THIS USER from a later step
        //    (their record is 'pending' with a non-null return_source indicating origin).
        //    These appear in both the Pending tab AND the Returned tab so the user can clearly
        //    see WHY the transaction is pending (it was returned to them).
        // The transaction's current_state will no longer be 'returned_to_%' once resubmitted,
        // so stale records from previous revision cycles are automatically excluded.
        $returnedQueryBase = TransactionReviewer::with([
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
        ])
        ->where(function($q) {
            // Case 1: This user returned the transaction to a previous/specific step (NOT origin)
            // Use selection_type to discriminate — 'origin' means return-to-originator,
            // 'previous' / 'specific' mean step returns we want to show here.
            $q->where(function($q1) {
                $q1->whereIn('status', ['returned', 're_submit'])
                   ->where('selection_type', '!=', 'origin');
            })
            // Case 2: Transaction was returned TO this user (pending with return_source set)
            // Exclude origin returns (selection_type = 'origin') — those belong in My Transactions.
            ->orWhere(function($q2) {
                $q2->where('status', 'pending')
                   ->whereNotNull('return_source')
                   ->where('selection_type', '!=', 'origin');
            });
        })
        ->whereHas('transaction', function($q) {
            // Only include transactions that are CURRENTLY in a non-origin returned state.
            // Excludes 'returned_to_origin' (seeded literal) and dynamic origin returns
            // where department_id matches origin_department_id (excluding the
            // 'returned_to_previous_step' literal which coincidentally may share the same dept).
            $q->where('current_state', 'like', 'returned_to_%')
              ->where(function($inner) {
                  $inner->where('current_state', 'returned_to_previous_step')
                        ->orWhere(function($x) {
                            $x->where('current_state', '!=', 'returned_to_origin')
                              ->whereColumn('department_id', '!=', 'origin_department_id');
                        });
              });
        });

        if (!$user->isAdmin()) {
            $returnedQueryBase->forReviewer($user->id);
        }

        // Apply filters
        if (!empty($filters->transactionCode)) {
            $returnedQueryBase->whereHas('transaction', function ($q) use ($filters) {
                $q->where('transaction_code', 'like', '%' . $filters->transactionCode . '%');
            });
        }

        if (!empty($filters->transactionType)) {
            $returnedQueryBase->whereHas('transaction.workflow.transactionType', function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters->transactionType . '%');
            });
        }

        if (!empty($filters->workflowId)) {
            $returnedQueryBase->whereHas('transaction', function ($q) use ($filters) {
                $q->where('workflow_id', 'like', '%' . $filters->workflowId . '%');
            });
        }

        // Get all returned reviews and keep only latest per transaction
        $allReturnedReviews = $returnedQueryBase->get()
            ->groupBy('transaction_id')
            ->map(function($reviewers) {
                return $reviewers->sortByDesc('reviewed_at')->first();
            })
            ->values();

        // Apply sorting
        $sortBy = $sorting->sortBy ?? 'created_at';
        $sortOrder = $sorting->sortOrder ?? 'desc';
        $allReturnedReviews = $allReturnedReviews->sortBy($sortBy, SORT_REGULAR, $sortOrder === 'desc')->values();
        
        $this->pendingReviewsQuery->autoUpdateOfficeDaysReviews($allReturnedReviews, $user);
        
        // Manually paginate
        $currentPageReturned = LengthAwarePaginator::resolveCurrentPage();
        $perPageReturned = 20;
        $currentPageItemsReturned = $allReturnedReviews->slice(($currentPageReturned - 1) * $perPageReturned, $perPageReturned)->values();
        $returnedReviews = new LengthAwarePaginator(
            $currentPageItemsReturned,
            $allReturnedReviews->count(),
            $perPageReturned,
            $currentPageReturned,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        // All reviews
        $allQuery = $this->allReviewsQuery->get($user, $filters->toArray());
        $this->sortingQuery->apply($allQuery, $sorting->sortBy, $sorting->sortOrder);
        $allReviewsAll = $allQuery->get();
        $this->allReviewsQuery->autoUpdateOfficeDaysReviews($allReviewsAll, $user);
        $allReviewsFiltered = $this->allReviewsQuery->filterLatestPerTransaction($allReviewsAll);

        // Manually paginate
        $currentPageAllReviews = LengthAwarePaginator::resolveCurrentPage();
        $perPageAllReviews = 20;
        $currentPageItemsAllReviews = $allReviewsFiltered->slice((int)(($currentPageAllReviews - 1) * $perPageAllReviews), $perPageAllReviews)->values();
        $allReviews = new LengthAwarePaginator(
            $currentPageItemsAllReviews,
            $allReviewsFiltered->count(),
            $perPageAllReviews,
            $currentPageAllReviews,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        // Stats using DTO
        $statsDTO = new ReviewStatsDTO(
            pending: $pendingReviews->total(),
            dueToday: $pendingReviews->getCollection()
                ->where('status', 'pending')
                ->where('received_status', 'received')
                ->filter(fn($r) => $r->due_date && is_today($r->due_date))
                ->count(),
            overdue: $pendingReviews->getCollection()
                ->where('status', 'pending')
                ->where('received_status', 'received')
                ->filter(fn($r) => $r->isOverdue())
                ->count(),
            all: $allReviews->total(),
            reviewed: $reviewedByMe->total(),
        );

        $stats = $statsDTO->toArray();
        $stats['resubmission'] = $resubmissionReviews->total();
        $stats['returned'] = $returnedReviews->total();

        // Get default grace period from cache (used for UI thresholds)
        $defaultGracePeriod = cache('default_grace_period_minutes', 60);

        return view('transactions.reviews.index', compact(
            'pendingReviews',
            'reviewedByMe',
            'allReviews',
            'resubmissionReviews',
            'returnedReviews',
            'stats',
            'tab',
            'defaultGracePeriod'
        ));
    }
    /**
     * Show the review action page where user can approve/reject
     */
    public function review(Request $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();

        // Process expired grace periods automatically
        \App\Services\GracePeriodService::processExpiredGracePeriods();

        // Authorize reviewer
        $this->authorizeReviewer($user, $reviewer);

        // // Ensure the review is still pending
        // if (!$this->ensureReviewIsPending($reviewer)) {
        //     return redirect()->route('transactions.reviews.index')
        //         ->with('error', 'This review has already been processed.');
        // }

        // Auto-update for office_days workflows
        $this->autoUpdateOfficeDaysReview($reviewer, $user);

        // Start processing timer if needed
        $this->startProcessingTimerIfNeeded($reviewer);

        // Load reviewer relationships
        $reviewer->load([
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

        // Get workflow progress
        $workflowProgress = $this->workflowEngine->getWorkflowProgress($reviewer->transaction);

        // Get next reviewer info
        $transaction = $reviewer->transaction;
        $nextReviewerInfoArray = $this->getNextReviewerInfo($transaction);
        $nextReviewerInfo = new NextReviewerInfoDTO(
            nextReviewer: $nextReviewerInfoArray['next_reviewer'],
            nextReviewerRecord: $nextReviewerInfoArray['next_reviewer_record'],
            isLastStep: $nextReviewerInfoArray['is_last_step']
        );

        // Extract for view compatibility
        $nextReviewer = $nextReviewerInfo->nextReviewer;
        $nextReviewerRecord = $nextReviewerInfo->nextReviewerRecord;
        $isLastStep = $nextReviewerInfo->isLastStep;
        // Get document tags for current reviewer's department
        $documentTags = \App\Models\DocumentTag::where('status', true)
            ->whereHas('departments', function($query) use ($reviewer) {
                $query->where('departments.id', $reviewer->department_id);
            })
            ->orderBy('name')
            ->get();

        // Check if workflow uses office_days and if today is a non-working day
        $isNonWorkingDay = false;
        $workflow = $reviewer->transaction->workflow;
        if ($workflow && $workflow->time_calculation_method === 'office_days') {
            $isNonWorkingDay = isNonWorkingDay();
        }

        return view('transactions.reviews.review', compact('reviewer', 'workflowProgress', 'nextReviewer', 'nextReviewerRecord', 'isLastStep', 'documentTags', 'isNonWorkingDay'));
    }

    /**
     * Approve the transaction review
     */
    public function approve(ApproveReviewRequest $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();

        // Authorize and validate
        $this->authorizeReviewer($user, $reviewer);

        if (!$this->ensureReviewIsPending($reviewer)) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This review has already been processed.');
        }

        if (!$this->ensureTransactionReceived($reviewer)) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This transaction must be marked as received before it can be reviewed.');
        }

        if ($this->checkNonWorkingDay($reviewer)) {
            return redirect()->back()
                ->with('error', 'Review actions cannot be performed on non-working days (weekends and holidays). Please come back on the next working day.');
        }

        $validated = $request->validated();

        try {
            $result = $this->approveAction->execute($reviewer, $user, $validated);

            $successMessage = $result['is_last_step']
                ? 'Transaction approved and completed. Awaiting confirmation from origin department.'
                : 'Transaction approved and forwarded to the next department.';

            return redirect()->route('transactions.reviews.index')
                ->with('success', $successMessage);
        } catch (\Exception $e) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'Failed to progress workflow: ' . $e->getMessage());
        }
    }

    /**
     * Return the transaction to a selected previous reviewer
     */
    public function return(ReturnReviewRequest $request, TransactionReviewer $reviewer)
    {
        $user = $request->user();

        // Authorize and validate
        $this->authorizeReviewer($user, $reviewer);

        if (!$this->ensureReviewIsPending($reviewer)) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This review has already been processed.');
        }

        if (!$this->ensureTransactionReceived($reviewer)) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'This transaction must be marked as received before it can be reviewed.');
        }

        if ($this->checkNonWorkingDay($reviewer)) {
            return redirect()->back()
                ->with('error', 'Review actions cannot be performed on non-working days (weekends and holidays). Please come back on the next working day.');
        }

        $validated = $request->validated();

        try {
            $this->returnAction->execute($reviewer, $user, $validated);
            
            // Get target details for success message
            if ($validated['return_target_reviewer_id'] === 'origin') {
                $targetName = $reviewer->transaction->creator->name ?? 'original submitter';
                $targetDept = $reviewer->transaction->originDepartment->name ?? 'origin department';
            } else {
                $targetReviewer = \App\Models\TransactionReviewer::find($validated['return_target_reviewer_id']);
                $targetName = $targetReviewer->reviewer->name ?? 'previous reviewer';
                $targetDept = $targetReviewer->department->name ?? 'department';
            }

            return redirect()->route('transactions.reviews.index')
                ->with('success', "Transaction returned to {$targetName} ({$targetDept}). They have been notified.");
        } catch (\Exception $e) {
            return redirect()->route('transactions.reviews.index')
                ->with('error', 'Failed to return transaction: ' . $e->getMessage());
        }
    }

    /**
     * Get urgent queue data (AJAX endpoint)
     */
    public function urgentQueue(Request $request)
    {
        $user = $request->user();

        // Get pending reviews for this user
        $pendingReviews = TransactionReviewer::with([
            'transaction.workflow',
            'transaction.originDepartment'
        ])
            ->where('status', 'pending')
            ->where('received_status', 'received')
            ->whereHas('transaction', function($q) {
                $q->where('transaction_status', '!=', 'cancelled');
            });

        if (!$user->isAdmin()) {
            $pendingReviews->where('reviewer_id', $user->id);
        }

        $pendingReviews = $pendingReviews->get();

        // Calculate urgency for each review
        $urgentQueue = [];
        $now = system_now();

        foreach ($pendingReviews as $review) {
            if (!$review->started_processing_at) {
                continue;
            }

            $expectedMinutes = $review->expected_processing_minutes ?? 30;
            $elapsedMinutes = $review->started_processing_at->diffInMinutes($now);
            $remainingMinutes = $expectedMinutes - $elapsedMinutes;
            $percentUsed = $expectedMinutes > 0 ? ($elapsedMinutes / $expectedMinutes) * 100 : 0;

            // Check if urgent: remaining time <= 0 OR percentage >= 80%
            if ($remainingMinutes <= 0 || $percentUsed >= 80) {
                $urgentQueue[] = [
                    'reviewer_id' => $review->id,
                    'transaction_id' => $review->transaction_id,
                    'transaction_code' => $review->transaction->transaction_code,
                    'transaction_type' => $review->transaction->workflow->transaction_name ?? 'N/A',
                    'origin_department' => $review->transaction->originDepartment->name ?? 'N/A',
                    'created_at' => $review->transaction->created_at->toIso8601String(),
                    'expected_minutes' => $expectedMinutes,
                    'elapsed_minutes' => $elapsedMinutes,
                    'remaining_minutes' => $remainingMinutes,
                    'percent_used' => round($percentUsed, 1),
                    'review_url' => route('transactions.reviews.review', $review),
                ];
            }
        }

        // Sort by remaining time (ascending) - most urgent first
        usort($urgentQueue, function($a, $b) {
            return $a['remaining_minutes'] <=> $b['remaining_minutes'];
        });

        return response()->json([
            'urgent' => $urgentQueue,
            'count' => count($urgentQueue),
        ]);
    }
}
