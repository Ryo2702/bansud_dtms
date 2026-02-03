<?php

namespace App\Services\Transaction;

use App\Models\Transaction;
use App\Models\TransactionLog;
use App\Models\Workflow;
use App\Models\User;
use App\Models\WorkflowLog;
use Illuminate\Support\Facades\DB;

class WorkflowEngineService
{
    /**
     * Initialize a new transaction with workflow
     */
    public function initializeTransaction(Transaction $transaction): void
    {
        $workflow = $transaction->workflow;

        if (!$workflow->hasWorkConfigured()) {
            throw new \Exception('Workflow has no configuration.');
        }

        $initialState = $workflow->getInitialState();

        $transaction->update([
            'current_state' => $initialState,
            'transaction_status' => 'in_progress',
            'revision_number' => 1,
        ]);
    }

    /**
     * Execute a workflow action
     */
    public function executeAction(
        Transaction $transaction,
        string $action,
        User $actor,
        ?string $remarks = null,
        ?int $returnToDepartmentId = null
    ): bool {
        try {
            DB::beginTransaction();

            $currentState = $transaction->current_state;
            $transitions = $transaction->workflow->getTransition();

            // Handle resubmit action on returned states
            // When a transaction is returned for resubmission, resubmitting should move it back to the returning department
            if (str_starts_with($currentState, 'returned_to_') && $action === 'resubmit') {
                // Find the department that returned it for resubmission
                $lastReturnedReviewer = $transaction->reviewers()
                    ->where('status', 're_submit')
                    ->latest('reviewed_at')
                    ->first();

                if ($lastReturnedReviewer && $lastReturnedReviewer->department) {
                    $departmentName = strtolower(str_replace(' ', '_', $lastReturnedReviewer->department->name));
                    $nextState = "pending_{$departmentName}_review";
                } else {
                    // Fallback to first step if we can't determine the returning department
                    $nextState = $transaction->workflow->getInitialState();
                }
            }
            // Allow forward approval on returned states by aliasing to resubmit
            // This supports UI semantics where reviewers "approve" after corrections.
            elseif (str_starts_with($currentState, 'returned_to_') && $action === 'approve') {
                $action = 'resubmit';
                // Determine next state same as resubmit
                $lastReturnedReviewer = $transaction->reviewers()
                    ->where('status', 're_submit')
                    ->latest('reviewed_at')
                    ->first();

                if ($lastReturnedReviewer && $lastReturnedReviewer->department) {
                    $departmentName = strtolower(str_replace(' ', '_', $lastReturnedReviewer->department->name));
                    $nextState = "pending_{$departmentName}_review";
                } else {
                    $nextState = $transaction->workflow->getInitialState();
                }
            }
            else {
                // Check if action is valid for current state
                if (!isset($transitions[$currentState][$action])) {
                    throw new \Exception("Action '{$action}' is not valid for current state '{$currentState}'.");
                }

                $nextState = $transitions[$currentState][$action];
            }

            // For reject action, we might need to determine the specific return destination
            if ($action === 'reject' && $returnToDepartmentId) {
                $nextState = $this->getReturnState($transaction, $returnToDepartmentId);
            }

            // Log the transition
            TransactionLog::create([
                'transaction_id' => $transaction->id,
                'from_state' => $currentState,
                'to_state' => $nextState,
                'action' => $action,
                'action_by' => $actor->id,
                'remarks' => $remarks,
            ]);

            // Update transaction state
            $updateData = ['current_state' => $nextState];

            // Align current_workflow_step with next pending review state
            if (preg_match('/pending_(.+)_review/', $nextState, $matches)) {
                $targetDept = str_replace('_', ' ', $matches[1]);
                $steps = $transaction->getWorkflowSteps();

                // Prefer explicit order and stable matching by department name
                foreach ($steps as $idx => $step) {
                    $name = $step['department_name'] ?? null;
                    $order = $step['order'] ?? ($idx + 1);
                    if ($name && strcasecmp($name, $targetDept) === 0) {
                        $updateData['current_workflow_step'] = (int) $order;
                        break;
                    }
                }
            }

            if ($nextState === 'completed') {
                $updateData['transaction_status'] = 'completed';
                $updateData['completed_at'] = now();
            } elseif ($nextState === 'cancelled') {
                $updateData['transaction_status'] = 'cancelled';
            } elseif (str_starts_with($nextState, 'returned_to_')) {
                // Increment revision on return
                $transaction->incrementRevision();
            }

            $transaction->update($updateData);

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get return state for a specific department
     */
    protected function getReturnState(Transaction $transaction, int $departmentId): string
    {
        $steps = $transaction->getWorkflowSteps();

        foreach ($steps as $step) {
            if ($step['department_id'] == $departmentId) {
                $deptName = $this->sanitizeDepartmentName($step['department_name']);
                return "returned_to_{$deptName}";
            }
        }

        throw new \Exception('Invalid return department.');
    }

    /**
     * Sanitize department name for state string
     */
    protected function sanitizeDepartmentName(string $name): string
    {
        return strtolower(str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9\s]/', '', $name)));
    }

    /**
     * Get available actions for a transaction and user
     */
    public function getAvailableActions(Transaction $transaction, User $user): array
    {
        $currentState = $transaction->current_state;
        $transitions = $transaction->workflow->getTransition();

        if (!isset($transitions[$currentState])) {
            return [];
        }

        $actions = [];
        $rawActions = $transitions[$currentState];

        // Check if user can perform actions on this state
        // (You may want to add department-based permission checks here)

        foreach ($rawActions as $action => $nextState) {
            $actions[] = [
                'action' => $action,
                'label' => $this->getActionLabel($action),
                'next_state' => $nextState,
                'requires_remarks' => in_array($action, ['reject', 'cancel']),
            ];
        }

        return $actions;
    }

    /**
     * Get human-readable action label
     */
    protected function getActionLabel(string $action): string
    {
        return match($action) {
            'approve' => 'Approve & Forward',
            'reject' => 'Return for Revision',
            'resubmit' => 'Resubmit',
            'cancel' => 'Cancel Transaction',
            default => ucfirst($action),
        };
    }

    /**
     * Get return options for reject action
     */
    public function getReturnOptions(Transaction $transaction): array
    {
        $steps = $transaction->getWorkflowSteps();
        $currentState = $transaction->current_state;

        // Find current step index
        $currentDept = $transaction->getCurrentDepartmentFromState();
        $currentIndex = -1;

        foreach ($steps as $index => $step) {
            if ($step['department_name'] === $currentDept) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex <= 0) {
            return [];
        }

        // Return option is always the previous step
        $previousStep = $steps[$currentIndex - 1] ?? null;

        if (!$previousStep) {
            return [];
        }

        return [
            [
                'department_id' => $previousStep['department_id'],
                'department_name' => $previousStep['department_name'],
            ]
        ];
    }

    /**
     * Get workflow progress visualization data
     */
    public function getWorkflowProgress(Transaction $transaction): array
    {
        $steps = $transaction->getWorkflowSteps();

        // If no steps from snapshot, try from workflow
        if (empty($steps)) {
            $steps = $transaction->workflow?->getWorkflowSteps() ?? [];
        }
        // Normalize step ordering by 'order' if present
        usort($steps, function ($a, $b) {
            $oa = $a['order'] ?? null;
            $ob = $b['order'] ?? null;
            if ($oa === null && $ob === null) return 0;
            if ($oa === null) return 1;
            if ($ob === null) return -1;
            return $oa <=> $ob;
        });

        $currentStep = $transaction->current_workflow_step;
        $currentState = $transaction->current_state;

        // Derive current step order from state when available to ensure alignment
        $currentOrderFromState = null;
        $currentDeptFromState = $transaction->getCurrentDepartmentFromState();
        if ($currentDeptFromState) {
            foreach ($steps as $idx => $s) {
                $name = $s['department_name'] ?? null;
                $order = $s['order'] ?? ($idx + 1);
                if ($name && strcasecmp($name, $currentDeptFromState) === 0) {
                    $currentOrderFromState = (int) $order;
                    break;
                }
            }
        }

        // Get all reviewers for this transaction with their details
        $reviewers = $transaction->reviewers()
            ->with('reviewer', 'department')
            ->orderBy('created_at')
            ->get();

        // Get all transaction logs
        $logs = $transaction->transactionLogs()
            ->with('actor')
            ->orderBy('created_at')
            ->get();

        $progress = [];

        foreach ($steps as $index => $step) {
            $stepNumber = $step['order'] ?? ($index + 1);
            $status = 'pending';

            $effectiveCurrent = $currentOrderFromState ?? $currentStep;
            if ($stepNumber < $effectiveCurrent) {
                $status = 'completed';
            } elseif ($stepNumber === $effectiveCurrent) {
                $status = str_starts_with($currentState, 'returned_to_') ? 'returned' : 'current';
            }

            // Find reviewers for this step (department)
            $stepReviewers = $reviewers->filter(function($reviewer) use ($step) {
                return $reviewer->department_id == $step['department_id'];
            });

            // Calculate processing time in minutes
            $processTimeValue = $step['process_time_value'] ?? 3;
            $processTimeUnit = $step['process_time_unit'] ?? 'days';
            $processingMinutes = match($processTimeUnit) {
                'minutes' => $processTimeValue,
                'hours' => $processTimeValue * 60,
                'days' => $processTimeValue * 24 * 60,
                'weeks' => $processTimeValue * 7 * 24 * 60,
                default => $processTimeValue * 24 * 60
            };

            $stepData = [
                'order' => $stepNumber,
                'department_id' => $step['department_id'],
                'department_name' => $step['department_name'],
                'process_time_value' => $processTimeValue,
                'process_time_unit' => $processTimeUnit,
                'processing_time' => $processingMinutes,
                'status' => $status,
            ];

            // Add reviewer information if available
            if ($stepReviewers->isNotEmpty()) {
                $latestReviewer = $stepReviewers->last(); // Get the last reviewer for this step (handles resubmissions)
                $stepData['reviewer_name'] = $latestReviewer->reviewer?->name ?? 'Unknown';
                $stepData['reviewed_at'] = $latestReviewer->reviewed_at;
                $stepData['received_at'] = $latestReviewer->received_at;
                $stepData['received_by'] = $latestReviewer->receivedBy?->name ?? null;
                $stepData['started_at'] = $latestReviewer->started_processing_at ?? $latestReviewer->received_at;
                $stepData['completed_at'] = $latestReviewer->action_taken_at ?? $latestReviewer->reviewed_at;

                // Determine action based on reviewer status
                if ($latestReviewer->status === 'approved') {
                    $stepData['action'] = 'approved';
                } elseif ($latestReviewer->status === 'rejected') {
                    $stepData['action'] = 'rejected';
                    $stepData['remarks'] = $latestReviewer->rejection_reason;
                } elseif ($latestReviewer->status === 'pending') {
                    $stepData['action'] = 'pending';
                }
            } elseif ($status === 'current') {
                // For current step without reviewer (not yet received), set started_at to transaction submission time
                // This allows the timer to start immediately when transaction is submitted
                $stepData['started_at'] = $transaction->submitted_at ?? $transaction->created_at;
            }

            // Add assigned staff from origin (not the reviewer of this step)
            if ($transaction->assignStaff) {
                $stepData['assigned_staff'] = $transaction->assignStaff->full_name;
            } elseif ($transaction->requested_by_staff_id && $transaction->requestedByStaff) {
                $stepData['assigned_staff'] = $transaction->requestedByStaff->full_name;
            }

            // Add transaction log remarks if available
            $relevantLog = $logs->filter(function($log) use ($step) {
                return strpos($log->to_state, strtolower(str_replace(' ', '_', $step['department_name']))) !== false
                    || strpos($log->remarks, $step['department_name']) !== false;
            })->last();

            if ($relevantLog && !isset($stepData['remarks'])) {
                $stepData['remarks'] = $relevantLog->remarks;
            }

            $progress[] = $stepData;
        }

        // Mark all as completed if transaction is done
        if ($transaction->isCompleted()) {
            foreach ($progress as &$step) {
                $step['status'] = 'completed';
            }
        }

        return ['steps' => $progress];
    }
}
