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
        'was_skipped',
        'skipped_by',
        'skipped_at',
        'skip_reason',
        'skip_category',
        'returned_after_skip',
        'returned_at',
        'returned_to_reviewer_id',
        'returned_to_step',
        'return_source',
        'return_approved_by',
        'return_reason',
        'return_type',
        'is_post_completion_return',
        'post_completion_requested_by',
        'post_completion_requested_at',
        'post_completion_reason',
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
        'skipped_at' => 'datetime',
        'returned_at' => 'datetime',
        'post_completion_requested_at' => 'datetime',
        'processing_paused_at' => 'datetime',
        'processing_resumed_at' => 'datetime',
        'overdue_at' => 'datetime',
        'expected_processing_minutes' => 'integer',
        'actual_processing_minutes' => 'integer',
        'accumulated_processing_minutes' => 'integer',
        'total_paused_minutes' => 'integer',
        'pause_count' => 'integer',
        'returned_to_step' => 'integer',
        'is_overdue' => 'boolean',
        'was_skipped' => 'boolean',
        'returned_after_skip' => 'boolean',
        'is_post_completion_return' => 'boolean',
        'is_processing_paused' => 'boolean',
        'has_been_returned' => 'boolean',
        'pause_history' => 'array',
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

    public function returnedToReviewer(): BelongsTo
    {
        return $this->belongsTo(TransactionReviewer::class, 'returned_to_reviewer_id');
    }

    public function skippedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'skipped_by');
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
        if ($this->iteration_number <= 1) {
            return false;
        }

        // Check if the previous reviewer returned this transaction for resubmission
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
     * Check if this review was skipped
     */
    public function isSkipped(): bool
    {
        return $this->was_skipped === true || $this->status === 'skipped';
    }

    /**
     * Get skip category label
     */
    public function getSkipCategoryLabel(): string
    {
        return match($this->skip_category) {
            'urgent_priority' => 'Urgent Priority',
            'reviewer_unavailable' => 'Reviewer Unavailable',
            'not_applicable' => 'Not Applicable',
            'emergency_bypass' => 'Emergency Bypass',
            'delegated_authority' => 'Delegated Authority',
            'technical_issue' => 'Technical Issue',
            'pre_approved' => 'Pre-approved',
            'duplicate_review' => 'Duplicate Review',
            'temporary_skip' => 'Temporary Skip',
            'other' => 'Other',
            default => 'N/A'
        };
    }

    /**
     * Get skip category badge class
     */
    public function getSkipCategoryBadgeClass(): string
    {
        return match($this->skip_category) {
            'urgent_priority', 'emergency_bypass' => 'badge-error',
            'reviewer_unavailable', 'technical_issue' => 'badge-warning',
            'not_applicable', 'duplicate_review' => 'badge-info',
            'pre_approved', 'delegated_authority' => 'badge-success',
            'temporary_skip' => 'badge-primary',
            default => 'badge-ghost'
        };
    }

    /**
     * Check if this step was returned to after being skipped
     */
    public function wasReturnedAfterSkip(): bool
    {
        return $this->returned_after_skip === true;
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
            'return_to_skipped_step' => 'Return to Skipped Step',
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
}
