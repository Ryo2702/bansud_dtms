<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    protected $fillable = [
        'transaction_type_id',
        'transaction_name_other',
        'description',
        'classification',
        'workflow_config',
        'origin_departments',
        'expected_processing_time',
        'beyond_processing_threshold',
        'overdue_threshold',
        'time_calculation_method',
        'business_hours_start',
        'business_hours_end',
        'excluded_dates',
        'allow_return_to_originator',
        'allow_return_to_specific_step',
        'allow_return_to_skipped_step',
        'max_return_count',
        'return_rules',
        'allow_step_skipping',
        'skippable_steps',
        'skip_conditions',
        'require_skip_approval',
        'skip_approval_roles',
        'allow_post_completion_return_to_skipped',
        'post_completion_return_roles',
        'is_custom_workflow',
        'created_by_head_id',
        'status',
        'is_archived'
    ];

    protected $casts = [
        'workflow_config' => 'array',
        'origin_departments' => 'array',
        'expected_processing_time' => 'integer',
        'beyond_processing_threshold' => 'integer',
        'overdue_threshold' => 'integer',
        'business_hours_start' => 'datetime:H:i',
        'business_hours_end' => 'datetime:H:i',
        'excluded_dates' => 'array',
        'allow_return_to_originator' => 'boolean',
        'allow_return_to_specific_step' => 'boolean',
        'allow_return_to_skipped_step' => 'boolean',
        'max_return_count' => 'integer',
        'return_rules' => 'array',
        'allow_step_skipping' => 'boolean',
        'skippable_steps' => 'array',
        'skip_conditions' => 'array',
        'require_skip_approval' => 'boolean',
        'skip_approval_roles' => 'array',
        'allow_post_completion_return_to_skipped' => 'boolean',
        'post_completion_return_roles' => 'array',
        'is_custom_workflow' => 'boolean',
        'status' => 'boolean',
        'is_archived' => 'boolean'
    ];

    protected $keyType = 'string';
    public $incrementing = false;

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->id)) {
                $prefix = 'TS';
                $last = self::orderBy('created_at', 'desc')->first();
                $next = 1;
                if ($last && preg_match('/^TS(\d{4,})$/', $last->id, $m)) {
                    $next = ((int) $m[1]) + 1;
                }
                $model->id = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    /**
     * Get the origin departments relationship
     */
    public function originDepartments()
    {
        return Department::whereIn('id', $this->origin_departments ?? [])->get();
    }

    /**
     * Get origin department IDs
     */
    public function getOriginDepartmentIds(): array
    {
        return $this->origin_departments ?? [];
    }

    /**
     * Check if a department is an origin department
     */
    public function isOriginDepartment(int $departmentId): bool
    {
        return in_array($departmentId, $this->origin_departments ?? []);
    }

    /**
     * Sync origin departments
     */
    public function syncOriginDepartments(array $departmentIds): void
    {
        $this->update(['origin_departments' => array_values(array_unique(array_map('intval', $departmentIds)))]);
    }

    public function documentTags()
    {
        return $this->belongsToMany(DocumentTag::class, 'document_tag_workflow')
            ->withPivot('is_required')
            ->withTimestamps();
    }

    /**
     * Get the workflow steps (new relational structure)
     */
    public function steps()
    {
        return $this->hasMany(WorkflowStep::class, 'workflow_id', 'id')->orderBy('step_number');
    }

    public function getWorkflowSteps()
    {
        // Check if using new relational structure
        if ($this->steps()->exists()) {
            return $this->steps()->with('department')->get()->map(function ($step) {
                // Convert expected_processing_minutes to process_time_value and process_time_unit
                $minutes = $step->expected_processing_minutes ?? 0;
                $processTimeValue = 0;
                $processTimeUnit = 'minutes';

                // Convert minutes to the most appropriate unit
                if ($minutes >= 10080) { // 7 days or more
                    $processTimeValue = round($minutes / 10080, 2);
                    $processTimeUnit = 'weeks';
                } elseif ($minutes >= 1440) { // 1 day or more
                    $processTimeValue = round($minutes / 1440, 2);
                    $processTimeUnit = 'days';
                } elseif ($minutes >= 60) { // 1 hour or more
                    $processTimeValue = round($minutes / 60, 2);
                    $processTimeUnit = 'hours';
                } else {
                    $processTimeValue = $minutes;
                    $processTimeUnit = 'minutes';
                }

                return [
                    'order' => $step->step_number,
                    'department_id' => $step->department_id,
                    'department_name' => $step->department->name ?? "Department_{$step->department_id}",
                    'step_name' => $step->step_name,
                    'description' => $step->description,
                    'notes' => $step->description,
                    'expected_processing_minutes' => $step->expected_processing_minutes,
                    'process_time_value' => $processTimeValue,
                    'process_time_unit' => $processTimeUnit,
                    'document_tags' => $step->required_documents ?? [],
                    'is_skippable' => $step->is_skippable,
                    'is_required' => $step->is_required,
                    'approval_type' => $step->approval_type,
                    'require_remarks' => $step->require_remarks,
                ];
            })->toArray();
        }

        // Fall back to legacy JSON config
        return $this->workflow_config['steps'] ?? [];
    }

    public function getTransition()
    {
        return $this->workflow_config['transitions'] ?? [];
    }

    public function hasWorkConfigured()
    {
        // Check relational steps first
        if ($this->steps()->exists()) {
            return true;
        }

        // Fall back to JSON config
        return !empty($this->workflow_config['steps']);
    }

    public function getInitialState()
    {
        // Check relational steps first
        $firstStep = $this->steps()->where('step_number', 1)->first();
        if ($firstStep) {
            return $firstStep->getStateName();
        }

        // Fall back to JSON config
        $steps = $this->getWorkflowSteps();
        if (empty($steps)) {
            return null;
        }

        $firstStep = reset($steps);
        return 'pending_' . strtolower(str_replace(' ', '_', $firstStep['department_name'])) . '_review';
    }

    public function getDifficultBadgeClass()
    {
        return match ($this->classification) {
            'complex' => 'badge-warning',
            'highly_technical' => 'badge-error',
            default => 'badge-success'
        };
    }

    public function getClassificationBadgeClass()
    {
        return $this->getDifficultBadgeClass();
    }

    /**
     * Calculate classification dynamically based on total processing time
     */
    public function getCalculatedClassification(): string
    {
        $totalMinutes = 0;
        foreach ($this->getWorkflowSteps() as $step) {
            $totalMinutes += $step['expected_processing_minutes'] ?? 0;
        }

        $totalDays = $totalMinutes / 1440; // Convert minutes to days

        if ($totalDays > 7) {
            return 'highly_technical';
        } elseif ($totalDays > 3) {
            return 'complex';
        }
        return 'simple';
    }

    /**
     * Get badge class based on calculated classification
     */
    public function getCalculatedClassificationBadgeClass(): string
    {
        $classification = $this->getCalculatedClassification();
        return match ($classification) {
            'complex' => 'badge-warning',
            'highly_technical' => 'badge-error',
            default => 'badge-success'
        };
    }

    public function transactionType()
    {
        return $this->belongsTo(TransactionType::class);
    }

    public function getDisplayTransactionNameAttribute(): string
    {
        return $this->transactionType?->name ?? 'N/A';
    }
    public function getTotalEstimatedDays(): float
    {
        $totalDays = 0;
        foreach ($this->getWorkflowSteps() as $step) {
            $value = $step['process_time_value'] ?? 0;
            $unit = $step['process_time_unit'] ?? 'days';

            if ($unit === 'hours') {
                $totalDays += $value / 24;
            } elseif ($unit === 'weeks') {
                $totalDays += $value * 7;
            } else {
                $totalDays += $value;
            }
        }
        return round($totalDays, 1);
    }

    public function getTimeDifficulty(): string
    {
        $totalDays = $this->getTotalEstimatedDays();

        if ($totalDays >= 35) return 'highly_technical';
        if ($totalDays >= 14) return 'complex';
        return 'simple';
    }

    public function getTimeDifficultyBadgeClass(): string
    {
        return match ($this->getTimeDifficulty()) {
            'complex' => 'badge-warning',
            'highly_technical' => 'badge-error',
            default => 'badge-success'
        };
    }

    public function document_type()
    {
        return $this->belongsToMany(DocumentTag::class, 'document_tag_workflow')->withPivot('is_required')->withTimestamps();
    }

    public function requiredDocumentTags()
    {
        return $this->documentTags()->wherePivot('is_required', true);
    }

    public function getTagDepartments()
    {
        return $this->documentTags()
            ->with('department')
            ->get()
            ->pluck('department')
            ->unique();
    }

    public function hasDocumentTag($tagId)
    {
        return $this->documentTags()->where('document_tags.id', $tagId)->exists();
    }

    public function syncDocumentTags(array $tags): void
    {
        $syncData = [];
        foreach ($tags as $tag) {
            $tagId = is_array($tag) ? $tag['id'] : $tag;
            $isRequired = is_array($tag) ? ($tag['is_required'] ?? false) : false;
            $syncData[$tagId] = ['is_required' => $isRequired];
        }
        $this->documentTags()->sync($syncData);
    }

    /**
     * Check if step skipping is allowed for this workflow
     */
    public function allowsSkipping(): bool
    {
        return $this->allow_step_skipping === true;
    }

    /**
     * Check if a specific step can be skipped
     */
    public function canSkipStep(int $stepNumber): bool
    {
        if (!$this->allowsSkipping()) {
            return false;
        }

        $skippableSteps = $this->skippable_steps ?? [];
        return in_array($stepNumber, $skippableSteps);
    }

    /**
     * Get skip conditions for a specific step
     */
    public function getSkipConditions(int $stepNumber): ?array
    {
        $conditions = $this->skip_conditions ?? [];
        $stepKey = "step_{$stepNumber}";

        return $conditions[$stepKey] ?? null;
    }

    /**
     * Check if skip conditions are met for a step
     */
    public function canSkipStepWithConditions(int $stepNumber, array $context = []): bool
    {
        if (!$this->canSkipStep($stepNumber)) {
            return false;
        }

        $conditions = $this->getSkipConditions($stepNumber);
        if (!$conditions) {
            return true; // No conditions means can skip
        }

        // Check urgency condition
        if (isset($conditions['allowed_urgency'])) {
            $urgency = $context['urgency'] ?? 'normal';
            if (!in_array($urgency, $conditions['allowed_urgency'])) {
                return false;
            }
        }

        // Check authority level
        if (isset($conditions['min_authority_level'])) {
            $userLevel = $context['user_level'] ?? 'staff';
            $requiredLevel = $conditions['min_authority_level'];

            $levels = ['staff' => 1, 'head' => 2, 'admin' => 3];
            if (($levels[$userLevel] ?? 0) < ($levels[$requiredLevel] ?? 0)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the department head who created this custom workflow
     */
    public function createdByHead()
    {
        return $this->belongsTo(User::class, 'created_by_head_id');
    }

    /**
     * Check if this is a custom workflow
     */
    public function isCustomWorkflow(): bool
    {
        return $this->is_custom_workflow === true;
    }

    /**
     * Get time calculation method
     */
    public function getTimeCalculationMethod(): string
    {
        return $this->time_calculation_method ?? 'office_days';
    }

    /**
     * Check if using office days calculation
     */
    public function isBusinessDays(): bool
    {
        return $this->getTimeCalculationMethod() === 'office_days';
    }

    /**
     * Alias for isBusinessDays() for backward compatibility
     */
    public function useBusinessDays(): bool
    {
        return $this->isBusinessDays();
    }

    /**
     * Get business hours start time
     */
    public function getBusinessHoursStart(): string
    {
        return $this->business_hours_start ?? '08:00';
    }

    /**
     * Get business hours end time
     */
    public function getBusinessHoursEnd(): string
    {
        return $this->business_hours_end ?? '17:00';
    }

    /**
     * Get excluded dates (holidays)
     */
    public function getExcludedDates(): array
    {
        $excludedDates = $this->excluded_dates ?? [];

        // Merge with default holidays if using business days
        if ($this->useBusinessDays()) {
            $defaultHolidays = \App\Services\TimeCalculationService::getDefaultHolidays();
            $excludedDates = array_unique(array_merge($excludedDates, $defaultHolidays));
        }

        return $excludedDates;
    }

    /**
     * Calculate processing time for this workflow
     */
    public function calculateProcessingMinutes(\Carbon\Carbon $startTime, \Carbon\Carbon $endTime): int
    {
        return \App\Services\TimeCalculationService::calculateMinutes(
            $startTime,
            $endTime,
            $this->getTimeCalculationMethod(),
            $this->getExcludedDates(),
            $this->business_hours_start,
            $this->business_hours_end
        );
    }

    /**
     * Calculate expected completion time
     */
    public function calculateExpectedCompletionTime(int $expectedMinutes): \Carbon\Carbon
    {
        return \App\Services\TimeCalculationService::calculateExpectedCompletionTime(
            $expectedMinutes,
            $this->getTimeCalculationMethod(),
            $this->getExcludedDates(),
            $this->business_hours_start,
            $this->business_hours_end
        );
    }
}

