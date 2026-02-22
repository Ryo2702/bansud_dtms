<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use function Symfony\Component\Clock\now;

class Transaction extends Model
{
    protected $fillable = [
        'transaction_code',
        'level_of_urgency',
        'workflow_id',
        'total_workflow_steps',
        'assign_staff_id',
        'department_id',
        'origin_department_id',
        'current_workflow_step',
        'transaction_status',
        'receiving_status',
        'overall_processing_status',
        'total_processing_minutes',
        'steps_beyond_processing',
        'steps_overdue',
        'current_state',
        'revision_number',
        'created_by',
        'requested_by',
        'requested_by_staff_id',
        'submitted_at',
        'completed_at',
        'received_at',
        'due_date',
        'workflow_history',
        'workflow_snapshot',
        'custom_document_attach',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'received_at' => 'datetime',
            'due_date' => 'datetime',
            'workflow_history' => 'array',
            'workflow_snapshot' => 'array',
            'custom_document_attach' => 'array',
            'total_processing_minutes' => 'integer',
            'steps_beyond_processing' => 'integer',
            'steps_overdue' => 'integer',
            'revision_number' => 'integer',
        ];
    }

    protected $attributes = [
        'revision_number' => 0,
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    public function transactionType()
    {
        return $this->hasOneThrough(
            TransactionType::class,
            Workflow::class,
            'id', // Foreign key on workflows table
            'id', // Foreign key on transaction_types table
            'workflow_id', // Local key on transactions table
            'transaction_type_id' // Local key on workflows table
        );
    }

    public function assignStaff()
    {
        return $this->belongsTo(AssignStaff::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function requestedByStaff()
    {
        return $this->belongsTo(AssignStaff::class, 'requested_by_staff_id');
    }

    public function documentTags() {
        return $this->hasMany(DocumentTag::class, 'document_tags_id');
    }

    public function reviewers()  {
        return $this->hasMany(TransactionReviewer::class);
    }

    public function currentReviewer()  {
        return $this->hasOne(TransactionReviewer::class)
            ->where('status', 'pending')
            ->orderByDesc('revision_number')
            ->latest('created_at');
    }

    public function transactionLogs()
    {
        return $this->hasMany(TransactionLog::class)->orderBy('created_at', 'desc');
    }

    public function resubmissions()
    {
        return $this->hasMany(TransactionResubmission::class)->orderBy('created_at', 'desc');
    }

    public function department() {
        return $this->belongsTo(Department::class);
    }

    public function originDepartment() {
        return $this->belongsTo(Department::class, 'origin_department_id');
    }

    // Receiving status helpers
    public function isPendingReceiving(): bool
    {
        return $this->receiving_status === 'pending';
    }

    public function isReceived(): bool
    {
        return $this->receiving_status === 'received';
    }

    public function isNotReceived(): bool
    {
        return $this->receiving_status === 'not_received';
    }

    // Route model binding - return encoded ID for URLs
    public function getRouteKey()
    {
        return encodeId($this->id);
    }

    // Route model binding - resolve model from encoded ID
    public function resolveRouteBinding($value, $field = null)
    {
        $id = decodeId($value);
        return $this->where('id', $id)->firstOrFail();
    }

    // Accessor for hashId attribute
    public function getHashIdAttribute()
    {
        return encodeId($this->id);
    }

    // Scopes
    public function scopeRequestedBy($query, $userId)
    {
        return $query->where('requested_by', $userId);
    }

    public function scopeInProgress($query)
    {
        return $query->where('transaction_status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('transaction_status', 'completed');
    }

    public function scopeOverdue($query)
    {
        return $query->where('transaction_status', 'overdue');
    }

    public function scopeCancelled($query)
    {
        return $query->where('current_state', 'cancelled');
    }

    public function scopeHighlyUrgent($query)  {
        return $query->where('level_of_urgency', 'highly_urgent');
    }

    public function scopeUrgent($query){
        return $query->where('level_of_urgency', 'urgent');
    }

    public function scopeNormal($query) {
        return $query->where('level_of_urgency', 'normal');
    }

    public function scopeOnTime($query) {
        return $query->where('overall_processing_status', 'on_time');
    }

    public function scopeOverdueProcessing($query) {
        return $query->where('overall_processing_status', 'overdue');
    }

    /**
     * Scope to order by processing metrics (uses composite index)
     * Efficient ordering by total_processing_minutes and overall_processing_status
     */
    public function scopeOrderByProcessingMetrics($query, $direction = 'asc') {
        return $query->orderBy('total_processing_minutes', $direction)
                     ->orderBy('overall_processing_status', $direction);
    }

    /**
     * Scope to filter and order by processing performance
     * Uses composite index for efficient querying
     */
    public function scopeByProcessingPerformance($query, $status = null, $direction = 'desc') {
        if ($status) {
            $query->where('overall_processing_status', $status);
        }
        return $query->orderBy('total_processing_minutes', $direction)
                     ->orderBy('overall_processing_status', $direction);
    }

    // State helpers
    public function isCompleted(): bool
    {
        return $this->current_state === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->current_state === 'cancelled';
    }

    public function isPendingReview(): bool
    {
        return str_starts_with($this->current_state, 'pending_');
    }

    public function isReturnedState(): bool
    {
        return str_starts_with($this->current_state, 'returned_to_');
    }

    public function isUrgent() {
        return in_array($this->level_of_urgency, ['urgent', 'highly_urgent']);
    }

    public function isHighlyUrgent() {
        return $this->level_of_urgency === 'highly_urgent';
    }
    public function isRequestedBy($userId)
    {
        return $this->requested_by === $userId;
    }

    public function isCreatedBy($userId)
    {
        return $this->created_by === $userId;
    }

    public function isRelatedTo($userId)
    {
        return $this->isCreatedBy($userId) || $this->isRequestedBy($userId);
    }

    /**
     * Get current department from state
     */
    public function getCurrentDepartmentFromState(): ?string
    {
        if (preg_match('/pending_(.+)_review/', $this->current_state, $matches)) {
            return str_replace('_', ' ', $matches[1]);
        }
        if (preg_match('/returned_to_(.+)/', $this->current_state, $matches)) {
            return str_replace('_', ' ', $matches[1]);
        }
        return null;
    }

    public function getWorkflowStepsAttribute(): array
    {
        return $this->workflow_snapshot['steps'] ?? $this->workflow->getWorkflowSteps();
    }

    public function getWorkflowSteps()  {
        return $this->workflow_snapshot['steps'] ?? $this->workflow?->getWorkflowSteps() ?? [];
    }

    public function getTransitions() {
        return $this->workflow_snapshot['transitions'] ?? $this->workflow?->getTransition();
    }

    /**
     * Get transaction type name
     */
    public function getTransactionTypeName(): string
    {
        return $this->transactionType?->name ?? $this->workflow?->transactionType?->name ?? 'N/A';
    }

    /**
     * Get available actions for current state
     */
    public function getAvailableActions(): array
    {
        $transitions = $this->workflow->getTransition();
        return $transitions[$this->current_state] ?? [];
    }

    /**
     * Increment revision number
     */
    public function incrementRevision(int $by = 1): void
    {
        $this->increment('revision_number', $by);
        $this->refresh();
    }

    public function isResubmission(): bool
    {
        return $this->revision_number > 1;
    }

    public static function IncrementCount(): int {
        $year = system_now()->year;
        return static::whereYear('created_at', $year)->count();
    }

    //transactionn tracking number
    public static function generateTransactionCode(string $prefix = 'DTN'){
        $date = system_now()->format('Ymd');
        $count = static::IncrementCount() + 1;

        return sprintf('%s-%s-%05d', $prefix, $date, $count);
    }

    /**
     * Get workflow route departments
     */
    public function getWorkflowRouteDepartments(): array
    {
        $steps = $this->getWorkflowSteps();
        $departments = [];

        foreach ($steps as $step) {
            if (!empty($step['department_name'])) {
                $departments[] = $step['department_name'];
            }
        }

        return $departments;
    }

    /**
     * Get last step department
     */
    public function getLastStepDepartment(): ?string
    {
        $steps = $this->getWorkflowSteps();

        if (empty($steps)) {
            return null;
        }

        $lastStep = end($steps);
        return $lastStep['department_name'] ?? null;
    }

    /**
     * Get count of resubmissions
     */
    public function getResubmitCount(): int
    {
        return $this->transactionLogs()
            ->where('action', 'resubmit')
            ->count();
    }

    /**
     * Get completion time in hours
     * Returns the time between creation and completion
     */
    public function getCompletionTimeInHours(): ?float
    {
        if (!$this->completed_at || !$this->created_at) {
            return null;
        }

        return $this->created_at->diffInHours($this->completed_at);
    }

    /**
     * Get completion time in days
     * Returns the time between creation and completion
     */
    public function getCompletionTimeInDays(): ?float
    {
        if (!$this->completed_at || !$this->created_at) {
            return null;
        }

        return round($this->created_at->diffInHours($this->completed_at) / 24, 2);
    }

    /**
     * Get formatted completion time
     * Returns human-readable completion time
     */
    public function getFormattedCompletionTime(): ?string
    {
        if (!$this->completed_at || !$this->created_at) {
            return null;
        }

        $hours = $this->created_at->diffInHours($this->completed_at);

        if ($hours < 24) {
            return round($hours, 1) . ' hrs';
        } elseif ($hours < 168) { // Less than a week
            $days = round($hours / 24, 1);
            return $days . ' days';
        } else {
            $weeks = round($hours / 168, 1);
            return $weeks . ' weeks';
        }
    }

    /**
     * Check if processing is on time
     */
    public function isOnTime(): bool
    {
        return $this->overall_processing_status === 'on_time';
    }

    /**
     * Check if processing is overdue
     */
    public function isOverdueProcessing(): bool
    {
        return $this->overall_processing_status === 'overdue';
    }

    /**
     * Get overall processing status label
     */
    public function getProcessingStatusLabel(): string
    {
        return match($this->overall_processing_status) {
            'on_time' => 'On Time',
            'overdue' => 'Overdue',
            default => 'Unknown'
        };
    }

    /**
     * Get overall processing status badge class
     */
    public function getProcessingStatusBadgeClass(): string
    {
        return match($this->overall_processing_status) {
            'on_time' => 'badge-success',
            'overdue' => 'badge-error',
            default => 'badge-ghost'
        };
    }

    /**
     * Get formatted total processing time
     */
    public function getFormattedProcessingTime(): string
    {
        if (!$this->total_processing_minutes) {
            return '0m';
        }

        $total = (int) $this->total_processing_minutes;
        $hours = (int) floor($total / 60);
        $minutes = $total % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm', $hours, $minutes);
        }

        return sprintf('%dm', $minutes);
    }

    /**
     * Update overall processing status based on reviewers
     */
    public function updateOverallProcessingStatus(): void
    {
        $reviewers = $this->reviewers;

        $totalMinutes = $reviewers->sum('actual_processing_minutes') ?? 0;
        $overdueCount = $reviewers->where('processing_time_status', 'overdue')->count();

        // Determine overall status: if ANY step is overdue, entire transaction is overdue
        $overallStatus = $overdueCount > 0 ? 'overdue' : 'on_time';

        $this->update([
            'total_processing_minutes' => $totalMinutes,
            'steps_overdue' => $overdueCount,
            'overall_processing_status' => $overallStatus,
        ]);
    }
}
