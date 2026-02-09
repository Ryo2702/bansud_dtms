<?php

namespace App\Exports;

use App\Services\TimeCalculationService;

class TransactionReportPdfExport
{
    protected $transactions;
    protected $timeMethod;

    public function __construct($transactions, string $timeMethod = 'office_days')
    {
        $this->transactions = $transactions;
        $this->timeMethod = $timeMethod;
    }

    /**
     * Generate HTML for PDF
     */
    public function generateHtml()
    {
        // Get the absolute path to the images
        $headerImagePath = public_path('images/header.png');
        $footerImagePath = public_path('images/footer.png');

        // Check if images exist and convert to base64 for embedding
        $headerImage = '';
        $footerImage = '';

        if (file_exists($headerImagePath)) {
            $headerImageData = base64_encode(file_get_contents($headerImagePath));
            $headerImage = 'data:image/png;base64,' . $headerImageData;
        }

        if (file_exists($footerImagePath)) {
            $footerImageData = base64_encode(file_get_contents($footerImagePath));
            $footerImage = 'data:image/png;base64,' . $footerImageData;
        }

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
                }
                .pdf-header {
                    text-align: center;
                    margin-bottom: 10px;
                    padding-bottom: 5px;
                }
                .pdf-header img {
                    width: 100%;
                    height: auto;
                    max-height: 200px;
                    display: block;
                }
                .header {
                    text-align: center;
                    margin-bottom: 15px;
                }
                .header h1 {
                    font-size: 16pt;
                    font-weight: bold;
                    margin: 8px 0;
                }
                .header p {
                    margin: 3px 0;
                    font-size: 9pt;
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
                    margin-top: 10px;
                    padding-top: 5px;
                }
                .pdf-footer img {
                    width: 100%;
                    height: auto;
                    max-height: 150px;
                    display: block;
                }
            </style>
        </head>
        <body>';

        // Add header image if exists
        if ($headerImage) {
            $html .= '
            <div class="pdf-header">
                <img src="' . $headerImage . '" alt="Header">
            </div>';
        }

        $html .= '
            <div class="header">
                <h1>TRANSACTION REPORT</h1>
                <p>Generated on: ' . system_now()->format('F d, Y h:i A') . '</p>
                <p><strong>Total Transactions: ' . count($this->transactions) . '</strong></p>
                <p style="font-size: 8pt; color: #666;">Time Method: ' . ($this->timeMethod === 'calendar_days' ? 'Calendar Days (24/7)' : 'Office Days (Mon-Fri, 8AM-5PM)') . '</p>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 7%;">Transaction Code</th>
                        <th style="width: 8%;">Type</th>
                        <th style="width: 6%;">Status</th>
                        <th style="width: 9%;">Requested By</th>
                        <th style="width: 8%;">Origin Dept</th>
                        <th style="width: 14%;">Offices Involved</th>
                        <th style="width: 8%;">Reviewer</th>
                        <th style="width: 7%;">Process Status</th>
                        <th style="width: 8%;">Process Time</th>
                        <th style="width: 12%;">Created At</th>
                        <th style="width: 12%;">Completed At</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($this->transactions as $transaction) {
            // Transaction Code
            $transactionCode = htmlspecialchars($transaction->transaction_code ?? 'N/A');

            // Type
            $type = htmlspecialchars($transaction->workflow?->transactionType?->name ?? 'N/A');

            // Status
            $status = ucfirst(str_replace('_', ' ', $transaction->transaction_status ?? 'N/A'));

            // Requested By
            $requestedBy = 'N/A';
            if ($transaction->requestedByStaff) {
                $requestedBy = htmlspecialchars($transaction->requestedByStaff->full_name);
            } elseif ($transaction->creator) {
                $requestedBy = htmlspecialchars($transaction->creator->name);
            }

            // Origin Department
            $originDept = htmlspecialchars($transaction->originDepartment?->name ?? 'N/A');

            // Offices Involved
            $officesInvolved = 'N/A';
            if (isset($transaction->offices_involved) && is_array($transaction->offices_involved) && count($transaction->offices_involved) > 0) {
                $officesInvolved = htmlspecialchars(implode(', ', $transaction->offices_involved));
            } elseif ($transaction->workflow && $transaction->workflow->workflow_config && isset($transaction->workflow->workflow_config['steps'])) {
                $offices = [];
                foreach ($transaction->workflow->workflow_config['steps'] as $step) {
                    if (isset($step['department_name'])) {
                        $offices[] = $step['department_name'];
                    }
                }
                if (count($offices) > 0) {
                    $officesInvolved = htmlspecialchars(implode(', ', array_unique($offices)));
                }
            }

            // Reviewer
            $reviewer = htmlspecialchars($transaction->assignStaff?->full_name ?? 'N/A');

            // Created At
            $createdAt = 'N/A';
            if ($transaction->created_at) {
                $createdAt = $transaction->created_at->format('M d, Y H:i');
            }

            // Completed At
            $completedAt = 'N/A';
            if ($transaction->completed_at) {
                $completedAt = $transaction->completed_at->format('M d, Y H:i');
            }

            // Process Status
            $processStatus = $this->calculateProcessStatus($transaction);
            $processStatusLabel = match($processStatus) {
                'on_time' => 'On Time',
                'beyond_process' => 'Beyond Process',
                'overdue' => 'Overdue',
                default => 'N/A',
            };

            // Processing Time
            $processingTime = $this->calculateProcessingTime($transaction);

            $html .= '
                    <tr>
                        <td class="nowrap">' . $transactionCode . '</td>
                        <td>' . $type . '</td>
                        <td>' . $status . '</td>
                        <td>' . $requestedBy . '</td>
                        <td>' . $originDept . '</td>
                        <td>' . $officesInvolved . '</td>
                        <td>' . $reviewer . '</td>
                        <td class="text-center">' . $processStatusLabel . '</td>
                        <td class="text-center nowrap">' . $processingTime . '</td>
                        <td class="nowrap">' . $createdAt . '</td>
                        <td class="nowrap">' . $completedAt . '</td>
                    </tr>';
        }

        $html .= '
                </tbody>
            </table>';

        // Add footer image if exists
        if ($footerImage) {
            $html .= '
            <div class="pdf-footer">
                <img src="' . $footerImage . '" alt="Footer">
            </div>';
        }

        $html .= '
        </body>
        </html>';

        return $html;
    }

    /**
     * Calculate process status for a transaction
     */
    protected function calculateProcessStatus($transaction): ?string
    {
        if (!$transaction || !$transaction->due_date) {
            return null;
        }

        $now = system_now();
        $dueDate = $transaction->due_date;

        if ($transaction->transaction_status === 'completed' || $transaction->transaction_status === 'cancelled') {
            if ($transaction->completed_at) {
                return $transaction->completed_at <= $dueDate ? 'on_time' : 'overdue';
            }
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
