<?php

namespace App\Http\Controllers\Transaction;

use App\Actions\Transaction\CreateTransactionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\TransactionRequest;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Repositories\TransactionRepository;
use App\Repositories\WorkflowRepository;
use App\Services\Transaction\TrasactionService;
use App\Services\Transaction\ReviewerActionService;
use App\Services\DailyHourLimitService;
use App\Traits\Transaction\SortsTransactionQueries;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class TransactionController extends Controller
{
    use AuthorizesRequests;
    use SortsTransactionQueries;

    public function __construct(
        protected TrasactionService $transactionService,
        protected TransactionRepository $transactionRepository,
        protected WorkflowRepository $workflowRepository,
        protected CreateTransactionAction $createTransactionAction,
        protected ReviewerActionService $reviewerActionService
    ) {}



    /**
     * Display user's own transactions
     */
    public function list(Request $request)
    {
        $user = $request->user();

        // Process expired grace periods automatically
        \App\Services\GracePeriodService::processExpiredGracePeriods();

        $tab = $request->get('tab', 'all');
        $view = $request->get('view', 'created');
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        // Prepare filters
        $filters = [
            'workflow_id' => $request->get('workflow_id'),
            'transaction_code' => $request->get('transaction_code'),
            'transaction_type' => $request->get('transaction_type'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        // Get base query and apply filters
        $query = $this->transactionRepository->getBaseQueryForUser($user, $view);
        $query = $this->transactionRepository->withRelationships($query);
        $query = $this->transactionRepository->filterByStatusTab($query, $tab);
        $query = $this->transactionRepository->applyFilters($query, $filters);

        // Apply sorting
        $this->applySorting($query, $sortBy, $sortOrder, 'transactions');

        $transactions = $query->paginate(15);

        // Get statistics
        $stats = $this->transactionRepository->getStatistics($user, $view);

        // Classification labels for display
        $classificationLabels = [
            'simple' => 'Simple',
            'complex' => 'Complex',
            'highly_technical' => 'Highly Technical',
        ];

        // Time calculation method labels
        $timeCalculationLabels = [
            'office_days' => 'Office Days',
            'working_hours' => 'Working Hours',
        ];

        // Check if any workflow uses office_days to hide transaction type filter
        $hideTransactionTypeFilter = $this->workflowRepository->hasOfficeDaysWorkflow();

        return view('transactions.list', compact('transactions', 'stats', 'tab', 'view', 'sortBy', 'sortOrder', 'classificationLabels', 'timeCalculationLabels', 'hideTransactionTypeFilter'));
    }

    /**
     * Show form for creating a new transaction
     */
    public function create(Request $request)
    {
        $user = $request->user();

        // Get all data needed for transaction creation from repository
        $data = $this->workflowRepository->getTransactionCreationData($user);

        // Get daily hour limit information
        $dailyLimitInfo = [
            'enabled' => DailyHourLimitService::isEnabled(),
            'max_minutes' => DailyHourLimitService::MAX_DAILY_MINUTES,
            'accumulated_minutes' => DailyHourLimitService::getAccumulatedMinutesToday($user),
            'remaining_minutes' => DailyHourLimitService::getRemainingMinutes($user),
            'session_start' => DailyHourLimitService::getSessionStartTime($user)?->format('Y-m-d H:i:s'),
        ];

        // Classification labels for display
        $classificationLabels = [
            'simple' => 'Simple',
            'complex' => 'Complex',
            'highly_technical' => 'Highly Technical',
        ];

        // Time calculation method labels
        $timeCalculationLabels = [
            'office_days' => 'Office Days',
        ];

        return view('transactions.create', compact(
            'classificationLabels',
            'timeCalculationLabels',
            'dailyLimitInfo'
        ) + $data);
    }

    /**
     * Store a newly created transaction
     */
    public function store(TransactionRequest $request)
    {
        try {
            $transaction = $this->createTransactionAction->execute(
                $request->validated(),
                $request->user()
            );

            return redirect()
                ->route('transactions.show', $transaction)
                ->with('success', "Transaction {$transaction->transaction_code} created successfully!");

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to create transaction: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified transaction
     */
    public function show(Request $request, Transaction $transaction)
    {
        $transaction = $this->transactionService->getTransactionDetails($transaction);
        $workflowProgress = $this->transactionService->getWorkflowProgress($transaction);
        $availableActions = $this->transactionService->getAvailableActions(
            $transaction,
            request()->user()
        );


        // Classification labels for display
        $classificationLabels = [
            'simple' => 'Simple',
            'complex' => 'Complex',
            'highly_technical' => 'Highly Technical',
        ];

        // Time calculation method labels
        $timeCalculationLabels = [
            'office_days' => 'Office Days',
            'calendar_days' => 'Calendar Days',
            'working_hours' => 'Working Hours',
        ];

        // If AJAX request, return JSON with rendered HTML for modal
        if ($request->ajax() || $request->wantsJson()) {
            $html = view('transactions.partials.show-content', compact(
                'transaction',
                'workflowProgress',
                'availableActions',
                'classificationLabels',
                'timeCalculationLabels'
            ))->render();

            return response()->json([
                'success' => true,
                'html' => $html,
                'transaction' => $transaction
            ]);
        }

        return view('transactions.show', compact(
            'transaction',
            'workflowProgress',
            'availableActions',
            'classificationLabels',
            'timeCalculationLabels'
        ));
    }

    /**
     * Search transaction by document tracking number
     */
    public function search(Request $request)
    {
        $request->validate([
            'tracking_number' => 'required|string'
        ]);

        $trackingNumber = trim($request->tracking_number);

        // Search for transaction by exact transaction_code
        $transaction = Transaction::where('transaction_code', $trackingNumber)->first();

        if (!$transaction) {
            return back()->with('error', 'Transaction with tracking number "' . $trackingNumber . '" not found.');
        }

        // Check if user has access to view this transaction
        $user = $request->user();
        $canView = false;

        // Check if user is a reviewer for this transaction (pending review)
        $reviewer = $transaction->reviewers()
            ->where('reviewer_id', $user->id)
            ->where('status', 'pending')
            ->first();

        // If user is an active reviewer, redirect to review page
        if ($reviewer) {
            return redirect()->route('transactions.reviews.review', $reviewer);
        }

        // Admin can view all
        if ($user->isAdmin()) {
            $canView = true;
        }
        // Creator can view their own
        elseif ($transaction->created_by === $user->id) {
            $canView = true;
        }
        // Department staff can view if transaction is in their department or they're a reviewer
        elseif ($transaction->department_id === $user->department_id ||
                $transaction->origin_department_id === $user->department_id ||
                $transaction->reviewers()->where('reviewer_id', $user->id)->exists()) {
            $canView = true;
        }

        if (!$canView) {
            return back()->with('error', 'You are not authorized to view this transaction.');
        }

        return redirect()->route('transactions.show', $transaction->hashId);
    }
}
