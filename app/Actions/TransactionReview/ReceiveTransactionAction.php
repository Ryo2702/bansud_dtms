<?php

namespace App\Actions\TransactionReview;

use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\ProcessingTimeService;

class ReceiveTransactionAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService
    ) {}

    /**
     * Execute the receive transaction action
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data): array
    {
        $receivedStatus = $data['received_status'];
        $receiveType = $data['receive_type'] ?? 'myself';
        $staffId = $data['staff_id'] ?? null;

        $updates = [
            'received_status' => $receivedStatus,
            'received_at' => system_now(),
        ];

        $receiverName = $user->name;

        if ($receivedStatus === 'received') {
            // Determine who received it
            if ($receiveType === 'staff' && $staffId) {
                $staff = User::find($staffId);
                if (!$staff) {
                    throw new \Exception('Staff member not found.');
                }
                $updates['received_by'] = $staff->id;
                $receiverName = $staff->name;
            } else {
                $updates['received_by'] = $user->id;
            }

            $now = system_now();

            // Set original_started_processing_at only if this is the first time
            if (!$reviewer->original_started_processing_at) {
                $updates['original_started_processing_at'] = $now;
            }

            // Start processing timer when received
            $updates['started_processing_at'] = $now;

            // Get expected processing time from workflow
            $transaction = $reviewer->transaction;
            $workflow = $transaction->workflow;
            $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
            $currentStepIndex = max(0, ($transaction->current_workflow_step ?? 1) - 1);
            $currentStep = $steps[$currentStepIndex] ?? null;

            if ($currentStep) {
                $updates['expected_processing_minutes'] = $currentStep['expected_processing_minutes'] ?? 30;
            }

            // Resume processing if it was paused
            if ($reviewer->is_processing_paused) {
                $this->processingTimeService->resumeProcessing($reviewer);
            }
        } else {
            // Not received - clear processing timer
            $updates['started_processing_at'] = null;
            $updates['received_by'] = null;
        }

        $reviewer->update($updates);

        return [
            'received_status' => $receivedStatus,
            'receiver_name' => $receiverName,
        ];
    }

}
