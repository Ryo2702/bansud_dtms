<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionReviewer extends Model
{
    protected $fillable = [
        'transaction_id',
        'reviewer_id',
        'department_id',
        'requested_by',
        'status',
        'approve_type',
        'due_date',
        'is_overdue',
        'reviewed_at',
        'iteration_number',
        'revision_number',
        'selection_type',
        'review_return_reason',
        'review_return_reason_category',
        'remarks',
        'resubmission_deadline',
        'previous_reviewer_id',
        'received_status',
        'received_by',
        'received_by_staff_id',
        'received_at',
        'started_processing_at',
        'action_taken_at',
        'expected_processing_minutes',
        'actual_processing_minutes',
        'processing_time_status',
        'original_started_processing_at',
        'accumulated_processing_minutes',
        'has_been_returned',
        'return_approved_by',
        'return_reason',
        'return_type',
        'return_source',
        'is_post_completion_return',
        'post_completion_requested_by',
        'post_completion_requested_at',
        'post_completion_reason',
        'forwarded_at',
        'grace_period_ends_at',
        'grace_period_minutes',
        'auto_received',
        'auto_received_at',
        'is_processing_paused',
        'processing_paused_at',
        'processing_resumed_at',
        'total_paused_minutes',
        'pause_count',
        'pause_history',
        'overdue_at',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'reviewed_at' => 'datetime',
        'resubmission_deadline' => 'datetime',
        'received_at' => 'datetime',
        'started_processing_at' => 'datetime',
        'action_taken_at' => 'datetime',
        'original_started_processing_at' => 'datetime',
        'post_completion_requested_at' => 'datetime',
        'processing_paused_at' => 'datetime',
        'processing_resumed_at' => 'datetime',
        'overdue_at' => 'datetime',
        'forwarded_at' => 'datetime',
        'grace_period_ends_at' => 'datetime',
        'auto_received_at' => 'datetime',
        'expected_processing_minutes' => 'integer',
        'actual_processing_minutes' => 'integer',
        'accumulated_processing_minutes' => 'integer',
        'total_paused_minutes' => 'integer',
        'pause_count' => 'integer',
        'grace_period_minutes' => 'integer',
        'is_overdue' => 'boolean',
        'is_post_completion_return' => 'boolean',
        'is_processing_paused' => 'boolean',
        'has_been_returned' => 'boolean',
        'auto_received' => 'boolean',
        'pause_history' => 'array',
        'revision_number' => 'integer',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function previousReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'previous_reviewer_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function receivedByStaff(): BelongsTo
    {
        return $this->belongsTo(AssignStaff::class, 'received_by_staff_id');
    }

    public function returnApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'return_approved_by');
    }

    public function postCompletionRequestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'post_completion_requested_by');
    }

    public function requestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOverdue($query)
    {
        return $query->where('is_overdue', true);
    }

    public function scopeForReviewer($query, int $reviewerId)
    {
        return $query->where('reviewer_id', $reviewerId);
    }

    // Helpers
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isOverdue(): bool
    {
        // Can't be overdue if not received yet
        if ($this->received_status !== 'received') {
            return false;
        }

        return $this->is_overdue || ($this->due_date && is_past($this->due_date));
    }

    public function markAsOverdue(): void
    {
        $this->update(['is_overdue' => true]);
    }

    public function isReceived(): bool
    {
        return $this->received_status === 'received';
    }

    public function isNotReceived(): bool
    {
        return $this->received_status === 'not_received';
    }

    public function isPendingReceive(): bool
    {
        return $this->received_status === 'pending';
    }

    /**
     * Check if processing time has been exceeded
     */
    public function isProcessingTimeOverdue(): bool
    {
        // Can't be overdue if not received yet
        if ($this->received_status !== 'received') {
            return false;
        }

        // Can't be overdue if not started processing
        if (!$this->started_processing_at) {
            return false;
        }

        // If already completed, check the recorded status
        if ($this->actual_processing_minutes) {
            $expectedMinutes = $this->expected_processing_minutes ?? 30;
            return $this->actual_processing_minutes > $expectedMinutes;
        }

        // For ongoing reviews, calculate current processing time
        $currentMinutes = (int) $this->started_processing_at->diffInMinutes(system_now());
        $expectedMinutes = $this->expected_processing_minutes ?? 30;

        return $currentMinutes > $expectedMinutes;
    }

    /**
     * Check if this reviewer is receiving a resubmission directly from a rejection
     * (as opposed to being a subsequent step in a resubmission workflow)
     */
    public function isResubmissionFromRejection(): bool
    {
        // Check if revision number > 1 (new return flow)
        if ($this->revision_number > 1) {
            // Check if there's a previous reviewer with 'returned' status
            $previousReview = static::where('transaction_id', $this->transaction_id)
                ->where('revision_number', $this->revision_number - 1)
                ->whereIn('status', ['returned', 're_submit'])
                ->exists();

            return $previousReview;
        }

        // Fallback to old flow with iteration_number
        if ($this->iteration_number <= 1) {
            return false;
        }

        // Check if the previous reviewer returned this transaction for resubmission (old flow)
        if ($this->previous_reviewer_id) {
            $previousReview = static::where('transaction_id', $this->transaction_id)
                ->where('reviewer_id', $this->previous_reviewer_id)
                ->where('iteration_number', $this->iteration_number - 1)
                ->where('status', 're_submit')
                ->exists();

            return $previousReview;
        }

        return false;
    }

    /**
     * Get processing time status badge class
     */
    public function getProcessingTimeBadgeClass(): string
    {
        return match($this->processing_time_status) {
            'on_time' => 'badge-success',
            'overdue' => 'badge-error',
            default => 'badge-ghost'
        };
    }

    /**
     * Get processing time status label
     */
    public function getProcessingTimeLabel(): string
    {
        return match($this->processing_time_status) {
            'on_time' => 'On Time',
            'overdue' => 'Overdue',
            default => 'Not Started'
        };
    }

    /**
     * Get formatted processing time
     */
    public function getFormattedProcessingTime(): string
    {
        if (!$this->actual_processing_minutes) {
            return 'N/A';
        }

        $hours = (int)floor($this->actual_processing_minutes / 60);
        $minutes = (int)($this->actual_processing_minutes % 60);

        if ($hours > 0) {
            return sprintf('%dh %dm', $hours, $minutes);
        }

        return sprintf('%dm', $minutes);
    }

    /**
     * Calculate current processing time if still in progress
     */
    public function getCurrentProcessingMinutes(): ?int
    {
        // Don't calculate processing time if not received yet
        if ($this->received_status !== 'received') {
            return null;
        }

        if (!$this->started_processing_at) {
            return null;
        }

        if ($this->action_taken_at) {
            return $this->actual_processing_minutes;
        }

        return (int) $this->started_processing_at->diffInMinutes(system_now());
    }

    /**
     * Get current processing time status (for ongoing reviews)
     */
    public function getCurrentProcessingTimeStatus(): ?string
    {
        if ($this->processing_time_status) {
            return $this->processing_time_status;
        }

        $currentMinutes = $this->getCurrentProcessingMinutes();
        if (!$currentMinutes) {
            return null;
        }

        $expectedMinutes = $this->expected_processing_minutes ?? 30;

        // Simplified: on_time if within expected, overdue if exceeded
        return $currentMinutes <= $expectedMinutes ? 'on_time' : 'overdue';
    }

    /**
     * Get comprehensive processing time badge configuration.
     * Single source of truth for processing time display across all views.
     *
     * @return array{bg: string, text: string, icon: string, label: string, detail: string, additionalInfo: ?string, dueTime: ?string, startTime: ?string, expectedMinutes: int}
     */
    public function getProcessingTimeBadgeConfig(): array
    {
        $isReceivedByReviewer = $this->received_status === 'received';
        $isPaused = $this->is_processing_paused ?? false;
        $hasBeenReturned = $this->has_been_returned ?? false;
        $expectedMinutes = $this->expected_processing_minutes ?? 30;
        $stepDueTime = null;
        $stepStartTime = $this->started_processing_at;

        // Check if paused for non-working day
        $isPausedForNonWorkingDay = false;
        if ($isReceivedByReviewer && !$isPaused) {
            $workflow = $this->transaction->workflow;
            $timeMethod = $workflow ? $workflow->time_calculation_method : 'office_days';
            if ($timeMethod === 'office_days' && isNonWorkingDay()) {
                $isPausedForNonWorkingDay = true;
            }
        }

        if (!$isReceivedByReviewer) {
            return [
                'bg' => 'bg-purple-100',
                'text' => 'text-purple-800',
                'icon' => 'inbox',
                'label' => 'Not Received',
                'detail' => 'Awaiting receipt',
                'additionalInfo' => null,
                'dueTime' => null,
                'startTime' => null,
                'expectedMinutes' => $expectedMinutes,
            ];
        }

        if ($isPausedForNonWorkingDay) {
            return [
                'bg' => 'bg-orange-100',
                'text' => 'text-orange-800',
                'icon' => 'pause-circle',
                'label' => '⏸️ Paused',
                'detail' => 'Non-Working Day',
                'additionalInfo' => 'Timer stopped',
                'dueTime' => null,
                'startTime' => $stepStartTime?->toIso8601String(),
                'expectedMinutes' => $expectedMinutes,
            ];
        }

        if ($isPaused) {
            return [
                'bg' => 'bg-yellow-100',
                'text' => 'text-yellow-800',
                'icon' => 'pause-circle',
                'label' => '⏸️ Paused',
                'detail' => 'Waiting for resubmission',
                'additionalInfo' => $hasBeenReturned ? '(Returned)' : null,
                'dueTime' => null,
                'startTime' => $stepStartTime?->toIso8601String(),
                'expectedMinutes' => $expectedMinutes,
            ];
        }

        if (!$this->started_processing_at) {
            return [
                'bg' => 'bg-blue-100',
                'text' => 'text-blue-800',
                'icon' => 'package-check',
                'label' => 'Received',
                'detail' => 'Awaiting Review',
                'additionalInfo' => null,
                'dueTime' => null,
                'startTime' => null,
                'expectedMinutes' => $expectedMinutes,
            ];
        }

        if ($this->actual_processing_minutes) {
            // Completed review — show final processing time
            $isOverdue = $this->actual_processing_minutes > $expectedMinutes;
            $detail = self::formatMinutesDisplay($this->actual_processing_minutes) . ' total';

            return [
                'bg' => $isOverdue ? 'bg-red-100' : 'bg-green-100',
                'text' => $isOverdue ? 'text-red-800' : 'text-green-800',
                'icon' => $isOverdue ? 'alert-triangle' : 'check-circle',
                'label' => $isOverdue ? 'Overdue' : 'On Time',
                'detail' => $detail,
                'additionalInfo' => $hasBeenReturned ? '(Resubmitted)' : null,
                'dueTime' => null,
                'startTime' => $stepStartTime?->toIso8601String(),
                'expectedMinutes' => $expectedMinutes,
            ];
        }

        // In progress — calculate countdown respecting office_days if applicable
        $workflow = $this->transaction->workflow;
        $timeMethod = $workflow ? $workflow->time_calculation_method : 'office_days';

        if ($timeMethod === 'office_days') {
            $processingTimeService = app(\App\Services\ProcessingTimeService::class);
            $effectiveMinutes = $processingTimeService->getEffectiveProcessingMinutes($this) ?? 0;
            $minutesRemaining = $expectedMinutes - $effectiveMinutes;
            $isOverdue = $effectiveMinutes > $expectedMinutes;
        } else {
            $now = system_now();
            $stepDueTime = $stepStartTime->copy()->addMinutes($expectedMinutes);
            $minutesRemaining = (int) floor($now->diffInMinutes($stepDueTime, false));
            $isOverdue = $minutesRemaining < 0;
        }

        if ($isOverdue) {
            $detail = self::formatMinutesDisplay(abs($minutesRemaining)) . ' overdue';

            return [
                'bg' => 'bg-red-100',
                'text' => 'text-red-800',
                'icon' => 'alert-triangle',
                'label' => 'Overdue',
                'detail' => $detail,
                'additionalInfo' => $hasBeenReturned ? '(Resubmitted)' : null,
                'dueTime' => $stepDueTime?->toIso8601String() ?? '',
                'startTime' => $stepStartTime?->toIso8601String() ?? '',
                'expectedMinutes' => $expectedMinutes,
            ];
        }

        $detail = self::formatMinutesDisplay($minutesRemaining) . ' left';

        return [
            'bg' => 'bg-green-100',
            'text' => 'text-green-800',
            'icon' => 'check-circle',
            'label' => 'On Time',
            'detail' => $detail,
            'additionalInfo' => $hasBeenReturned ? '(Resubmitted)' : null,
            'dueTime' => $stepDueTime?->toIso8601String() ?? '',
            'startTime' => $stepStartTime?->toIso8601String() ?? '',
            'expectedMinutes' => $expectedMinutes,
        ];
    }

    /**
     * Format minutes into a human-readable display string (e.g., "2d 3h", "3h 15m", "15m").
     */
    public static function formatMinutesDisplay(int|float $totalMinutes): string
    {
        $totalMinutes = (int) floor(abs($totalMinutes));
        $hours = (int) floor($totalMinutes / 60);
        $minutes = $totalMinutes % 60;
        $days = (int) floor($hours / 24);

        if ($days > 0) {
            return $days . 'd ' . ($hours % 24) . 'h';
        }

        if ($hours > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }

        return $minutes . 'm';
    }

    /**
     * Pause processing timer
     * @deprecated Use ProcessingTimeService->pauseProcessing() instead
     */
    public function pauseProcessing(): void
    {
        if ($this->is_processing_paused) {
            return; // Already paused
        }

        $pauseHistory = $this->pause_history ?? [];
        $pauseHistory[] = [
            'paused_at' => system_now()->toDateTimeString(),
            'reason' => 'returned'
        ];

        $this->update([
            'is_processing_paused' => true,
            'processing_paused_at' => system_now(),
            'pause_count' => $this->pause_count + 1,
            'pause_history' => $pauseHistory,
        ]);
    }

    /**
     * Resume processing timer
     * @deprecated Use ProcessingTimeService->resumeProcessing() instead
     */
    public function resumeProcessing(): void
    {
        if (!$this->is_processing_paused) {
            return; // Not paused
        }

        $pausedMinutes = 0;
        if ($this->processing_paused_at) {
            $pausedMinutes = (int) $this->processing_paused_at->diffInMinutes(system_now());
        }

        $pauseHistory = $this->pause_history ?? [];
        $lastPauseIndex = count($pauseHistory) - 1;
        if ($lastPauseIndex >= 0) {
            $pauseHistory[$lastPauseIndex]['resumed_at'] = system_now()->toDateTimeString();
            $pauseHistory[$lastPauseIndex]['duration_minutes'] = $pausedMinutes;
        }

        $this->update([
            'is_processing_paused' => false,
            'processing_resumed_at' => system_now(),
            'total_paused_minutes' => $this->total_paused_minutes + $pausedMinutes,
            'pause_history' => $pauseHistory,
        ]);
    }

    /**
     * Get effective processing time (excluding pauses)
     */
    public function getEffectiveProcessingMinutes(): ?int
    {
        if (!$this->actual_processing_minutes) {
            return null;
        }

        return max(0, $this->actual_processing_minutes - $this->total_paused_minutes);
    }

    /**
     * Get return type label
     */
    public function getReturnTypeLabel(): string
    {
        return match($this->return_type) {
            'return_to_previous' => 'Return to Previous Step',
            'return_to_specific_step' => 'Return to Specific Step',
            'return_to_originator' => 'Return to Originator',
            default => 'N/A'
        };
    }

    /**
     * Get return source label
     */
    public function getReturnSourceLabel(): string
    {
        return match($this->return_source) {
            'from_next_step' => 'From Next Step',
            'from_later_step' => 'From Later Step',
            'from_originator' => 'From Originator',
            'from_completed_workflow' => 'From Completed Workflow',
            default => 'N/A'
        };
    }

    public function getRouteKey()
    {
        return encodeId($this->id);
    }

    public function incrementRevision(int $by = 1): void
    {
        $this->increment('revision_number', $by);
        $this->refresh();
    }

    public function isResubmission(): bool
    {
        return $this->revision_number > 1 || $this->iteration_number > 1;
    }

    public function wasSeletectedAsPrevious() 
    {
        return $this->selection_type === 'previous';
    }

    public function isReturned(){
        return in_array($this->status, ['returned', 're_submit']);
    }

    public function isReturnToOrigin(): bool
    {
        return in_array($this->return_type ?? '', ['return_to_originator', 'return_to_origin']);
    }

     /**
     * Get selection type label
     */
    public function getSelectionTypeLabel(): string
    {
        return match($this->selection_type) {
            'original' => 'Original Workflow',
            'previous' => 'Previous Step Return',
            'specific' => 'Specific Step Return',
            'auto' => 'Auto-assigned',
            'manual' => 'Manually Assigned',
            default => 'N/A'
        };
    }
}
