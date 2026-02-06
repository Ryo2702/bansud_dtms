<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignStaff extends Model
{
    protected $table = 'assign_staff';

    protected $fillable = [
        'first_name',
        'last_name',
        'position',
        'department_id',
        'is_active',
        'is_archived',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_archived' => 'boolean',
    ];

    protected $appends = ['full_name'];

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function transactionsRequested()
    {
        return $this->hasMany(Transaction::class, 'requested_by_staff_id');
    }

    public function scopeActive($query): mixed
    {
        return $query->where('is_active', true);
    }
}
