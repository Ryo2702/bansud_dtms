<?php

namespace App\Services\Transaction;

use App\Models\Transaction;
use Illuminate\Support\Facades\Log;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

class TransactionPrintService
{
    public function printReceipt(Transaction $transaction)
    {
        try {
            // Try to find and connect to printer
            $connector = $this->getPrinterConnector();
            
            if (!$connector) {
                Log::warning('No printer found - skipping print for transaction: ' . $transaction->transaction_code);
                return;
            }

            $printer = new Printer($connector);

            try {
                $printer->initialize();
                $printer->setJustification(Printer::JUSTIFY_CENTER);
                $printer->setEmphasis(true);

                // Header
                $printer->text("TRANSACTION RECEIPT\n");
                $printer->text("====================\n");
                $printer->feed();

                // Transaction details
                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->setTextSize(2, 2); // Make transaction code bigger
                $printer->text("Transaction #: " . $transaction->transaction_code . "\n");
                $printer->setTextSize(1, 1); // Reset to normal size
                $printer->text("Workflow: " . $transaction->workflow->transaction_name . "\n");
                $printer->text("Date: " . $transaction->created_at->format('Y-m-d H:i:s') . "\n");
                
                if ($transaction->originDepartment) {
                    $printer->text("Origin: " . $transaction->originDepartment->name . "\n");
                }
                
                if ($transaction->assignStaff) {
                    $printer->text("Staff: " . $transaction->assignStaff->full_name . "\n");
                }
                
                $printer->feed();

                $printer->feed(2);
                $printer->cut();

            } finally {
                $printer->close();
            }
        } catch (\Exception $e) {
            Log::warning('Transaction printing failed: ' . $e->getMessage());
            // Don't throw - printing is optional
        }
    }

    private function getPrinterConnector()
    {
        $os = strtoupper(substr(PHP_OS, 0, 3));

        if ($os === 'WIN') {
            // Windows
            $printerName = $this->getWindowsPrinter();
            if ($printerName) {
                try {
                    return new WindowsPrintConnector($printerName);
                } catch (\Exception $e) {
                    Log::warning("Failed to connect to Windows printer {$printerName}: " . $e->getMessage());
                    return null;
                }
            }
        } else {
            // Linux
            $printerPath = $this->getLinuxPrinter();
            if ($printerPath) {
                try {
                    return new FilePrintConnector($printerPath);
                } catch (\Exception $e) {
                    Log::warning("Failed to connect to Linux printer {$printerPath}: " . $e->getMessage());
                    return null;
                }
            }
        }

        return null;
    }

    private function getWindowsPrinter(): ?string
    {
        // Try common thermal printer names
        $possiblePrinters = ['POS-80', 'TM-T20', 'TSP100', 'ZDesigner', 'Thermal', 'Receipt'];
        
        exec('wmic printer get name 2>&1', $output);
        
        foreach ($output as $line) {
            $line = trim($line);
            if (empty($line) || $line === 'Name') {
                continue;
            }
            
            // Check if line contains common printer names
            foreach ($possiblePrinters as $printer) {
                if (stripos($line, $printer) !== false) {
                    Log::info("Found Windows printer: {$line}");
                    return $line;
                }
            }
        }

        // If no thermal printer found, try first available printer
        if (isset($output[1]) && trim($output[1]) !== 'Name') {
            $printerName = trim($output[1]);
            if (!empty($printerName)) {
                Log::info("Using first available Windows printer: {$printerName}");
                return $printerName;
            }
        }

        Log::warning('No Windows printer found');
        return null;
    }

    private function getLinuxPrinter(): ?string
    {
        // Scan for USB printers
        $possiblePaths = [
            '/dev/usb/lp0',
            '/dev/usb/lp1',
            '/dev/usb/lp2',
            '/dev/lp0',
            '/dev/lp1',
        ];

        foreach ($possiblePaths as $path) {
            if (file_exists($path) && is_writable($path)) {
                Log::info("Found accessible Linux printer: {$path}");
                return $path;
            }
        }

        // Try to find via ls command
        exec('ls /dev/usb/lp* 2>/dev/null', $devices);
        if (!empty($devices)) {
            foreach ($devices as $device) {
                if (is_writable($device)) {
                    Log::info("Found writable Linux printer: {$device}");
                    return $device;
                }
            }
        }

        // Try standard /dev/lp*
        exec('ls /dev/lp* 2>/dev/null', $devices);
        if (!empty($devices)) {
            foreach ($devices as $device) {
                if (is_writable($device)) {
                    Log::info("Found writable Linux printer: {$device}");
                    return $device;
                }
            }
        }

        Log::warning('No accessible Linux printer found. Check permissions: sudo chmod 666 /dev/usb/lp0');
        return null;
    }
}
