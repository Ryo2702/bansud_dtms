<?php

namespace App\Services\Reports;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Font;

class WordExportHeaderFooterService
{
    /**
     * Add header to the document section
     *
     * @param Section $section
     * @param string $departmentName
     * @param string|null $logoPath
     * @return void
     */
    public function addHeader(Section $section, string $departmentName, ?string $logoPath = null): void
    {
        $header = $section->addHeader();

        // Create a table for logo and text alignment
        $table = $header->addTable([
            'borderSize' => 0,
            'width' => 100 * 50,
            'unit' => 'pct',
            'cellMargin' => 80,
        ]);

        $table->addRow(900);

        // Logo cell (left side)
        $logoCell = $table->addCell(1500, ['valign' => 'center']);
        if ($logoPath && file_exists($logoPath)) {
            $logoCell->addImage($logoPath, [
                'width' => 70,
                'height' => 70,
                'alignment' => Jc::CENTER,
            ]);
        }

        // Text cell (center/right side)
        $textCell = $table->addCell(8500, ['valign' => 'center']);

        // Republic of the Philippines (14pt, Tahoma)
        $textCell->addText(
            'Republic of the Philippines',
            ['name' => 'Tahoma', 'size' => 14, 'bold' => false],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
        );

        // Province of Oriental Mindoro (14pt, Tahoma)
        $textCell->addText(
            'Province of Oriental Mindoro',
            ['name' => 'Tahoma', 'size' => 14, 'bold' => false],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
        );

        // MUNICIPALITY OF BANSUD (18pt, Tahoma, Bold)
        $textCell->addText(
            'MUNICIPALITY OF BANSUD',
            ['name' => 'Tahoma', 'size' => 18, 'bold' => true],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 100]
        );

        // Department Name in blue box (18pt, Times New Roman, Bold, white text on blue background)
        $textRun = $textCell->addTextRun(['alignment' => Jc::CENTER]);
        $textRun->addText(
            ' ' . strtoupper($departmentName) . ' ',
            [
                'name' => 'Times New Roman',
                'size' => 14,
                'bold' => true,
                'color' => 'FFFFFF',
                'bgColor' => '0070C0',
            ]
        );
    }

    /**
     * Add signatory to the document section
     *
     * @param Section $section
     * @param string $headName
     * @param string $position
     * @return void
     */
    public function addSignatory(Section $section, string $headName, string $position = 'Department Head'): void
    {
        // Add spacing
        $section->addTextBreak(2);

        // Create table for signatory alignment (right side)
        $table = $section->addTable([
            'borderSize' => 0,
            'width' => 100 * 50,
            'unit' => 'pct',
        ]);

        $table->addRow();
        $table->addCell(5000); // Empty left cell for spacing

        $signatoryCell = $table->addCell(5000);

        // Prepared by
        $signatoryCell->addText(
            'Prepared by:',
            ['name' => 'Tahoma', 'size' => 11],
            ['alignment' => Jc::LEFT]
        );

        $signatoryCell->addTextBreak(2); // Space for signature

        // Head name (uppercase, with underline)
        $signatoryCell->addText(
            strtoupper($headName),
            ['name' => 'Tahoma', 'size' => 12, 'bold' => true, 'underline' => 'single'],
            ['alignment' => Jc::CENTER]
        );

        // Position
        $signatoryCell->addText(
            $position,
            ['name' => 'Tahoma', 'size' => 10],
            ['alignment' => Jc::CENTER]
        );
    }

    /**
     * Add footer to the document section
     *
     * @param Section $section
     * @return void
     */
    public function addFooter(Section $section): void
    {
        $footer = $section->addFooter();

        // Add separator line
        $footer->addText(
            str_repeat('_', 120),
            ['name' => 'Calibri', 'size' => 8],
            ['alignment' => Jc::CENTER]
        );

        // Municipal Government Center address (8pt, Bold, Calibri)
        $footer->addText(
            'Municipal Government Center, Poblacion, Bansud, Oriental Mindoro 5210',
            ['name' => 'Calibri', 'size' => 8, 'bold' => true],
            ['alignment' => Jc::CENTER]
        );

        // Contact information (8pt, Bold, Calibri)
        $footer->addText(
            'Landline (043) 738-2904 * Mobile Number: 09655521128 * Email Address: mayorsofficebansud@gmail.com',
            ['name' => 'Calibri', 'size' => 8, 'bold' => true],
            ['alignment' => Jc::CENTER]
        );

        $footer->addTextBreak(1);

        // Tagline (12pt, Script MT Bold)
        $footer->addText(
            '"Ang Gusto Natin Simple lang, Malinis, Mapayapa at Maunlad na Bayan ng Bansud"',
            ['name' => 'Script MT Bold', 'size' => 12, 'bold' => true],
            ['alignment' => Jc::CENTER]
        );
    }
}
