<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionResubmission extends Model
{
    protected $fillable = [
        'transaction_id',
        'reviewer_id',
        'department_id',
        'transaction_reviewer_id',
        'previous_step',
        'resubmission_category',
        'remarks',
        'revision_number',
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

    public function transactionReviewer(): BelongsTo
    {
        return $this->belongsTo(TransactionReviewer::class);
    }
}
