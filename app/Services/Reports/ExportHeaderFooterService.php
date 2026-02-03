<?php

namespace App\Services\Reports;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class ExportHeaderFooterService
{
    /**
     * Add header to the worksheet
     *
     * @param Worksheet $sheet
     * @param string $departmentName
     * @param string|null $logoPath
     * @param int $startColumn (default: 1 = Column A)
     * @param int $endColumn (default: 8 = Column H)
     * @return int The last row number used by the header
     */
    public function addHeader(Worksheet $sheet, string $departmentName, ?string $logoPath = null, int $startColumn = 1, int $endColumn = 8): int
    {
        $currentRow = 1;

        // Add logo if provided
        if ($logoPath && file_exists($logoPath)) {
            $drawing = new Drawing();
            $drawing->setName('Logo');
            $drawing->setDescription('Department Logo');
            $drawing->setPath($logoPath);
            $drawing->setCoordinates('A1'); // Position at A1
            $drawing->setHeight(80); // Set height to 80 pixels (approximately 1x1)
            $drawing->setOffsetX(10);
            $drawing->setOffsetY(10);
            $drawing->setWorksheet($sheet);
        }

        // Republic of the Philippines (14pt, Tahoma)
        $sheet->setCellValue('B1', 'Republic of the Philippines');
        $sheet->mergeCells('B1:H1');
        $this->styleHeaderText($sheet, 'B1', 14, 'Tahoma', true, Alignment::HORIZONTAL_CENTER);

        // Province of Oriental Mindoro (14pt, Tahoma)
        $currentRow++;
        $sheet->setCellValue("B{$currentRow}", 'Province of Oriental Mindoro');
        $sheet->mergeCells("B{$currentRow}:H{$currentRow}");
        $this->styleHeaderText($sheet, "B{$currentRow}", 14, 'Tahoma', false, Alignment::HORIZONTAL_CENTER);

        // MUNICIPALITY OF BANSUD (18pt, Tahoma, Bold)
        $currentRow++;
        $sheet->setCellValue("B{$currentRow}", 'MUNICIPALITY OF BANSUD');
        $sheet->mergeCells("B{$currentRow}:H{$currentRow}");
        $this->styleHeaderText($sheet, "B{$currentRow}", 18, 'Tahoma', true, Alignment::HORIZONTAL_CENTER);

        // Department Name (18pt, Times New Roman, Bold, with border)
        $currentRow++;
        $sheet->setCellValue("B{$currentRow}", strtoupper($departmentName));
        $sheet->mergeCells("B{$currentRow}:H{$currentRow}");
        $this->styleHeaderText($sheet, "B{$currentRow}", 18, 'Times New Roman', true, Alignment::HORIZONTAL_CENTER);

        // Add border to department name
        $sheet->getStyle("B{$currentRow}:H{$currentRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // Add spacing after header
        $currentRow += 2;

        return $currentRow;
    }

    /**
     * Add signatory section to the worksheet
     *
     * @param Worksheet $sheet
     * @param int $startRow
     * @param string $headName
     * @param string $position
     * @param int $startColumn
     * @param int $endColumn
     * @return int The last row number used
     */
    public function addSignatory(Worksheet $sheet, int $startRow, string $headName, string $position = 'Department Head', int $startColumn = 1, int $endColumn = 8): int
    {
        $currentRow = $startRow;

        // Add spacing before signatory
        $currentRow += 2;

        // Prepared by / Reviewed by text
        $sheet->setCellValue("F{$currentRow}", 'Prepared by:');
        $this->styleBodyText($sheet, "F{$currentRow}", 11, 'Tahoma', false);

        $currentRow += 3; // Space for signature

        // Head name (uppercase)
        $sheet->setCellValue("F{$currentRow}", strtoupper($headName));
        $sheet->mergeCells("F{$currentRow}:H{$currentRow}");
        $this->styleBodyText($sheet, "F{$currentRow}", 12, 'Tahoma', true, Alignment::HORIZONTAL_CENTER);

        // Underline for signature
        $sheet->getStyle("F{$currentRow}:H{$currentRow}")->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);

        // Position
        $currentRow++;
        $sheet->setCellValue("F{$currentRow}", $position);
        $sheet->mergeCells("F{$currentRow}:H{$currentRow}");
        $this->styleBodyText($sheet, "F{$currentRow}", 10, 'Tahoma', false, Alignment::HORIZONTAL_CENTER);

        $currentRow += 2;

        return $currentRow;
    }

    /**
     * Add footer to the worksheet
     *
     * @param Worksheet $sheet
     * @param int $startRow
     * @param int $startColumn
     * @param int $endColumn
     * @return int The last row number used
     */
    public function addFooter(Worksheet $sheet, int $startRow, int $startColumn = 1, int $endColumn = 8): int
    {
        $currentRow = $startRow;

        // Add spacing before footer
        $currentRow += 2;

        // Print line (separator)
        $startCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColumn);
        $endCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($endColumn);

        $sheet->getStyle("{$startCol}{$currentRow}:{$endCol}{$currentRow}")
            ->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);

        $currentRow++;

        // Municipal Government Center address (8pt, Bold, Calibri)
        $addressLine1 = 'Municipal Government Center, Poblacion, Bansud, Oriental Mindoro 5210';
        $sheet->setCellValue("A{$currentRow}", $addressLine1);
        $sheet->mergeCells("A{$currentRow}:{$endCol}{$currentRow}");
        $this->styleFooterText($sheet, "A{$currentRow}", 8, 'Calibri', true, Alignment::HORIZONTAL_CENTER);

        $currentRow++;

        // Contact information (8pt, Bold, Calibri)
        $contactLine = 'Landline (043) 738-2904 * Mobile Number: 09655521128 * Email Address: mayorsofficebansud@gmail.com';
        $sheet->setCellValue("A{$currentRow}", $contactLine);
        $sheet->mergeCells("A{$currentRow}:{$endCol}{$currentRow}");
        $this->styleFooterText($sheet, "A{$currentRow}", 8, 'Calibri', true, Alignment::HORIZONTAL_CENTER);

        $currentRow += 2;

        // Tagline (12pt, Script MT Bold)
        $tagline = '"Ang Gusto Natin Simple lang, Malinis, Mapayapa at Maunlad na Bayan ng Bansud"';
        $sheet->setCellValue("A{$currentRow}", $tagline);
        $sheet->mergeCells("A{$currentRow}:{$endCol}{$currentRow}");
        $this->styleFooterText($sheet, "A{$currentRow}", 12, 'Script MT Bold', true, Alignment::HORIZONTAL_CENTER);

        return $currentRow;
    }

    /**
     * Style header text helper
     */
    private function styleHeaderText(Worksheet $sheet, string $cell, int $fontSize, string $fontName, bool $bold = false, string $alignment = Alignment::HORIZONTAL_LEFT): void
    {
        $sheet->getStyle($cell)->applyFromArray([
            'font' => [
                'name' => $fontName,
                'size' => $fontSize,
                'bold' => $bold,
            ],
            'alignment' => [
                'horizontal' => $alignment,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    /**
     * Style body text helper
     */
    private function styleBodyText(Worksheet $sheet, string $cell, int $fontSize, string $fontName, bool $bold = false, string $alignment = Alignment::HORIZONTAL_LEFT): void
    {
        $sheet->getStyle($cell)->applyFromArray([
            'font' => [
                'name' => $fontName,
                'size' => $fontSize,
                'bold' => $bold,
            ],
            'alignment' => [
                'horizontal' => $alignment,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    /**
     * Style footer text helper
     */
    private function styleFooterText(Worksheet $sheet, string $cell, int $fontSize, string $fontName, bool $bold = false, string $alignment = Alignment::HORIZONTAL_CENTER): void
    {
        $sheet->getStyle($cell)->applyFromArray([
            'font' => [
                'name' => $fontName,
                'size' => $fontSize,
                'bold' => $bold,
            ],
            'alignment' => [
                'horizontal' => $alignment,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    /**
     * Set row height
     */
    public function setRowHeight(Worksheet $sheet, int $row, float $height): void
    {
        $sheet->getRowDimension($row)->setRowHeight($height);
    }
}
