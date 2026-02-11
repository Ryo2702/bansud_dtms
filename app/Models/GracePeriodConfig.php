<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GracePeriodConfig extends Model
{
    protected $fillable = [
        'workflow_id',
        'from_department_id',
        'to_department_id',
        'workflow_step',
        'grace_period_minutes',
        'process_time_minutes',
        'is_active',
    ];

    protected $casts = [
        'workflow_step' => 'integer',
        'grace_period_minutes' => 'integer',
        'process_time_minutes' => 'integer',
        'is_active' => 'boolean',
    ];

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class, 'workflow_id', 'id');
    }

    public function fromDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    public function toDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    /**
     * Scope for active configs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
