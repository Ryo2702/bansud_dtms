<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get workflows that use this transaction type
     */
    public function workflows()
    {
        return $this->hasMany(Workflow::class);
    }

    /**
     * Scope to get only active transaction types
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
