<?php

namespace App\Exports;

use App\Services\TimeCalculationService;

class TransactionReportPdfExport
{
    protected $transactions;
    protected $timeMethod;
    protected $filters;

    public function __construct($transactions, string $timeMethod = 'office_days', array $filters = [])
    {
        $this->transactions = $transactions;
        $this->timeMethod = $timeMethod;
        $this->filters = $filters;
    }

    /**
     * Generate HTML for PDF
     */
    public function generateHtml()
    {
        $html = $this->getHtmlHeader();
        $html .= $this->getReportHeader();
        $html .= $this->getTableContent();
        $html .= $this->getHtmlFooter();
        
        return $html;
    }

    /**
     * Get HTML header with styles
     */
    protected function getHtmlHeader(): string
    {
        $headerImageLeft = public_path('images/logo.jpg');
        $headerImageRight = public_path('images/bplogo.png');

        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>Transaction Report</title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 5mm 15mm 5mm 15mm;
                }
                body {
                    font-family: Arial, sans-serif;
                    font-size: 9pt;
                    line-height: 1.3;
                    margin: 0;
                    padding: 0;
                }
                .pdf-header {
                    display: table;              /* PDF-renderer friendly */
                    width: 100%;
                    border-bottom: 3px solid blue;
                    margin: 0;                   /* spacing controlled by cell padding/gap */
                    padding: 0;
                    border-collapse: separate;
                }
                .pdf-header > .logo-cell,
                .pdf-header-text {
                    display: table-cell;
                    vertical-align: middle;     /* vertically center content */
                }
                .logo-cell {
                    width: 70px;                 /* fixed cell for logo */
                    padding: 0 6px;             /* small horizontal gap handled here */
                }
                .logo-cell img {
                    display: block;
                    width: 70px;
                    height: 70px;
                    object-fit: contain;
                    margin: 0 auto;
                }
                .logo-right-cell { text-align: right; }
                .pdf-header-text {
                    text-align: center;
                    padding: 0;
                    overflow-wrap: break-word;
                }
                .pdf-header-text h2,
                .pdf-header-text p {
                    margin: 0;
                    line-height: 1.1;
                }
                .pdf-header h2 { font-size: 14pt; color: #333; margin: 0; }
                .pdf-header p  { font-size: 8pt;  color: #666; margin: 0; }
                .header {
                    text-align: center;
                    margin-bottom: 15px;
                }
                .header h1 {
                    font-size: 14pt;
                    font-weight: bold;
                    margin: 8px 0;
                    color: #1a1a1a;
                }
                .header p {
                    margin: 2px 0;
                    font-size: 9pt;
                }
                .filters-summary {
                    background-color: #f5f5f5;
                    padding: 8px;
                    margin-bottom: 10px;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                }
                .filters-summary h3 {
                    margin: 0 0 5px 0;
                    font-size: 10pt;
                    color: #333;
                }
                .filters-summary p {
                    margin: 2px 0;
                    font-size: 8pt;
                    color: #555;
                }
                .filters-summary strong {
                    color: #000;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 5px;
                }
                table, th, td {
                    border: 1px solid #000;
                }
                th {
                    background-color: #DDDDDD;
                    padding: 6px 4px;
                    text-align: center;
                    font-weight: bold;
                    font-size: 8pt;
                }
                td {
                    padding: 5px 4px;
                    vertical-align: top;
                    font-size: 7pt;
                }
                .text-center {
                    text-align: center;
                }
                .nowrap {
                    white-space: nowrap;
                }
                .pdf-footer {
                    text-align: center;
                    margin-top: 15px;
                    padding-top: 10px;
                    border-top: 1px solid black;
                }
                .pdf-footer img {
                    width: 100%;
                    height: auto;
                    max-height: 60px;
                    display: block;
                    margin: 0 auto;
                }
                .pdf-footer p {
                    margin: 5px 0;
                    font-size: 7pt;
                    color: #666;
                }
            </style>
        </head>
        <body>';

        // Add header with logo and municipality information
        $html .= '
        <div class="pdf-header">
            <div class="logo-cell logo-left-cell"><img src="' . $headerImageLeft . '" alt="Logo Left" class="logo-left"></div>
            <div class="pdf-header-text">
                <p style="font-size: 9pt; font-weight: normal;">Republic of the Philippines</p>
                <p style="font-size: 9pt; font-weight: normal;">Province of Oriental Mindoro</p>
                <h2 style="font-size: 14pt; font-weight: bold;">MUNICIPALITY OF BANSUD</h2>
            </div>
            <div class="logo-cell logo-right-cell"><img src="' . $headerImageRight . '" alt="Logo Right" class="logo-right"></div>
        </div>';
        return $html;
    }

    /**
     * Get report header section
     */
    protected function getReportHeader(): string
    {
        $applied = $this->buildAppliedFilters();

        $filtersHtml = '<div style="margin: 4px auto 2px auto; display: inline-block; text-align: left;">';
        $filtersHtml .= '<ul style="margin: 0; padding-left: 18px; font-size: 8pt; color: #555;">';
        foreach ($applied as $label => $value) {
            $filtersHtml .= '<li><strong>' . htmlspecialchars($label) . ':</strong> ' . htmlspecialchars($value) . '</li>';
        }
        $filtersHtml .= '</ul></div>';

        return '
            <div class="header">
                <h1>TRANSACTION REPORT</h1>
                <p>Generated on: ' . system_now()->format('F d, Y h:i A') . '</p>
                ' . $filtersHtml . '
                <p style="font-size: 8pt; color: #666;">Time Method: ' . ($this->timeMethod === 'calendar_days' ? 'Calendar Days (24/7)' : 'Office Days (Mon-Fri, 8AM-5PM)') . '</p>
            </div>';
    }
    /**
     * Get dynamic table columns based on filters
     */
    protected function getTableColumns(): array
    {
        // Default columns
        $columns = [
            'index'            => ['label' => '#',                'width' => '3%'],
            'transaction_code' => ['label' => 'Transaction Code', 'width' => '8%'],
            'type'             => ['label' => 'Type',             'width' => '10%'],
            'status'           => ['label' => 'Status',           'width' => '8%'],
        ];

        // Add columns based on what's NOT filtered (as filtered items are already known)
        if (empty($this->filters['department_id'])) {
            $columns['requested_by'] = ['label' => 'Requested By', 'width' => '8%'];
            $columns['origin_dept'] = ['label' => 'Origin Dept', 'width' => '8%'];
        } else {
            $columns['requested_by'] = ['label' => 'Requested By', 'width' => '9%'];
        }

        $columns['offices_involved'] = ['label' => 'Offices Involved', 'width' => '14%'];
        $columns['reviewer'] = ['label' => 'Reviewer', 'width' => '8%'];
        
        // Always show reviewer department column when there's a reviewer
        $columns['reviewer_dept'] = ['label' => 'Reviewer Dept', 'width' => '9%'];

        // Always show these
        $columns['process_status'] = ['label' => 'Remarks', 'width' => '8%'];
        $columns['process_time'] = ['label' => 'Process Time', 'width' => '10%'];

        // Date columns - adjust based on status filter
        if (empty($this->filters['transaction_status']) || $this->filters['transaction_status'] !== 'completed') {
            $columns['created_at'] = ['label' => 'Created At', 'width' => '10%'];
        }
        
        if (isset($this->filters['report_type']) && $this->filters['report_type'] === 'reviewed') {
            $columns['completed_at'] = ['label' => 'Reviewed At', 'width' => '10%'];
        } else if (empty($this->filters['transaction_status']) || $this->filters['transaction_status'] === 'completed') {
            $columns['completed_at'] = ['label' => 'Completed At', 'width' => '10%'];
        }

        return $columns;
    }

    /**
     * Get table content with data
     */
    protected function getTableContent(): string
    {
        $columns = $this->getTableColumns();

        $html = '<table><thead><tr>';

        // Generate table headers
        foreach ($columns as $column) {
            $html .= '<th style="width: ' . $column['width'] . ';">' . $column['label'] . '</th>';
        }

        $html .= '</tr></thead><tbody>';

        // Total Transactions row spanning all columns
        $totalCols = count($columns);
        $html .= '<tr><td colspan="' . $totalCols . '" style="text-align: left; font-size: 8pt; font-weight: bold; padding: 4px 6px; background-color: #f0f0f0;">Total Transactions: ' . count($this->transactions) . '</td></tr>';

        $rowIndex = 1;
        foreach ($this->transactions as $transaction) {
            $html .= '<tr>';

            // Generate cells based on active columns
            foreach (array_keys($columns) as $columnKey) {
                if ($columnKey === 'index') {
                    $html .= '<td class="text-center">' . $rowIndex . '</td>';
                } else {
                    $html .= $this->getTableCell($transaction, $columnKey);
                }
            }

            $html .= '</tr>';
            $rowIndex++;
        }

        $html .= '</tbody></table>';
        return $html;
    }

    /**
     * Get individual table cell content
     */
    protected function getTableCell($transaction, string $columnKey): string
    {
        $content = '';
        $class = '';

        switch ($columnKey) {
            case 'transaction_code':
                $content = htmlspecialchars($transaction->transaction_code ?? 'N/A');
                $class = 'nowrap';
                break;

            case 'type':
                $content = htmlspecialchars($transaction->workflow?->transactionType?->name ?? 'N/A');
                break;

            case 'status':
                $txStatus = $transaction->transaction_status ?? 'N/A';
                if ($txStatus === 'in_progress'
                    && isset($transaction->current_state)
                    && str_starts_with($transaction->current_state, 'returned_to_')) {
                    $content = 'Returned to Origin';
                } else {
                    $content = ucfirst(str_replace('_', ' ', $txStatus));
                }
                break;

            case 'requested_by':
                // Handle both transaction object and array data
                // Prioritize relationship data over direct fields (which might be IDs)
                if ($transaction->requestedByStaff) {
                    $content = htmlspecialchars($transaction->requestedByStaff->full_name);
                } elseif ($transaction->creator) {
                    $content = htmlspecialchars($transaction->creator->name);
                } elseif (isset($transaction->requested_by) && !is_numeric($transaction->requested_by)) {
                    // Only use requested_by if it's not numeric (i.e., it's a name)
                    $content = htmlspecialchars($transaction->requested_by);
                } elseif (isset($transaction->created_by) && !is_numeric($transaction->created_by)) {
                    // Only use created_by if it's not numeric (i.e., it's a name)
                    $content = htmlspecialchars($transaction->created_by);
                } else {
                    $content = 'N/A';
                }
                break;

            case 'origin_dept':
                // For reviewed transactions, use origin_department field
                if (isset($transaction->origin_department)) {
                    $content = htmlspecialchars($transaction->origin_department ?? 'N/A');
                } else {
                    $content = htmlspecialchars($transaction->originDepartment?->name ?? 'N/A');
                }
                break;

            case 'reviewer_dept':
                // For reviewed transactions, show the reviewer's department
                if (is_string($transaction->department ?? null)) {
                    $content = htmlspecialchars($transaction->department);
                } elseif (isset($transaction->department) && is_object($transaction->department)) {
                    $content = htmlspecialchars($transaction->department->name ?? 'N/A');
                } elseif (isset($transaction->reviewer_department)) {
                    // Handle reviewer_department field from reviewed transactions
                    $content = htmlspecialchars($transaction->reviewer_department);
                } elseif ($transaction->assignStaff && $transaction->assignStaff->department) {
                    // Get department from the assigned staff's department relationship
                    $content = htmlspecialchars($transaction->assignStaff->department->name ?? 'N/A');
                } elseif ($transaction->currentStep && $transaction->currentStep->department) {
                    // Get department from current workflow step
                    $content = htmlspecialchars($transaction->currentStep->department->name ?? 'N/A');
                } else {
                    $content = 'N/A';
                }
                break;

            case 'offices_involved':
                if (isset($transaction->offices_involved) && is_array($transaction->offices_involved) && count($transaction->offices_involved) > 0) {
                    $content = htmlspecialchars(implode(', ', $transaction->offices_involved));
                } elseif ($transaction->workflow && $transaction->workflow->workflow_config && isset($transaction->workflow->workflow_config['steps'])) {
                    $offices = [];
                    foreach ($transaction->workflow->workflow_config['steps'] as $step) {
                        if (isset($step['department_name'])) {
                            $offices[] = $step['department_name'];
                        }
                    }
                    if (count($offices) > 0) {
                        $content = htmlspecialchars(implode(', ', array_unique($offices)));
                    } else {
                        $content = 'N/A';
                    }
                } else {
                    $content = 'N/A';
                }
                break;

            case 'reviewer':
                // Handle both transaction object and array data from reviewed transactions
                if (isset($transaction->reviewer_name)) {
                    $content = htmlspecialchars($transaction->reviewer_name);
                } elseif (isset($transaction->reviewer)) {
                    $content = htmlspecialchars($transaction->reviewer ?? 'N/A');
                } elseif ($transaction->assignStaff) {
                    $content = htmlspecialchars($transaction->assignStaff->full_name);
                } else {
                    $content = 'N/A';
                }
                break;

            case 'process_status':
                if (isset($transaction->review_status)) {
                    $processStatus = $transaction->review_status;
                    $content = match($processStatus) {
                        'approved' => 'Approved',
                        'returned' => 'Returned',
                        'pending' => 'Pending',
                        default => ucfirst(str_replace('_', ' ', $processStatus)),
                    };
                } else {
                    $processStatus = $this->calculateProcessStatus($transaction);
                    $content = match($processStatus) {
                        'on_time' => 'On Time',
                        'beyond_process' => 'Beyond Process',
                        'overdue' => 'Overdue',
                        default => $transaction->transaction_status === 'completed' ? 'On Time' : 'Pending',
                    };
                }
                $class = 'text-center';
                break;

            case 'process_time':
                if (isset($transaction->reviewed_at) && isset($transaction->created_at)) {
                    $startedAt = $transaction->created_at;
                    $completedAt = $transaction->reviewed_at;
                    
                    if ($this->timeMethod === 'office_days') {
                        $holidays = TimeCalculationService::getDefaultHolidays($startedAt->year);
                        if ($completedAt->year !== $startedAt->year) {
                            $holidays = array_merge($holidays, TimeCalculationService::getDefaultHolidays($completedAt->year));
                        }

                        $totalMinutes = TimeCalculationService::calculateMinutes(
                            $startedAt,
                            $completedAt,
                            'office_days',
                            $holidays,
                            '08:00',
                            '17:00'
                        );

                        $content = TimeCalculationService::formatMinutes($totalMinutes);
                    } else {
                        $totalHours = (int) $startedAt->diffInHours($completedAt);
                        $days = (int) floor($totalHours / 24);
                        $hours = $totalHours % 24;
                        $content = $days > 0 ? "{$days}d {$hours}h" : "{$totalHours}h";
                    }
                } else {
                    $content = $this->calculateProcessingTime($transaction);
                }
                $class = 'text-center nowrap';
                break;

            case 'created_at':
                if ($transaction->created_at) {
                    $content = $transaction->created_at->format('M d, Y H:i');
                } else {
                    $content = 'N/A';
                }
                $class = 'nowrap';
                break;

            case 'completed_at':
                if (isset($this->filters['report_type']) && $this->filters['report_type'] === 'reviewed') {
                    if (isset($transaction->reviewed_at)) {
                        $content = $transaction->reviewed_at->format('M d, Y H:i');
                    } else {
                        $content = 'N/A';
                    }
                } else {
                    if ($transaction->completed_at) {
                        $content = $transaction->completed_at->format('M d, Y H:i');
                    } else {
                        $content = 'N/A';
                    }
                }
                $class = 'nowrap';
                break;

            default:
                $content = 'N/A';
        }

        $classAttr = $class ? ' class="' . $class . '"' : '';
        return '<td' . $classAttr . '>' . $content . '</td>';
    }

    /**
     * Get HTML footer
     */
    protected function getHtmlFooter(): string
    {
        $html = '
        <div style="text-align: center; margin-top: 20px; margin-bottom: 10px;">
            <p style="margin: 5px 0; font-size: 9pt; font-weight: normal;">*** NOTHING FOLLOWS ***</p>
        </div>
        
        <div style="margin-top: 30px; padding-top: 10px;">
            <p style="margin: 5px 0; font-size: 9pt; font-weight: normal;">Prepared by:</p>
            <p style="margin: 30px 0 5px 0; font-size: 9pt; font-weight: bold; text-decoration: underline;">_______________________________</p>
            <p style="margin: 0; font-size: 8pt; font-weight: normal;">Name and Signature</p>
            <p style="margin: 0; font-size: 8pt; font-weight: normal;">Date: ' . system_now()->format('F d, Y') . '</p>
        </div>
        
        <div class="pdf-footer">
            <p style="margin: 3px 0; font-size: 8pt; font-weight: normal;">Municipal Government Center, Poblacion, Bansud, Oriental Mindoro 5210</p>
            <p style="margin: 3px 0; font-size: 8pt; font-weight: normal;">Landline (043) 738-2904 * Mobile Number: 09655521128 * Email Address: mayorsofficebansud@gmail.com</p>
            <p style="margin: 8px 0 3px 0; font-size: 8pt; font-style: italic; font-weight: normal;">"Ang Gusto Natin Simple lang, Malinis, Mapayapa at Maunlad na Bayan ng Bansud"</p>
        </div>
        </body>
        </html>';

        return $html;
    }

    /**
     * Build the array of applied filter labels and values
     */
    protected function buildAppliedFilters(): array
    {
        $applied = [];

        $reportTypeMap = [
            'created'  => 'Created Transactions',
            'reviewed' => 'Reviewed Transactions',
        ];
        $classMap = [
            'simple'           => 'Simple',
            'complex'          => 'Complex',
            'highly_technical' => 'Highly Technical',
        ];
        $periodMap = [
            'q1' => 'Q1 (January – March)',
            'q2' => 'Q2 (April – June)',
            'q3' => 'Q3 (July – September)',
            'q4' => 'Q4 (October – December)',
        ];
        $processMap = [
            'on_time'        => 'On Time',
            'beyond_process' => 'Beyond Process',
            'overdue'        => 'Overdue',
        ];

        if (!empty($this->filters['report_type'])) {
            $applied['Report Type'] = $reportTypeMap[$this->filters['report_type']] ?? $this->filters['report_type'];
        }
        if (!empty($this->filters['report_status'])) {
            $applied['Document Status'] = ucwords(str_replace('_', ' ', $this->filters['report_status']));
        }
        if (!empty($this->filters['transaction_type_name'])) {
            $applied['Transaction Type'] = $this->filters['transaction_type_name'];
        }
        if (!empty($this->filters['classification'])) {
            $applied['Classification'] = $classMap[$this->filters['classification']] ?? $this->filters['classification'];
        }
        if (!empty($this->filters['origin_department_name'])) {
            $applied['Origin Department'] = $this->filters['origin_department_name'];
        } elseif (!empty($this->filters['department_name'])) {
            $applied['Department'] = $this->filters['department_name'];
        }
        if (!empty($this->filters['reviewer_department_name'])) {
            $applied['Reviewer Department'] = $this->filters['reviewer_department_name'];
        }
        if (!empty($this->filters['date_from'])) {
            $applied['Date From'] = $this->filters['date_from'];
        }
        if (!empty($this->filters['date_to'])) {
            $applied['Date To'] = $this->filters['date_to'];
        }
        if (!empty($this->filters['year'])) {
            $applied['Year'] = $this->filters['year'];
        }
        if (!empty($this->filters['period'])) {
            $applied['Period'] = $periodMap[$this->filters['period']] ?? $this->filters['period'];
        }
        if (!empty($this->filters['process_status'])) {
            $applied['Process Status'] = $processMap[$this->filters['process_status']] ?? $this->filters['process_status'];
        }

        if (empty($applied)) {
            $applied['Filters'] = 'None applied – showing all records';
        }

        return $applied;
    }

    /**
     * Build a human-readable filter summary block for the PDF (kept for compatibility)
     */
    protected function getFiltersSummary(): string
    {
        $applied = $this->buildAppliedFilters();

        $html = '<div class="filters-summary"><h3>List of:</h3><p>';
        $parts = [];
        foreach ($applied as $label => $value) {
            $parts[] = '<strong>' . htmlspecialchars($label) . ':</strong> ' . htmlspecialchars($value);
        }
        $html .= implode(' &nbsp;|&nbsp; ', $parts);
        $html .= '</p></div>';

        return $html;
    }

    /**
     * Calculate process status for a transaction
     */
    protected function calculateProcessStatus($transaction): ?string
    {
        if (isset($transaction->processing_time_status)) {
            return $transaction->processing_time_status;
        }

        if (!$transaction || !$transaction->due_date) {
            // If completed but no due_date, treat as on_time
            if ($transaction && ($transaction->transaction_status === 'completed' || $transaction->transaction_status === 'cancelled')) {
                return 'on_time';
            }
            return null;
        }

        $now = system_now();
        $dueDate = $transaction->due_date;

        if ($transaction->transaction_status === 'completed' || $transaction->transaction_status === 'cancelled') {
            $endTime = $transaction->completed_at ?? $now;
            return $endTime <= $dueDate ? 'on_time' : 'overdue';
        }

        if ($now <= $dueDate) {
            return 'on_time';
        } elseif ($now > $dueDate && $now <= $dueDate->copy()->addDays(2)) {
            return 'beyond_process';
        }

        return 'overdue';
    }

    /**
     * Calculate processing time using the configured time method
     */
    protected function calculateProcessingTime($transaction): string
    {
        if (!$transaction) {
            return 'N/A';
        }

        try {
            $startedAt = $transaction->submitted_at ?? $transaction->created_at;
            $completedAt = $transaction->completed_at;

            if (!$startedAt instanceof \Carbon\Carbon) {
                return 'N/A';
            }

            $endTime = ($completedAt && $completedAt instanceof \Carbon\Carbon)
                ? $completedAt
                : system_now();

            $isInProgress = !$completedAt || !($completedAt instanceof \Carbon\Carbon);

            if ($this->timeMethod === 'office_days') {
                $holidays = TimeCalculationService::getDefaultHolidays($startedAt->year);
                if ($endTime->year !== $startedAt->year) {
                    $holidays = array_merge($holidays, TimeCalculationService::getDefaultHolidays($endTime->year));
                }

                $totalMinutes = TimeCalculationService::calculateMinutes(
                    $startedAt,
                    $endTime,
                    'office_days',
                    $holidays,
                    '08:00',
                    '17:00'
                );

                $formatted = TimeCalculationService::formatMinutes($totalMinutes);
            } else {
                $totalHours = (int) $startedAt->diffInHours($endTime);
                $days = (int) floor($totalHours / 24);
                $hours = $totalHours % 24;
                $formatted = $days > 0 ? "{$days}d {$hours}h" : "{$totalHours}h";
            }

            return $isInProgress ? "{$formatted} (In Progress)" : $formatted;
        } catch (\Exception $e) {
            return 'N/A';
        }
    }
}
