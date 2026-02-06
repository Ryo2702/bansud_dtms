<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkflowStep extends Model
{
    protected $fillable = [
        'workflow_id',
        'step_number',
        'step_name',
        'department_id',
        'description',
        'expected_processing_minutes',
        'is_skippable',
        'is_required',
        'can_return_from_here',
        'allowed_return_destinations',
        'allow_return_after_skip',
        'allow_return_after_completion',
        'approval_type',
        'require_remarks',
        'required_documents',
    ];

    protected $casts = [
        'step_number' => 'integer',
        'expected_processing_minutes' => 'integer',
        'is_skippable' => 'boolean',
        'is_required' => 'boolean',
        'can_return_from_here' => 'boolean',
        'allowed_return_destinations' => 'array',
        'allow_return_after_skip' => 'boolean',
        'allow_return_after_completion' => 'boolean',
        'require_remarks' => 'boolean',
        'required_documents' => 'array',
    ];

    /**
     * Get the workflow that owns this step
     */
    public function workflow()
    {
        return $this->belongsTo(Workflow::class, 'workflow_id', 'id');
    }

    /**
     * Get the department for this step
     */
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the expected processing time in various units
     */
    public function getProcessingTimeAttribute(): array
    {
        $minutes = $this->expected_processing_minutes;

        return [
            'minutes' => $minutes,
            'hours' => round($minutes / 60, 2),
            'days' => round($minutes / (60 * 24), 2),
            'formatted' => $this->formatProcessingTime($minutes),
        ];
    }

    /**
     * Format processing time in human-readable format
     */
    protected function formatProcessingTime(int $minutes): string
    {
        if ($minutes < 60) {
            return "{$minutes} minutes";
        } elseif ($minutes < 1440) { // Less than 24 hours
            $hours = round($minutes / 60, 1);
            return "{$hours} hours";
        } else {
            $days = round($minutes / 1440, 1);
            return "{$days} days";
        }
    }

    /**
     * Check if this step can be skipped
     */
    public function canBeSkipped(): bool
    {
        return $this->is_skippable && !$this->is_required;
    }

    /**
     * Check if remarks are required for this step
     */
    public function requiresRemarks(): bool
    {
        return $this->require_remarks;
    }

    /**
     * Get allowed return destinations
     */
    public function getAllowedReturnDestinations(): array
    {
        if (!$this->can_return_from_here) {
            return [];
        }

        return $this->allowed_return_destinations ?? ['previous', 'originator'];
    }

    /**
     * Check if can return to a specific destination
     */
    public function canReturnTo(string $destination): bool
    {
        return in_array($destination, $this->getAllowedReturnDestinations());
    }

    /**
     * Get the sanitized state name for this step
     */
    public function getStateName(): string
    {
        $deptName = strtolower(str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9\s]/', '', $this->department->name ?? "department_{$this->department_id}")));
        return "pending_{$deptName}_review";
    }

    /**
     * Scope to order by step number
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('step_number');
    }

    /**
     * Scope to get required steps
     */
    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    /**
     * Scope to get skippable steps
     */
    public function scopeSkippable($query)
    {
        return $query->where('is_skippable', true);
    }
}
