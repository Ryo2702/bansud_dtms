<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    protected $fillable = [
        'transaction_type_id',
        'description',
        'difficulty',
        'workflow_config',
        'origin_departments',
        'expected_processing_time',
        'beyond_processing_threshold',
        'overdue_threshold',
        'allow_step_skipping',
        'is_custom_workflow',
        'created_by_head_id',
        'skippable_steps',
        'skip_conditions',
        'is_default',
        'status',
        'is_archived'
    ];

    protected $casts = [
        'workflow_config' => 'array',
        'origin_departments' => 'array',
        'expected_processing_time' => 'integer',
        'beyond_processing_threshold' => 'integer',
        'overdue_threshold' => 'integer',
        'allow_step_skipping' => 'boolean',
        'is_custom_workflow' => 'boolean',
        'skippable_steps' => 'array',
        'skip_conditions' => 'array',
        'is_default' => 'boolean',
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

    public function getWorkflowSteps()
    {
        return $this->workflow_config['steps'] ?? [];
    }

    public function getTransition()
    {
        return $this->workflow_config['transitions'] ?? [];
    }

    public function hasWorkConfigured()
    {
        return !empty($this->workflow_config['steps']);
    }

    public function getInitialState()
    {
        $steps = $this->getWorkflowSteps();

        if (empty($steps)) {
            return null;
        }

        $firstStep = reset($steps);

        return 'pending_' . strtolower(str_replace(' ', '_', $firstStep['department_name'])) . '_review';
    }

    public function getDifficultBadgeClass()
    {
        return match ($this->difficulty) {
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
}
