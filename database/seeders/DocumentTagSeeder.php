<?php

namespace Database\Seeders;

use App\Models\DocumentTag;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DocumentTagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $documentTags = [
            [
                'name' => 'Purchase Request (PR)',
            ],
            [
                'name' => 'Project Procurement Management Plan (PPMP)',
            ],
            [
                'name' => 'Annual Procurement Plan (APP)',
            ],
            [
                'name' => 'APP Supplement',
            ],
            [
                'name' => 'Certificate of Availability of Funds (CAF)',
            ],
            [
                'name' => 'Request for Quotation (RFQ)',
            ],
            [
                'name' => 'Abstract of Quotation',
            ],
            [
                'name' => 'Abstract of Bids',
            ],
            [
                'name' => 'Notice of Award',
            ],
            [
                'name' => 'Purchase Order (PO)',
            ],
            [
                'name' => 'Contract Agreement',
            ],
            [
                'name' => 'Approved Contract',
            ],
            [
                'name' => 'Program of Work (POW)',
            ],
            [
                'name' => 'Detailed Engineering Design',
            ],
            [
                'name' => 'Approved Budget for the Contract (ABC)',

            ],
            [
                'name' => 'Notice to Proceed',
            ],
            [
                'name' => 'Inspection and Acceptance Report (IAR)',
            ],
            [
                'name' => 'Delivery Receipt',
            ],
            [
                'name' => 'Sales Invoice',
            ],
            [
                'name' => 'Official Receipt',
            ],
            [
                'name' => 'Disbursement Voucher (DV)',
            ],
            [
                'name' => 'Obligation Request and Status (ORS)',
            ],
            [
                'name' => 'Payroll Register',
            ],
            [
                'name' => 'Daily Time Record (DTR)',
            ],
            [
                'name' => 'Job Order Request',
            ],
            [
                'name' => 'Contract of Service',
            ],
            [
                'name' => 'Personal Data Sheet (PDS)',
            ],
            [
                'name' => 'Travel Order',
            ],
            [
                'name' => 'Itinerary of Travel',
            ],
            [
                'name' => 'Liquidation Report',
            ],
            [
                'name' => 'Summary of Expenses',
            ],
            [
                'name' => 'Billing Statement',
            ],
            [
                'name' => 'Property Acknowledgement Receipt (PAR)',
            ],
            [
                'name' => 'Stock Card',
            ],
            [
                'name' => 'Progress Billing',
            ],
            [
                'name' => 'Inspection Report',
            ],
            [
                'name' => 'Certificate of Completion',
            ],
            [
                'name' => 'Leave Application Form',
            ],
            [
                'name' => 'Medical Certificate',
            ],
            [
                'name' => 'Leave Ledger',
         ],
            [
                'name' => 'Memorandum',
            ],
            [
                'name' => 'Office Order',
            ],
            [
                'name' => 'Routing Slip',
            ],
            [
                'name' => 'Sanggunian Resolution',
            ],
            [
                'name' => 'Approved Itinerary of Travel'
            ]
        ];

        foreach ($documentTags as $tag) {
            DocumentTag::updateOrCreate(
                ['slug' => Str::slug($tag['name'])],
                [
                    'name' => $tag['name'],
                    'slug' => Str::slug($tag['name']),
                    'status' => true,
                    'created_by_admin' => true,
                    'created_by_head' => false,
                ]
            );
        }

        $this->command->info('Document tags seeded successfully!');
    }
}
