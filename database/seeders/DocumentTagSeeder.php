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
            ['name' => 'Technical Specifications / Terms of Reference (TOR)'],
            ['name' => 'Cost Estimates / Market Study'],
            ['name' => 'Justification / Request Memorandum'],
            ['name' => 'Department Head Approval / Endorsement'],

            // === PLANNING DOCUMENTS ===
            ['name' => 'Project Procurement Management Plan (PPMP)'],
            ['name' => 'Annual Procurement Plan (APP)'],
            ['name' => 'APP Supplement'],
            ['name' => 'Approved Budget for the Contract (ABC)'],

            // === BUDGET & ACCOUNTING ===
            ['name' => 'Certificate of Availability of Funds (CAF)'],
            ['name' => 'Budget Utilization Request (BURS)'],
            ['name' => 'Obligation Request and Status (ORS)'],
            ['name' => 'Pre-Audit Certification'],

            // === BAC / PROCUREMENT ===
            ['name' => 'Request for Procurement Processing'],
            ['name' => 'Request for Quotation (RFQ)'],
            ['name' => 'Abstract of Quotation'],
            ['name' => 'Abstract of Bids'],
            ['name' => 'Notice of Award'],

            // === CONTRACT & PO ===
            ['name' => 'Purchase Order (PO)'],
            ['name' => 'Contract Agreement'],
            ['name' => 'Approved Contract'],
            ['name' => 'Notice to Proceed'],

            // === IMPLEMENTATION & DELIVERY ===
            ['name' => 'Program of Work (POW)'],
            ['name' => 'Detailed Engineering Design'],
            ['name' => 'Inspection and Acceptance Report (IAR)'],
            ['name' => 'Inspection Report'],
            ['name' => 'Delivery Receipt'],
            ['name' => 'Sales Invoice'],
            ['name' => 'Official Receipt'],
            ['name' => 'Progress Billing'],
            ['name' => 'Certificate of Completion'],

            // === PAYMENT ===
            ['name' => 'Disbursement Voucher (DV)'],
            ['name' => 'Billing Statement'],
            ['name' => 'Summary of Expenses'],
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
            ['name' => 'Routing Slip'],
            ['name' => 'Sanggunian Resolution'],

            ['name' => 'Approve DTR'],
            ['name' => 'DTR'],
            ['name' => 'Vouchers'],
            ['name' => 'SALN'],
            ['name' => 'NOSA'],
            ['name' => 'Photocopy of appointment'],
            ['name' => 'Leave Cards'],
            ['name' => 'Clearance'],
            ['name' => 'Certificate of No Pending Administrative'],
            ['name' => 'GSIS Clearance'],
            ['name' => 'Service Record'],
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
