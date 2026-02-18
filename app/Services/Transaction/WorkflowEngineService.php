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

        $updateData = [
            'current_state' => $initialState,
            'transaction_status' => 'in_progress',
            'revision_number' => 1,
        ];

        // Set department_id to the first step's department so that
        // PendingReviewsQuery's whereColumn match works correctly.
        // Without this, the transaction keeps the creator's department
        // which may differ from the first reviewing department.
        $steps = $transaction->getWorkflowSteps();
        if (!empty($steps)) {
            $firstStep = reset($steps);
            if (!empty($firstStep['department_id'])) {
                $updateData['department_id'] = $firstStep['department_id'];
            }
        }

        $transaction->update($updateData);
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
            $transitions = $transaction->getTransitions();

            // Handle resubmit action on returned states
            // When a transaction is returned for resubmission, resubmitting should move it back to the returning department
            if (str_starts_with($currentState, 'returned_to_') && $action === 'resubmit') {
                // Find the department that returned it for resubmission
                $lastReturnedReviewer = $transaction->reviewers()
                    ->whereIn('status', ['re_submit', 'returned'])
                    ->latest('reviewed_at')
                    ->first();

                // If the return was to origin, always restart from the beginning
                if ($lastReturnedReviewer && $lastReturnedReviewer->return_type === 'return_to_originator') {
                    $nextState = $this->resolveReturnToOriginNextState($transaction);
                } elseif ($lastReturnedReviewer && $lastReturnedReviewer->department) {
                    $departmentName = $this->sanitizeDepartmentName($lastReturnedReviewer->department->name);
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
                    ->whereIn('status', ['re_submit', 'returned'])
                    ->latest('reviewed_at')
                    ->first();

                // If the return was to origin, resolve the correct next state
                if ($lastReturnedReviewer && $lastReturnedReviewer->return_type === 'return_to_originator') {
                    $nextState = $this->resolveReturnToOriginNextState($transaction);
                } elseif ($lastReturnedReviewer && $lastReturnedReviewer->department) {
                    $departmentName = $this->sanitizeDepartmentName($lastReturnedReviewer->department->name);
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

            // For return_to_previous action, we might need to determine the specific return destination
            if ($action === 'return_to_previous' && $returnToDepartmentId) {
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

            // Align current_workflow_step and department_id with next pending review state
            if (preg_match('/pending_(.+)_review/', $nextState, $matches)) {
                $targetDept = str_replace('_', ' ', $matches[1]);
                $steps = $transaction->getWorkflowSteps();

                // Prefer explicit order and stable matching by department name
                foreach ($steps as $idx => $step) {
                    $name = $step['department_name'] ?? null;
                    $order = $step['order'] ?? ($idx + 1);
                    if ($name && strcasecmp($name, $targetDept) === 0) {
                        $updateData['current_workflow_step'] = (int) $order;
                        // Keep department_id in sync so PendingReviewsQuery can use it
                        // as a reliable "who owns this transaction right now" signal.
                        $updateData['department_id'] = $step['department_id'];
                        break;
                    }
                }
            }

            if ($nextState === 'completed') {
                $updateData['transaction_status'] = 'completed';
                $updateData['completed_at'] = system_now();
            } elseif ($nextState === 'cancelled') {
                $updateData['transaction_status'] = 'cancelled';
            } elseif (str_starts_with($nextState, 'returned_to_')) {
                // Increment revision on return (atomic update + refresh)
                $transaction->incrementRevision();
                // Transaction is now refreshed with updated revision_number
            }

            $transaction->update($updateData);

            // Update overall processing status after state change
            $transaction->fresh()->updateOverallProcessingStatus();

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
     * Resolve the next state after a "return to origin" transaction is approved/resubmitted
     * by the origin department.
     *
     * When a reviewer (e.g. MAYOR) does "return_to_originator", the transaction goes to the
     * origin dept (e.g. GSO). After GSO resubmits, the transaction should go BACK to the
     * reviewer who returned it (MAYOR), not restart from step 1 of the workflow (HRMO).
     *
     * Scenario A – Origin IS the first workflow step:
     *   The origin reviewer just approved, so we must advance to step 2 to avoid recreating a
     *   step-1 reviewer (infinite loop). If there is only one step we complete the workflow.
     *
     * Scenario B – Origin is OUTSIDE the workflow or at a non-first step:
     *   The origin dept was sent a return by some workflow reviewer. After origin resubmits,
     *   we must route back to the department that sent the return (the `return_to_originator`
     *   reviewer's department), NOT restart at workflow step 1.
     */
    protected function resolveReturnToOriginNextState(Transaction $transaction): string
    {
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $originDeptId = $transaction->origin_department_id;

        // Detect whether the origin department is the first workflow step.
        $isOriginFirstStep = !empty($steps) && ($steps[0]['department_id'] == $originDeptId);

        if ($isOriginFirstStep) {
            if (count($steps) > 1) {
                // Origin == step 1 and the origin reviewer has already approved.
                // Move forward to step 2 to avoid re-creating a step-1 reviewer (loop).
                $nextDeptName = $this->sanitizeDepartmentName($steps[1]['department_name']);
                return "pending_{$nextDeptName}_review";
            }

            // Only one workflow step (origin = step 1 = only step) → complete.
            return 'completed';
        }

        // Origin is outside or at a non-first step of the workflow.
        // Find the reviewer who did return_to_originator — the transaction should route back
        // to that department (the one that initiated the return to origin).
        $returnerReviewer = $transaction->reviewers()
            ->where('return_type', 'return_to_originator')
            ->where('status', 'returned')
            ->latest('reviewed_at')
            ->first();

        if ($returnerReviewer && $returnerReviewer->department) {
            $returnerDeptName = $this->sanitizeDepartmentName($returnerReviewer->department->name);
            return "pending_{$returnerDeptName}_review";
        }

        // Ultimate fallback: restart at step 1.
        return $transaction->workflow->getInitialState();
    }

    /**
     * Sanitize department name for state string
     */
    protected function sanitizeDepartmentName(string $name): string
    {
        return strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($name)));
    }

    /**
     * Get available actions for a transaction and user
     */
    public function getAvailableActions(Transaction $transaction, User $user): array
    {
        $currentState = $transaction->current_state;
        $transitions = $transaction->getTransitions();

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
                'requires_remarks' => in_array($action, ['return_to_previous', 'cancel']),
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
            'return_to_previous' => 'Return for Revision',
            'resubmit' => 'Resubmit',
            'cancel' => 'Cancel Transaction',
            default => ucfirst($action),
        };
    }

    /**
     * Get return options for return_to_previous action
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

            // Find reviewers for this step (department)
            $stepReviewers = $reviewers->filter(function($reviewer) use ($step) {
                return $reviewer->department_id == $step['department_id'];
            });

            // Determine initial status
            if ($stepNumber < $effectiveCurrent) {
                $status = 'completed';
            } elseif ($stepNumber === $effectiveCurrent) {
                // This is the active step — even in returned_to_ states, this step is the
                // TARGET of the return and needs to take action, so it should be 'current'.
                // The step that PERFORMED the return will get 'returned' via the reviewer override below.
                $status = 'current';
            }

            // Override status based on reviewer status
            if ($stepReviewers->isNotEmpty()) {
                $latestReviewer = $stepReviewers->last();
                if ($latestReviewer->status === 'returned') {
                    $status = 'returned';
                }
            }

            // Get processing time directly from expected_processing_minutes
            $processingMinutes = $step['expected_processing_minutes'] ?? $step['processing_time'] ?? 0;

            $stepData = [
                'order' => $stepNumber,
                'department_id' => $step['department_id'],
                'department_name' => $step['department_name'],
                'expected_processing_minutes' => $processingMinutes,
                'expected_processing_time' => $processingMinutes, // deprecated alias
                'processing_time' => $processingMinutes, // deprecated alias
                'status' => $status,
            ];

            // Add reviewer information if available
            if ($stepReviewers->isNotEmpty()) {
                $latestReviewer = $stepReviewers->last(); // Get the last reviewer for this step (handles resubmissions)
                $stepData['reviewer_name'] = $latestReviewer->reviewer?->name ?? 'Unknown';
                $stepData['reviewed_at'] = $latestReviewer->reviewed_at;
                $stepData['received_at'] = $latestReviewer->received_at;
                $stepData['received_by'] = $latestReviewer->receivedBy?->name ?? null;
                $stepData['received_status'] = $latestReviewer->received_status;
                $stepData['iteration_number'] = $latestReviewer->iteration_number ?? 1;
                // Only use started_processing_at for timer - don't fall back to received_at
                $stepData['started_at'] = $latestReviewer->started_processing_at;
                $stepData['completed_at'] = $latestReviewer->action_taken_at ?? $latestReviewer->reviewed_at;

                // Determine action based on reviewer status
                if ($latestReviewer->status === 'approved') {
                    $stepData['action'] = 'approved';
                } elseif ($latestReviewer->status === 'returned') {
                    $stepData['action'] = 'returned';
                    $stepData['return_type'] = $latestReviewer->return_type ?? 'return_for_resubmission';
                    $stepData['remarks'] = $latestReviewer->return_reason ?? $latestReviewer->review_return_reason ?? $latestReviewer->rejection_reason;
                    $stepData['return_category'] = $latestReviewer->return_reason_category ?? null;
                } elseif ($latestReviewer->status === 'pending') {
                    $stepData['action'] = 'pending';
                }
            }
            // Note: For current step without reviewer or not yet started processing,
            // started_at will be null and no timer will be shown until processing actually begins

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
                if ($step['status'] !== 'completed') {
                    $step['status'] = 'completed';
                }
            }
        }

        return ['steps' => $progress];
    }
}
