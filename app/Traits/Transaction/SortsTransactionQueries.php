<?php

namespace App\Traits\Transaction;

trait SortsTransactionQueries
{
    /**
     * Apply sorting to transaction queries
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $sortBy
     * @param string $sortOrder
     * @param string $context 'transactions' or 'reviewers'
     * @return void
     */
    protected function applySorting($query, string $sortBy, string $sortOrder, string $context = 'transactions'): void
    {
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc']) ? strtolower($sortOrder) : 'asc';

        if ($context === 'reviewers') {
            $this->applyReviewerSorting($query, $sortBy, $sortOrder);
        } else {
            $this->applyTransactionSorting($query, $sortBy, $sortOrder);
        }
    }

    /**
     * Apply sorting for transaction queries
     */
    private function applyTransactionSorting($query, string $sortBy, string $sortOrder): void
    {
        switch ($sortBy) {
            case 'id':
                $query->orderBy('transactions.id', $sortOrder);
                break;
            case 'workflow_id':
                $query->orderBy('transactions.workflow_id', $sortOrder);
                break;
            case 'transaction_code':
                $query->orderBy('transactions.transaction_code', $sortOrder);
                break;
            case 'urgency':
                $query->orderBy('transactions.urgency', $sortOrder);
                break;
            case 'status':
                $query->orderBy('transactions.transaction_status', $sortOrder);
                break;
            case 'due_date':
                $query->orderBy('transactions.due_date', $sortOrder);
                break;
            case 'processing_time':
                // Use composite index for efficient sorting
                $query->orderBy('transactions.total_processing_minutes', $sortOrder)
                      ->orderBy('transactions.overall_processing_status', $sortOrder);
                break;
            case 'processing_status':
                // Use composite index for efficient sorting
                $query->orderBy('transactions.overall_processing_status', $sortOrder)
                      ->orderBy('transactions.total_processing_minutes', $sortOrder);
                break;
            case 'created_at':
            default:
                $query->orderBy('transactions.created_at', $sortOrder);
        }
    }

    /**
     * Apply sorting for reviewer queries
     */
    private function applyReviewerSorting($query, string $sortBy, string $sortOrder): void
    {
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
