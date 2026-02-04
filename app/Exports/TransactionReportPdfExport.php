<?php

namespace App\Exports;

class TransactionReportPdfExport
{
    protected $transactions;

    public function __construct($transactions)
    {
        $this->transactions = $transactions;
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
                <p>Generated on: ' . now()->format('F d, Y h:i A') . '</p>
                <p><strong>Total Transactions: ' . count($this->transactions) . '</strong></p>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width: 8%;">Transaction Code</th>
                        <th style="width: 10%;">Type</th>
                        <th style="width: 8%;">Status</th>
                        <th style="width: 10%;">Requested By</th>
                        <th style="width: 10%;">Origin Dept</th>
                        <th style="width: 18%;">Offices Involved</th>
                        <th style="width: 10%;">Reviewer</th>
                        <th style="width: 13%;">Created At</th>
                        <th style="width: 13%;">Completed At</th>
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

            $html .= '
                    <tr>
                        <td class="nowrap">' . $transactionCode . '</td>
                        <td>' . $type . '</td>
                        <td>' . $status . '</td>
                        <td>' . $requestedBy . '</td>
                        <td>' . $originDept . '</td>
                        <td>' . $officesInvolved . '</td>
                        <td>' . $reviewer . '</td>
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
}
