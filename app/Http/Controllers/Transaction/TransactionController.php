<?php

namespace App\Http\Controllers\Transaction;

use App\Helpers\NotificationHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\TransactionRequest;
use App\Http\Requests\Transaction\ExecuteActionRequest;
use App\Models\Transaction;
use App\Models\Workflow;
use App\Models\Department;
use App\Models\AssignStaff;
use App\Services\Transaction\TrasactionService;
use App\Services\Transaction\TransactionPrintService;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class TransactionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected TrasactionService $transactionService,
        protected TransactionPrintService $printService
    ) {}



    /**
     * Display user's own transactions
     */
    public function list(Request $request)
    {
        $user = $request->user();

        $tab = $request->get('tab', 'all');
        $view = $request->get('view', 'created'); // 'created' or 'requested'
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $transactionCode = $request->get('transaction_code');
        $transactionType = $request->get('transaction_type');
        $workflowId = $request->get('workflow_id');
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        // Build base query based on view
        // Admin can see all transactions from all departments
        if ($user->isAdmin()) {
            $query = Transaction::query();
        } else {
            $query = match($view) {
                'requested' => Transaction::where('requested_by', $user->id), // Transactions requested by user
                default => Transaction::where('created_by', $user->id), // Transactions created by user
            };
        }

        $query->with(['workflow', 'transactionType', 'assignStaff', 'department', 'currentReviewer', 'originDepartment',
                      'creator', 'requester', 'requestedByStaff', 'reviewers' => function($query) {
                $query->where('status', 're_submit')->latest('reviewed_at');
            }, 'reviewers.reviewer', 'reviewers.department']);

        // Filter by status tab
        $transactions = match($tab) {
            'in_progress' => $query->clone()
                ->where('transaction_status', 'in_progress')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%');
                }),
            'completed' => $query->clone()->where('transaction_status', 'completed'),
            'pending_receipt' => $query->clone()
                ->where('transaction_status', 'completed')
                ->where('receiving_status', 'pending')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%');
                }),
            'cancelled' => $query->clone()->where('transaction_status', 'cancelled'),
            'rejected' => $query->clone()->where('current_state', 'like', 'returned_to_%'),
            default => $query->clone()->where('transaction_status', '!=', 'completed'),
        };

        // Apply workflow_id (TS#) filter
        if ($workflowId) {
            $transactions->where('workflow_id', 'like', '%' . $workflowId . '%');
        }

        // Apply transaction code filter
        if ($transactionCode) {
            $transactions->where('transaction_code', 'like', '%' . $transactionCode . '%');
        }

        // Apply transaction type filter
        if ($transactionType) {
            $transactions->whereHas('workflow', function($q) use ($transactionType) {
                $q->where('transaction_name', 'like', '%' . $transactionType . '%');
            });
        }

        // Apply date filters
        if ($dateFrom) {
            $transactions->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $transactions->whereDate('created_at', '<=', $dateTo);
        }

        // Apply sorting
        $this->applySorting($transactions, $sortBy, $sortOrder);

        $transactions = $transactions->paginate(15);

        // Stats for tabs - separate for created and requested
        // Admin can see all transactions from all departments
        if ($user->isAdmin()) {
            $baseQuery = Transaction::query();
        } else {
            $baseQuery = match($view) {
                'requested' => Transaction::where('requested_by', $user->id),
                default => Transaction::where('created_by', $user->id),
            };
        }

        $stats = [
            'all' => $baseQuery->clone()->where('transaction_status', '!=', 'completed')->count(),
            'in_progress' => $baseQuery->clone()
                ->where('transaction_status', 'in_progress')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%');
                })
                ->count(),
            'rejected' => $baseQuery->clone()
                ->where('current_state', 'like', 'returned_to_%')
                ->count(),
            'pending_receipt' => $baseQuery->clone()
                ->where('transaction_status', 'completed')
                ->where('receiving_status', 'pending')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%');
                })
                ->count(),
            'completed' => $baseQuery->clone()
                ->where('transaction_status', 'completed')
                ->count(),
            'cancelled' => $baseQuery->clone()->where('transaction_status', 'cancelled')->count(),
        ];

        // Classification labels for display
        $classificationLabels = [
            'simple' => 'Simple',
            'complex' => 'Complex',
            'highly_technical' => 'Highly Technical',
        ];

        // Time calculation method labels
        $timeCalculationLabels = [
            'business_days' => 'Business Days',
            'calendar_days' => 'Calendar Days',
            'working_hours' => 'Working Hours',
        ];

        return view('transactions.list', compact('transactions', 'stats', 'tab', 'view', 'sortBy', 'sortOrder', 'classificationLabels', 'timeCalculationLabels'));
    }

    /**
     * Show form for creating a new transaction
     */
    public function create(Request $request)
    {
        $user = $request->user();

        // Get active workflows - filter by user's department if origin_departments is set
        $workflows = Workflow::where('status', true)
            ->with([
                'documentTags' => function ($query) {
                    $query->where('status', true);
                },
                'transactionType'
            ])
            ->get()
            ->filter(function ($workflow) use ($user) {
                // If no origin departments set, workflow is available to all
                if (empty($workflow->origin_departments)) {
                    return true;
                }
                // Check if user's department is in origin departments
                return in_array($user->department_id, $workflow->origin_departments);
            })
            ->values();

        // Only show staff from the user's department
        $assignStaff = AssignStaff::active()
            ->where('department_id', $user->department_id)
            ->get();

        // Get departments with head information for workflow editing
        $departmentsCollection = Department::where('status', true)
            ->with('head')
            ->orderBy('name')
            ->get();

        $departments = $departmentsCollection->map(function($dept) {
            return [
                'id' => $dept->id,
                'name' => $dept->name,
                'code' => $dept->code,
                'head_name' => $dept->head ? $dept->head->name : null,
                'logo_url' => $dept->getLogoUrl()
            ];
        })->values()->all();

        // Get all active document tags for heads to attach
        $documentTags = \App\Models\DocumentTag::where('status', true)
            ->orderBy('name')
            ->get();

        // Build workflows data with all details
        $workflowsData = $workflows->map(function($workflow) use ($departments) {
            // Enrich workflow steps with head names and logo URLs from departments
            $workflowSteps = $workflow->getWorkflowSteps();

            $deptMap = [];
            foreach ($departments as $dept) {
                $deptMap[$dept['id']] = [
                    'head_name' => $dept['head_name'],
                    'logo_url' => $dept['logo_url'],
                    'name' => $dept['name']
                ];
            }

            foreach ($workflowSteps as &$step) {
                if (isset($step['department_id']) && isset($deptMap[$step['department_id']])) {
                    $step['department_head'] = $deptMap[$step['department_id']]['head_name'];
                    $step['department_logo'] = $deptMap[$step['department_id']]['logo_url'];
                    $step['department_name'] = $deptMap[$step['department_id']]['name'];
                }
            }
            unset($step);

            return [
                'id' => $workflow->id,
                'transaction_name' => $workflow->transactionType?->name ?? $workflow->display_transaction_name,
                'description' => $workflow->description,
                'classification' => $workflow->classification,
                'time_calculation_method' => $workflow->time_calculation_method,
                'allow_step_skipping' => $workflow->allow_step_skipping,
                'steps' => $workflowSteps,
                'document_tags' => $workflow->documentTags
            ];
        })->keyBy('id');

        // Classification labels for display
        $classificationLabels = [
            'simple' => 'Simple',
            'complex' => 'Complex',
            'highly_technical' => 'Highly Technical',
        ];

        // Time calculation method labels
        $timeCalculationLabels = [
            'business_days' => 'Business Days',
            'calendar_days' => 'Calendar Days',
            'working_hours' => 'Working Hours',
        ];

        return view('transactions.create', compact(
            'workflows',
            'workflowsData',
            'assignStaff',
            'departments',
            'documentTags',
            'classificationLabels',
            'timeCalculationLabels'
        ));
    }

    /**
     * Store a newly created transaction
     */
    public function store(TransactionRequest $request)
    {
        try {
            $validated = $request->validated();
            $user = $request->user();

            // If requested_by is not provided, default to the creator
            if (!isset($validated['requested_by'])) {
                $validated['requested_by'] = 'user_' . $user->id;
            }

            $transaction = $this->transactionService->createTransaction(
                $validated,
                $user
            );

            // Send notification to requester if different from creator
            if ($transaction->requested_by !== $transaction->created_by || $transaction->requested_by_staff_id) {
                NotificationHelper::notifyTransactionCreatedForRequester($transaction);
            }

            // Print receipt
            $this->printService->printReceipt($transaction);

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
            'business_days' => 'Business Days',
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
     * Update the specified transaction
     */
    public function update(TransactionRequest $request, Transaction $transaction)
    {
        try {
            // Skip update if no changes
            if (!$request->hasChanges()) {
                return redirect()
                    ->route('transactions.show', $transaction)
                    ->with('info', 'No changes detected.');
            }

            $transaction = $this->transactionService->updateTransaction(
                $transaction,
                $request->validated()
            );

            return redirect()
                ->route('transactions.show', $transaction)
                ->with('success', 'Transaction updated successfully!');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to update transaction: ' . $e->getMessage());
        }
    }

    /**
     * Execute a workflow action on the transaction
     */
    public function executeAction(ExecuteActionRequest $request, Transaction $transaction)
    {
        try {
            $this->transactionService->executeAction(
                $transaction,
                $request->input('action'),
                $request->user(),
                $request->input('remarks'),
                $request->input('return_to_department_id')
            );

            $actionLabels = [
                'approve' => 'approved',
                'reject' => 'returned',
                'resubmit' => 'resubmitted',
                'cancel' => 'cancelled',
            ];

            $actionLabel = $actionLabels[$request->input('action')] ?? 'processed';

            return redirect()
                ->route('transactions.show', $transaction)
                ->with('success', "Transaction has been {$actionLabel} successfully!");

        } catch (\Exception $e) {
            return back()->with('error', 'Failed to process action: ' . $e->getMessage());
        }
    }

    /**
     * Display transaction workflow progress/tracker
     */
    public function tracker(Transaction $transaction)
    {
        $transaction = $this->transactionService->getTransactionDetails($transaction);
        $workflowProgress = $this->transactionService->getWorkflowProgress($transaction);

        return view('transactions.tracker', compact('transaction', 'workflowProgress'));
    }

    /**
     * Display transaction history/logs
     */
    public function history(Transaction $transaction)
    {
        $transaction->load(['transactionLogs.actionBy', 'reviewers.reviewer']);

        return view('transactions.history', compact('transaction'));
    }

    /**
     * Get default workflow configuration for a transaction (from its workflow template)
     */
    public function getDefaultWorkflowConfig(Transaction $transaction)
    {
        $workflow = $transaction->workflow;

        return response()->json([
            'success' => true,
            'workflow_config' => $workflow->workflow_config,
        ]);
    }

    /**
     * Get workflow configuration for a specific workflow (AJAX)
     */
    public function getWorkflowConfig(Workflow $workflow)
    {
        return response()->json([
            'success' => true,
            'workflow' => [
                'id' => $workflow->id,
                'transaction_name' => $workflow->transaction_name,
                'description' => $workflow->description,
                'classification' => $workflow->classification,
                'workflow_config' => $workflow->workflow_config,
                'document_tags' => $workflow->documentTags,
            ],
        ]);
    }

    /**
     * Cancel a transaction
     */
    public function cancel(Request $request, Transaction $transaction)
    {
        $user = $request->user();

        // Admin can cancel any transaction, otherwise check if user is the creator
        if (!$user->isAdmin() && $user->id !== $transaction->created_by) {
            abort(403, 'You are not authorized to cancel this transaction.');
        }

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
        \App\Models\TransactionLog::create([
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
        if (!$user->isAdmin() && $user->department_id !== $transaction->origin_department_id) {
            abort(403, 'You are not authorized to confirm receipt of this transaction.');
        }

        // Check if transaction is completed and pending receiving
        if ($transaction->transaction_status !== 'completed' || $transaction->receiving_status !== 'pending') {
            return redirect()->back()
                ->with('error', 'This transaction cannot be confirmed at this time.');
        }

        // Update receiving status to received
        $transaction->update([
            'receiving_status' => 'received',
            'received_at' => now(),
        ]);

        // Log the final confirmation
        \App\Models\TransactionLog::create([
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
        if (!$user->isAdmin() && $user->department_id !== $transaction->origin_department_id) {
            abort(403, 'You are not authorized to update this transaction.');
        }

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
        \App\Models\TransactionLog::create([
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
        if (!$user->isAdmin() && $transaction->created_by !== $user->id) {
            abort(403, 'You are not authorized to resubmit this transaction.');
        }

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

        foreach ($steps as $index => $step) {
            if (isset($step['department_id']) && $step['department_id'] == $lastReturnedReviewer->department_id) {
                $returningDepartmentStep = $index + 1; // 1-indexed
                break;
            }
        }

        if (!$returningDepartmentStep) {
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

            // Create a new reviewer entry for the department that returned it
            $nextReviewerUser = null;

            if ($lastReturnedReviewer->reviewer_id) {
                $nextReviewerUser = \App\Models\User::find($lastReturnedReviewer->reviewer_id);
            }

            if (!$nextReviewerUser) {
                $nextReviewerUser = \App\Models\User::where('department_id', $lastReturnedReviewer->department_id)
                    ->where('type', 'Head')
                    ->first();
            }

            if ($nextReviewerUser) {
                $reviewer = \App\Models\TransactionReviewer::create([
                    'transaction_id' => $transaction->id,
                    'reviewer_id' => $nextReviewerUser->id,
                    'department_id' => $nextReviewerUser->department_id,
                    'requested_by' => $transaction->requested_by ?? $transaction->created_by,
                    'status' => 'pending',
                    'received_status' => 'pending',
                    'due_date' => now()->addDays(3),
                    'iteration_number' => ($lastReturnedReviewer->iteration_number ?? 1) + 1,
                    'previous_reviewer_id' => $lastReturnedReviewer->reviewer_id,
                ]);

                // Update transaction to the correct step and department
                $transaction->update([
                    'department_id' => $nextReviewerUser->department_id,
                    'current_workflow_step' => $returningDepartmentStep,
                ]);

                // Send notification to the reviewer
                \App\Helpers\NotificationHelper::notifyNewReview($transaction, $nextReviewerUser, $reviewer);
            }

            return redirect()->route('transactions.list', ['tab' => 'in_progress'])
                ->with('success', 'Transaction resubmitted successfully and sent back for review.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to resubmit transaction: ' . $e->getMessage());
        }
    }

    /**
     * Apply sorting to the query based on sort parameters
     */
    protected function applySorting($query, string $sortBy, string $sortOrder): void
    {
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc']) ? strtolower($sortOrder) : 'desc';

        switch ($sortBy) {
            case 'id':
                $query->orderBy('transactions.id', $sortOrder);
                break;
            case 'workflow_id':
                $query->orderBy('transactions.workflow_id', $sortOrder);
                break;
            case 'transaction_code':
                $query->orderBy('transactions.transaction_code', $sortOrder);
                break;
            case 'urgency':
                $query->orderBy('transactions.urgency', $sortOrder);
                break;
            case 'status':
                $query->orderBy('transactions.transaction_status', $sortOrder);
                break;
            case 'due_date':
                $query->orderBy('transactions.due_date', $sortOrder);
                break;
            case 'created_at':
            default:
                $query->orderBy('transactions.created_at', $sortOrder);
        }
    }

    /**
     * Send reminder notification for overdue or not-received transactions
     */
    public function sendReminder(Request $request, Transaction $transaction)
    {
        try {
            $user = $request->user();

            // Check authorization - only creator and admins can send reminders
            if ($user->id !== $transaction->created_by && !$user->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to send reminders for this transaction.'
                ], 403);
            }

            // Load necessary relationships
            $transaction->load(['originDepartment.head', 'currentReviewer.reviewer']);

            // Determine who to send the reminder to
            $recipients = [];
            $reminderType = '';

            // Check if beyond processing time
            $isBeyondProcessing = $transaction->due_date && $transaction->due_date->isPast();

            // Check if not received by origin department (completed transaction)
            $isNotReceivedByOrigin = $transaction->receiving_status === 'pending' && $transaction->transaction_status === 'completed';

            // Check if current reviewer hasn't received the transaction
            $currentReviewer = $transaction->currentReviewer;
            $isNotReceivedByReviewer = $currentReviewer &&
                                       $currentReviewer->received_status === 'pending' &&
                                       $transaction->transaction_status === 'in_progress';

            if ($isNotReceivedByOrigin) {
                // Send reminder to origin department head for completed but not received transaction
                if ($transaction->originDepartment && $transaction->originDepartment->head) {
                    $recipients[] = $transaction->originDepartment->head;
                    $reminderType = 'not_received_origin';
                }
            } elseif ($isNotReceivedByReviewer) {
                // Send reminder to current reviewer who hasn't received the transaction yet
                if ($currentReviewer->reviewer) {
                    $recipients[] = $currentReviewer->reviewer;
                    $reminderType = 'not_received_reviewer';
                }
            } elseif ($isBeyondProcessing) {
                // Send reminder to current reviewer for overdue transaction
                if ($currentReviewer && $currentReviewer->reviewer) {
                    $recipients[] = $currentReviewer->reviewer;
                    $reminderType = 'overdue';
                }
            }

            if (empty($recipients)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No recipients found for this reminder.'
                ], 400);
            }

            // Create notifications for each recipient
            foreach ($recipients as $recipient) {
                NotificationHelper::notifyTransactionReminder(
                    $transaction,
                    $recipient,
                    $reminderType,
                    $user
                );
            }

            // Log the reminder action
            $reminderRemarks = match($reminderType) {
                'overdue' => 'Transaction beyond processing time',
                'not_received_reviewer' => 'Reviewer has not received transaction',
                'not_received_origin' => 'Origin department has not confirmed receipt',
                default => 'Reminder sent'
            };

            \App\Models\TransactionLog::create([
                'transaction_id' => $transaction->id,
                'from_state' => $transaction->current_state,
                'to_state' => $transaction->current_state,
                'action' => 'send_reminder',
                'action_by' => $user->id,
                'remarks' => "Reminder sent: " . $reminderRemarks,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Reminder has been sent successfully.',
                'recipients_count' => count($recipients),
                'recipients' => array_map(function($recipient) {
                    return [
                        'id' => $recipient->id,
                        'name' => $recipient->name,
                        'email' => $recipient->email,
                        'department' => $recipient->department?->name
                    ];
                }, $recipients),
                'reminder_type' => $reminderType
            ]);
        } catch (\Exception $e) {
            \Log::error('Error sending reminder for transaction ' . $transaction->id . ': ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while sending the reminder: ' . $e->getMessage()
            ], 500);
        }
    }
}
