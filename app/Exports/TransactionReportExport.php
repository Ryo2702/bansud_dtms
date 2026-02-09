<?php

namespace App\Exports;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class TransactionReportExport
{
    protected $transactions;

    public function __construct($transactions)
    {
        $this->transactions = $transactions;
    }

    /**
     * Generate Word document
     */
    public function generate()
    {
        $phpWord = new PhpWord();

        // Set default font
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);

        // Create section with margins (Landscape)
        $section = $phpWord->addSection([
            'orientation' => 'landscape',
            'marginTop' => 720,    // 0.5 inch
            'marginBottom' => 720,
            'marginLeft' => 720,
            'marginRight' => 720,
        ]);

        // Add report title
        $section->addText(
            'TRANSACTION REPORT',
            ['name' => 'Arial', 'size' => 16, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 300]
        );

        $section->addText(
            'Generated on: ' . system_now()->format('F d, Y h:i A'),
            ['name' => 'Arial', 'size' => 10],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 240]
        );

        $section->addText(
            'Total Transactions: ' . count($this->transactions),
            ['name' => 'Arial', 'size' => 10, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 240]
        );

        // Create table for transactions
        $tableStyle = [
            'borderSize' => 6,
            'borderColor' => '000000',
            'width' => 100 * 50,
            'unit' => 'pct',
        ];

        $table = $section->addTable($tableStyle);

        // Add table header
        $table->addRow(400);
        $headerStyle = ['bold' => true, 'size' => 10];
        $headerCellStyle = ['bgColor' => 'DDDDDD', 'valign' => 'center'];
        $headerParaStyle = ['alignment' => Jc::CENTER];

        $table->addCell(1200, $headerCellStyle)->addText('Transaction Code', $headerStyle, $headerParaStyle);
        $table->addCell(1400, $headerCellStyle)->addText('Type', $headerStyle, $headerParaStyle);
        $table->addCell(1000, $headerCellStyle)->addText('Status', $headerStyle, $headerParaStyle);
        $table->addCell(1400, $headerCellStyle)->addText('Requested By', $headerStyle, $headerParaStyle);
        $table->addCell(1400, $headerCellStyle)->addText('Origin Dept', $headerStyle, $headerParaStyle);
        $table->addCell(2000, $headerCellStyle)->addText('Offices Involved', $headerStyle, $headerParaStyle);
        $table->addCell(1400, $headerCellStyle)->addText('Reviewer', $headerStyle, $headerParaStyle);
        $table->addCell(1300, $headerCellStyle)->addText('Created At', $headerStyle, $headerParaStyle);
        $table->addCell(1300, $headerCellStyle)->addText('Completed At', $headerStyle, $headerParaStyle);

        // Add data rows
        $cellStyle = ['valign' => 'center'];
        $textStyle = ['size' => 10];

        foreach ($this->transactions as $transaction) {
            $table->addRow();
            $table->addCell(1200, $cellStyle)->addText($transaction->transaction_code ?? 'N/A', $textStyle);
            $table->addCell(1400, $cellStyle)->addText($transaction->workflow?->transactionType?->name ?? 'N/A', $textStyle);
            $table->addCell(1000, $cellStyle)->addText(ucfirst(str_replace('_', ' ', $transaction->transaction_status ?? 'N/A')), $textStyle);

            // Requested By
            $requestedBy = 'N/A';
            if ($transaction->requestedByStaff) {
                $requestedBy = $transaction->requestedByStaff->full_name;
            } elseif ($transaction->creator) {
                $requestedBy = $transaction->creator->name;
            }
            $table->addCell(1400, $cellStyle)->addText($requestedBy, $textStyle);

            $table->addCell(1400, $cellStyle)->addText($transaction->originDepartment?->name ?? 'N/A', $textStyle);

            // Offices Involved - handle both array and object properties
            $officesInvolved = 'N/A';
            if (isset($transaction->offices_involved) && is_array($transaction->offices_involved) && count($transaction->offices_involved) > 0) {
                $officesInvolved = implode(', ', $transaction->offices_involved);
            } elseif ($transaction->workflow && $transaction->workflow->workflow_config && isset($transaction->workflow->workflow_config['steps'])) {
                $offices = [];
                foreach ($transaction->workflow->workflow_config['steps'] as $step) {
                    if (isset($step['department_name'])) {
                        $offices[] = $step['department_name'];
                    }
                }
                if (count($offices) > 0) {
                    $officesInvolved = implode(', ', array_unique($offices));
                }
            }
            $table->addCell(2000, $cellStyle)->addText($officesInvolved, $textStyle);

            $table->addCell(1400, $cellStyle)->addText($transaction->assignStaff?->full_name ?? 'N/A', $textStyle);

            // Created At
            $createdAt = 'N/A';
            if ($transaction->created_at) {
                $createdAt = $transaction->created_at->format('M d, Y H:i');
            }
            $table->addCell(1300, $cellStyle)->addText($createdAt, $textStyle);

            // Completed At
            $completedAt = 'N/A';
            if ($transaction->completed_at) {
                $completedAt = $transaction->completed_at->format('M d, Y H:i');
            }
            $table->addCell(1300, $cellStyle)->addText($completedAt, $textStyle);
        }

        return $phpWord;
    }
}

