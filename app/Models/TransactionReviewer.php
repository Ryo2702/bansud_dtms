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
        'action_type',
        'due_date',
        'is_overdue',
        'reviewed_at',
        'iteration_number',
        'rejection_reason',
        'rejection_reason_category',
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
        'was_skipped',
        'skipped_by',
        'skipped_at',
        'skip_reason',
        'skip_category',
        'returned_after_skip',
        'returned_at',
        'return_approved_by',
        'custom_document_attach',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'reviewed_at' => 'datetime',
        'resubmission_deadline' => 'datetime',
        'received_at' => 'datetime',
        'started_processing_at' => 'datetime',
        'action_taken_at' => 'datetime',
        'skipped_at' => 'datetime',
        'returned_at' => 'datetime',
        'expected_processing_minutes' => 'integer',
        'actual_processing_minutes' => 'integer',
        'is_overdue' => 'boolean',
        'was_skipped' => 'boolean',
        'returned_after_skip' => 'boolean',
        'custom_document_attach' => 'array',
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
        return $this->is_overdue || ($this->due_date && $this->due_date->isPast());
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
            'beyond_processing' => 'badge-warning',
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
            'beyond_processing' => 'Beyond Processing',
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

        $hours = floor($this->actual_processing_minutes / 60);
        $minutes = $this->actual_processing_minutes % 60;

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
        if (!$this->started_processing_at) {
            return null;
        }

        if ($this->action_taken_at) {
            return $this->actual_processing_minutes;
        }

        return $this->started_processing_at->diffInMinutes(now());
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
        $workflow = $this->transaction->workflow ?? null;
        $beyondThreshold = $workflow ? ($workflow->beyond_processing_threshold ?? 60) : 60;

        if ($currentMinutes <= $expectedMinutes) {
            return 'on_time';
        } elseif ($currentMinutes <= $beyondThreshold) {
            return 'beyond_processing';
        } else {
            return 'overdue';
        }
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
     * Get who skipped this review
     */
    public function skippedBy()
    {
        return $this->belongsTo(User::class, 'skipped_by');
    }

    /**
     * Get who approved the return after skip
     */
    public function returnApprovedBy()
    {
        return $this->belongsTo(User::class, 'return_approved_by');
    }

    /**
     * Check if this step was returned to after being skipped
     */
    public function wasReturnedAfterSkip(): bool
    {
        return $this->returned_after_skip === true;
    }

    public function getRouteKey()
    {
        return encodeId($this->id);
    }
}
