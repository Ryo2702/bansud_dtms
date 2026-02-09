<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'transaction_id',
        'transaction_status',
        'type',
        'priority',
        'action_type',
        'actor_id',
        'actor_department',
        'title',
        'message',
        'is_read',
        'read_at',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'data' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    public function scopeHighlyUrgent($query)
    {
        return $query->where('priority', 'highly_urgent');
    }

    public function scopeUrgent($query)
    {
        return $query->where('priority', 'urgent');
    }

    public function scopeNormal($query)
    {
        return $query->where('priority', 'normal');
    }

    public function scopeByPriority($query)
    {
        return $query->orderByRaw("
            CASE priority
                WHEN 'highly_urgent' THEN 1
                WHEN 'urgent' THEN 2
                WHEN 'normal' THEN 3
                ELSE 4
            END
        ");
    }

    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => system_now(),
        ]);
    }

    public function isHighPriority(): bool
    {
        return in_array($this->priority, ['highly_urgent', 'urgent']);
    }
}
