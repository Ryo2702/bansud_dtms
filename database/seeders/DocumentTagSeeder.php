<?php

namespace Database\Seeders;

use App\Models\DocumentTag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DocumentTagSeeder extends Seeder
{
    public function run(): void
    {
        $documentTags = [
            // === PURCHASE REQUEST CORE ===
            ['name' => 'Purchase Request (PR)'],

            // === PLANNING DOCUMENTS ===
            ['name' => 'Annual Procurement Plan (APP)'],

            // === BUDGET & ACCOUNTING ===
            ['name' => 'Certificate of Availability of Funds (CAF)'],
            ['name' => 'Budget Utilization Request (BURS)'],
            ['name' => 'Obligation Request and Status (ORS)'],

            // === BAC / PROCUREMENT ===
            ['name' => 'Request for Procurement Processing'],
            ['name' => 'Request for Quotation (RFQ)'],
            ['name' => 'Abstract of Quotation'],
            ['name' => 'Abstract of Bids'],
            ['name' => 'Notice of Award'],

            // === CONTRACT & PO ===
            ['name' => 'Purchase Order (PO)'],
            ['name' => 'Contract Agreement'],
            ['name' => 'Notice to Proceed'],

            // === IMPLEMENTATION & DELIVERY ===
            ['name' => 'Inspection and Acceptance Report (IAR)'],
            ['name' => 'Inspection Report'],
            ['name' => 'Delivery Receipt'],

            // === PAYMENT ===
            ['name' => 'Disbursement Voucher (DV)'],
            ['name' => 'Liquidation Report'],

            // === PROPERTY & INVENTORY ===
            ['name' => 'Property Acknowledgement Receipt (PAR)'],
            ['name' => 'Stock Card'],

            // === HR & ADMIN ===
            ['name' => 'Payroll Register'],
            ['name' => 'Daily Time Record (DTR)'],
            ['name' => 'Job Order Request'],
            ['name' => 'Contract of Service'],
            ['name' => 'Personal Data Sheet (PDS)'],
            ['name' => 'Leave Application Form'],
            ['name' => 'Medical Certificate'],
            ['name' => 'Leave Ledger'],

            // === TRAVEL ===
            ['name' => 'Travel Order'],
            ['name' => 'Itinerary of Travel'],
            ['name' => 'Approved Itinerary of Travel'],

            // === GENERAL ADMIN ===
            ['name' => 'Memorandum'],
            ['name' => 'Office Order'],
            ['name' => 'Approve DTR'],
            ['name' => 'Vouchers'],
            ['name' => 'Photocopy of appointment'],
            ['name' => 'Clearance'],
            ['name' => 'Accomplishment Report'],
            ['name' => 'Logbook/Biometric Records'],
            ['name' => 'Approved Payroll']
        ];

        foreach ($documentTags as $tag) {
            DocumentTag::updateOrCreate(
                ['slug' => Str::slug($tag['name'])],
                [
                    'name' => $tag['name'],
                    'slug' => Str::slug($tag['name']),
                    'status' => true,
                    'created_by_admin' => true,
                ]
            );
        }

        $this->command->info('Document tags seeded successfully!');
    }
}
