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
        'custom_document_attach',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'reviewed_at' => 'datetime',
        'resubmission_deadline' => 'datetime',
        'received_at' => 'datetime',
        'is_overdue' => 'boolean',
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

    public function getRouteKey()
    {
        return encodeId($this->id);
    }
}
