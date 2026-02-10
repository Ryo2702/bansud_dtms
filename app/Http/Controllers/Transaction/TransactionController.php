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

        return view('transactions.create', compact(
            'classificationLabels',
            'timeCalculationLabels'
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
