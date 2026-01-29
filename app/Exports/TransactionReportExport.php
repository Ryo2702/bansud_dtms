<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $transactions;

    public function __construct($transactions)
    {
        $this->transactions = $transactions;
    }

    public function collection()
    {
        return $this->transactions;
    }

    public function headings(): array
    {
        return [
            'Transaction Code',
            'TS#',
            'Type',
            'Requested By',
            'Workflow Route',
            'Department',
            'Last Step Department',
            'Revision #',
            'Resubmits',
            'Status',
            'Urgency Level',
            'Created Date',
            'Submitted Date',
            'Completed Date',
            'Current Step',
            'Total Steps',
        ];
    }

    public function map($transaction): array
    {
        // Get workflow route departments
        $routeDepartments = $transaction->getWorkflowRouteDepartments();
        $workflowRoute = !empty($routeDepartments) ? implode(' → ', $routeDepartments) : 'N/A';

        // Get requested by
        $requestedBy = 'N/A';
        if ($transaction->requestedByStaff) {
            $requestedBy = $transaction->requestedByStaff->full_name . ' (Staff)';
        } elseif ($transaction->creator) {
            $requestedBy = $transaction->creator->name;
        }

        return [
            $transaction->transaction_code,
            $transaction->workflow_id ?? 'N/A',
            $transaction->transactionType->name ?? 'N/A',
            $requestedBy,
            $workflowRoute,
            $transaction->department->name ?? 'N/A',
            $transaction->getLastStepDepartment() ?? 'N/A',
            $transaction->revision_number ?? 0,
            $transaction->getResubmitCount(),
            $transaction->transaction_status,
            $transaction->level_of_urgency,
            $transaction->created_at ? $transaction->created_at->format('Y-m-d H:i:s') : '',
            $transaction->submitted_at ? $transaction->submitted_at->format('Y-m-d H:i:s') : '',
            $transaction->completed_at ? $transaction->completed_at->format('Y-m-d H:i:s') : '',
            $transaction->current_workflow_step,
            $transaction->total_workflow_steps,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
