<?php

namespace App\Queries\TransactionReview;

use Illuminate\Database\Eloquent\Builder;

class ReviewSortingQuery
{
    /**
     * Apply sorting to the query based on sort parameters
     */
    public function apply(Builder $query, string $sortBy, string $sortOrder): void
    {
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc']) ? strtolower($sortOrder) : 'asc';

        switch ($sortBy) {
            case 'id':
                $query->orderBy('transaction_reviewers.id', $sortOrder);
                break;
            case 'workflow_id':
                $query->join('transactions as t_sort', 't_sort.id', '=', 'transaction_reviewers.transaction_id')
                    ->orderBy('t_sort.workflow_id', $sortOrder)
                    ->select('transaction_reviewers.*');
                break;
            case 'transaction_code':
                $query->join('transactions as t_sort', 't_sort.id', '=', 'transaction_reviewers.transaction_id')
                    ->orderBy('t_sort.transaction_code', $sortOrder)
                    ->select('transaction_reviewers.*');
                break;
            case 'urgency':
                $query->join('transactions as t_sort', 't_sort.id', '=', 'transaction_reviewers.transaction_id')
                    ->orderByRaw("FIELD(t_sort.level_of_urgency, 'highly_urgent', 'urgent', 'normal') " . ($sortOrder === 'asc' ? 'DESC' : 'ASC'))
                    ->select('transaction_reviewers.*');
                break;
            case 'due_date':
                $query->orderBy('transaction_reviewers.due_date', $sortOrder);
                break;
            case 'received_status':
                $query->orderBy('transaction_reviewers.received_status', $sortOrder);
                break;
            case 'status':
                $query->orderBy('transaction_reviewers.status', $sortOrder);
                break;
            case 'reviewed_at':
                $query->orderBy('transaction_reviewers.reviewed_at', $sortOrder);
                break;
            case 'iteration':
                $query->orderBy('transaction_reviewers.iteration_number', $sortOrder);
                break;
            default:
                $query->orderBy('transaction_reviewers.due_date', 'asc');
                break;
        }
    }
}
