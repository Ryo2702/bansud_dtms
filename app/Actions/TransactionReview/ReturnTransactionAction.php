<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\ProcessingTimeService;
use App\Services\Transaction\WorkflowEngineService;
use Illuminate\Support\Facades\DB;

class ReturnTransactionAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
        protected WorkflowEngineService $workflowEngine
    ) {}

    /**
     * Execute the return action based on selected return target
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data): void
    {
        DB::transaction(function () use ($reviewer, $user, $data) {
            $this->doExecute($reviewer, $user, $data);
        });
    }

    /**
     * Internal execute logic wrapped in DB transaction
     */
    protected function doExecute(TransactionReviewer $reviewer, User $user, array $data): void
    {
        $transaction = $reviewer->transaction;
        $returnTargetReviewerId = $data['return_target_reviewer_id'];

        // Handle "return to origin" case
        if ($returnTargetReviewerId === 'origin') {
            $this->executeReturnToOrigin($reviewer, $user, $data);
            return;
        }

        // Get the target reviewer to return to
        $targetReviewer = TransactionReviewer::find($returnTargetReviewerId);
        
        if (!$targetReviewer) {
            throw new \Exception('Target reviewer not found.');
        }

        // Validate the target reviewer belongs to this transaction
        if ($targetReviewer->transaction_id !== $transaction->id) {
            throw new \Exception('Invalid target reviewer for this transaction.');
        }

        $isValidTarget = ($targetReviewer->revision_number < $reviewer->revision_number) ||
                        ($targetReviewer->revision_number === $reviewer->revision_number && 
                         $targetReviewer->created_at < $reviewer->created_at);
        
        if (!$isValidTarget) {
            throw new \Exception('Cannot return to a reviewer that is not before the current reviewer.');
        }

        // Pause processing and record time spent
        $this->processingTimeService->pauseProcessing($reviewer);

        // Determine selection type based on target reviewer
        $selectionType = $this->determineSelectionType($targetReviewer, $transaction);

        // Update current reviewer status
        $reviewer->update([
            'status' => 'returned',
            'return_type' => $this->determineReturnType($targetReviewer, $transaction),
            'reviewed_at' => system_now(),
            'return_reason' => $data['return_reason'] ?? null,
            'review_return_reason_category' => $data['return_reason_category'] ?? null,
            'has_been_returned' => true,
        ]);

        // Update transaction processing time
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Get target step information
        $targetDepartmentId = $targetReviewer->department_id;
        $targetDepartmentName = $targetReviewer->department->name;
        $sanitizedName = $this->sanitizeDepartmentName($targetDepartmentName);
        $targetState = "returned_to_{$sanitizedName}";

        // Find the step number for the target department
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $targetStepNumber = 1;
        
        foreach ($steps as $index => $step) {
            if ($step['department_id'] == $targetDepartmentId) {
                $targetStepNumber = $index + 1;
                break;
            }
        }

        // Calculate new revision number BEFORE using it
        $newRevisionNumber = $reviewer->revision_number + 1;

        // Log the return action before state change
        $previousState = $transaction->current_state;
        
        // Update transaction state to target step (also increment revision_number so
        // the currentReviewer relationship can find the new pending reviewer)
        $transaction->update([
            'current_state' => $targetState,
            'current_workflow_step' => $targetStepNumber,
            'department_id' => $targetDepartmentId,
            'revision_number' => $newRevisionNumber,
        ]);

        // Log the return action
        \App\Models\TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $previousState,
            'to_state' => $targetState,
            'action' => 'return_to_step',
            'action_by' => $user->id,
            'remarks' => ($data['return_reason'] ?? '') . " (Returned to: {$targetReviewer->reviewer->name} - {$targetDepartmentName}, Revision #{$newRevisionNumber})",
        ]);

        // Refresh transaction
        $transaction->refresh();

        // Create new reviewer record for the target reviewer with incremented revision
        $this->assignTargetReviewer($transaction, $targetReviewer, $newRevisionNumber, $selectionType);

        // Send notification
        $transaction->refresh();
        $newReviewer = $transaction->currentReviewer;
        if ($newReviewer && $newReviewer->reviewer) {
            NotificationHelper::notifyTransactionReturned(
                $transaction,
                $newReviewer->reviewer,
                ($data['return_reason'] ?? '') . " (Revision #{$newRevisionNumber})"
            );
        }
    }

    /**
     * Execute return to origin (return to the creator/originating department)
     */
    protected function executeReturnToOrigin(TransactionReviewer $reviewer, User $user, array $data): void
    {
        $transaction = $reviewer->transaction;

        // Pause processing and record time spent
        $this->processingTimeService->pauseProcessing($reviewer);

        // Increment revision number before creating new reviewer
        $newRevisionNumber = $reviewer->revision_number + 1;

        // Update current reviewer status
        $reviewer->update([
            'status' => 'returned',
            'return_type' => 'return_to_originator',
            'reviewed_at' => system_now(),
            'return_reason' => $data['return_reason'] ?? null,
            'review_return_reason_category' => $data['return_reason_category'] ?? null,
            'has_been_returned' => true,
        ]);

        // Update transaction processing time
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Return to origin department (first step)
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $firstStep = $steps[0] ?? null;

        if (!$firstStep) {
            throw new \Exception('Workflow steps not found.');
        }

        $originDepartmentId = $transaction->origin_department_id ?? $firstStep['department_id'];
        $originDepartment = \App\Models\Department::find($originDepartmentId);
        $sanitizedName = $this->sanitizeDepartmentName($originDepartment->name);
        $targetState = "returned_to_{$sanitizedName}";
        
        // Update transaction to first step with new revision number
        $transaction->update([
            'current_state' => $targetState,
            'current_workflow_step' => 1,
            'department_id' => $originDepartmentId,
            'revision_number' => $newRevisionNumber,
        ]);

        // Log the return action
        \App\Models\TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $reviewer->transaction->current_state,
            'to_state' => $targetState,
            'action' => 'return_to_origin',
            'action_by' => $user->id,
            'remarks' => ($data['return_reason'] ?? '') . " (Returned to origin: {$originDepartment->name})",
        ]);

        // Get the original first reviewer if exists, otherwise get department head or default reviewer
        $originalFirstReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
            ->where('department_id', $originDepartmentId)
            ->orderBy('created_at', 'asc')
            ->first();

        // Find the step configuration for the origin department
        // If origin is not in workflow steps, use the first step's config as template
        $originStepConfig = null;
        foreach ($steps as $step) {
            if ($step['department_id'] == $originDepartmentId) {
                $originStepConfig = $step;
                break;
            }
        }
        
        // If origin dept is not in workflow, use first step as template but for origin dept
        if (!$originStepConfig) {
            $originStepConfig = $firstStep;
            $originStepConfig['department_id'] = $originDepartmentId;
            $originStepConfig['department_name'] = $originDepartment->name;
        }

        // If no previous reviewer from origin exists, we need to assign based on selection criteria
        if (!$originalFirstReviewer) {
            // Get the reviewer for the origin department
            $reviewerForOrigin = $this->getReviewerForOriginStep($transaction, $originDepartment, $originStepConfig);
            
            if (!$reviewerForOrigin) {
                throw new \Exception('Could not determine reviewer for origin department.');
            }
            
            // Create a temporary reviewer object for assignment
            $originalFirstReviewer = (object) [
                'reviewer_id' => $reviewerForOrigin->id,
                'department_id' => $originDepartmentId,
                'iteration_number' => 1,
            ];
        }

        // Create new reviewer record for origin with incremented revision (already set above)
        $this->assignOriginReviewer($transaction, $originalFirstReviewer, $newRevisionNumber, $originStepConfig);

        // Send notification to creator/origin
        $transaction = $transaction->fresh(['currentReviewer', 'currentReviewer.reviewer', 'currentReviewer.department']);
        $newReviewer = $transaction->currentReviewer;
        if ($newReviewer && $newReviewer->reviewer) {
            NotificationHelper::notifyTransactionReturned(
                $transaction,
                $newReviewer->reviewer,
                ($data['return_reason'] ?? '') . " (Revision #{$newRevisionNumber})"
            );
        }
    }

    /**
     * Get reviewer for the origin step based on workflow configuration
     */
    protected function getReviewerForOriginStep(Transaction $transaction, $originDepartment, array $firstStep): ?\App\Models\User
    {
        $selectionCriteria = $firstStep['selection_criteria'] ?? 'department_head';
        
        // Get the department
        if (is_numeric($originDepartment)) {
            $department = \App\Models\Department::find($originDepartment);
        } else {
            $department = $originDepartment;
        }
        
        if (!$department) {
            return null;
        }
        
        // Determine reviewer based on selection criteria
        switch ($selectionCriteria) {
            case 'creator':
                return $transaction->creator;
                
            case 'department_head':
                return $department->head;
                
            case 'requester':
                return $transaction->requester ?? $transaction->creator;
                
            case 'specific_user':
                $userId = $firstStep['specific_user_id'] ?? null;
                return $userId ? \App\Models\User::find($userId) : $department->head;
                
            default:
                return $department->head;
        }
    }

    /**
     * Assign reviewer to origin step with new revision number
     */
    protected function assignOriginReviewer(
        Transaction $transaction,
        $originalReviewer,
        int $revisionNumber,
        array $firstStep
    ): void {
        $expectedProcessingMinutes = $firstStep['expected_processing_minutes'] ?? 30;
        $dueDate = system_now()->copy()->addMinutes($expectedProcessingMinutes);

        // Create new reviewer with incremented revision number
        $newReviewer = TransactionReviewer::create([
            'transaction_id' => $transaction->id,
            'reviewer_id' => $originalReviewer->reviewer_id,
            'department_id' => $originalReviewer->department_id,
            'requested_by' => $transaction->requested_by,
            'status' => 'pending',
            'received_status' => 'pending',
            'approve_type' => $firstStep['action_type'] ?? 'review',
            'due_date' => $dueDate,
            'expected_processing_minutes' => $expectedProcessingMinutes,
            'iteration_number' => $originalReviewer->iteration_number ?? 1,
            'revision_number' => $revisionNumber,
            'selection_type' => 'origin',
            'previous_reviewer_id' => null,
            'return_source' => 'from_later_step',
        ]);

        // Set grace period for auto-receive
        \App\Services\GracePeriodService::setGracePeriodForReviewer($newReviewer);

        $transaction->update([
            'department_id' => $originalReviewer->department_id,
        ]);
    }

    /**
     * Determine the selection type based on target reviewer
     */
    protected function determineSelectionType(TransactionReviewer $targetReviewer, Transaction $transaction): string
    {
        $currentStep = $transaction->current_workflow_step;
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        
        // Find target step
        $targetStepNumber = 1;
        foreach ($steps as $index => $step) {
            if ($step['department_id'] == $targetReviewer->department_id) {
                $targetStepNumber = $index + 1;
                break;
            }
        }

        // Check if returning to previous step (immediately before current)
        if ($targetStepNumber === $currentStep - 1) {
            return 'previous';
        }

        // Check if returning to first step (origin)
        if ($targetStepNumber === 1) {
            return 'origin';
        }

        // Otherwise, it's a specific step
        return 'specific';
    }

    /**
     * Determine the return type based on target reviewer
     */
    protected function determineReturnType(TransactionReviewer $targetReviewer, Transaction $transaction): string
    {
        $currentStep = $transaction->current_workflow_step;
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        
        // Find target step
        $targetStepNumber = 1;
        foreach ($steps as $index => $step) {
            if ($step['department_id'] == $targetReviewer->department_id) {
                $targetStepNumber = $index + 1;
                break;
            }
        }

        // Check if returning to previous step
        if ($targetStepNumber === $currentStep - 1) {
            return 'return_to_previous';
        }

        // Check if returning to first step (origin)
        if ($targetStepNumber === 1) {
            return 'return_to_originator';
        }

        // Otherwise, it's a specific step
        return 'return_to_specific_step';
    }

    /**
     * Sanitize department name for state naming
     */
    protected function sanitizeDepartmentName(string $name): string
    {
        return strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($name)));
    }

    /**
     * Assign reviewer to target step with new revision number
     */
    protected function assignTargetReviewer(
        Transaction $transaction,
        TransactionReviewer $targetReviewer,
        int $revisionNumber,
        string $selectionType
    ): void {
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        
        // Find the target step details
        $targetStep = null;
        foreach ($steps as $step) {
            if ($step['department_id'] == $targetReviewer->department_id) {
                $targetStep = $step;
                break;
            }
        }

        if (!$targetStep) {
            throw new \Exception('Target step not found in workflow.');
        }

        $expectedProcessingMinutes = $targetStep['expected_processing_minutes'] ?? 30;
        $dueDate = system_now()->copy()->addMinutes($expectedProcessingMinutes);

        // Find the previous reviewer (the one before the target in the original workflow)
        $targetStepIndex = null;
        foreach ($steps as $index => $step) {
            if ($step['department_id'] == $targetReviewer->department_id) {
                $targetStepIndex = $index;
                break;
            }
        }

        $previousReviewerId = null;
        if ($targetStepIndex !== null && $targetStepIndex > 0) {
            $prevStepIndex = $targetStepIndex - 1;
            if (isset($steps[$prevStepIndex])) {
                $prevDeptId = $steps[$prevStepIndex]['department_id'];
                $prevReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
                    ->where('department_id', $prevDeptId)
                    ->where('status', 'approved')
                    ->latest('reviewed_at')
                    ->first();
                
                if ($prevReviewer) {
                    $previousReviewerId = $prevReviewer->reviewer_id;
                }
            }
        }

        // Create new reviewer with incremented revision number and selection type
        $newReviewer = TransactionReviewer::create([
            'transaction_id' => $transaction->id,
            'reviewer_id' => $targetReviewer->reviewer_id,
            'department_id' => $targetReviewer->department_id,
            'requested_by' => $transaction->requested_by,
            'status' => 'pending',
            'received_status' => 'pending',
            'approve_type' => $targetStep['action_type'] ?? 'review',
            'due_date' => $dueDate,
            'expected_processing_minutes' => $expectedProcessingMinutes,
            'iteration_number' => $targetReviewer->iteration_number,
            'revision_number' => $revisionNumber,
            'selection_type' => $selectionType,
            'previous_reviewer_id' => $previousReviewerId,
            'return_source' => $this->determineReturnSource($transaction),
        ]);

        // Set grace period for auto-receive
        \App\Services\GracePeriodService::setGracePeriodForReviewer($newReviewer);

        $transaction->update([
            'department_id' => $targetReviewer->department_id,
        ]);
    }

    /**
     * Determine return source based on current step
     * NOTE: Must return a value that exists in the return_source enum column:
     *   from_next_step, from_later_step, from_originator, from_completed_workflow
     */
    protected function determineReturnSource(Transaction $transaction): string
    {
        // All "return to previous step" cases originate from a later step
        return 'from_later_step';
    }
}
