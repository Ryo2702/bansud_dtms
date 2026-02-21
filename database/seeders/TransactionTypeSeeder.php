<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $transactionTypes = [
            'Purchase Request',
            'Disbursement Voucher',
            'Travel Order',
            'Obligation Request and Status',
            'Payroll Preparation/Processing',
            'Job Order / Contract of Service',
            'Purchase Order',
            'Inspection and Acceptance Report',
            'Property Acknowledgement Receipt',
            'Liquidation Report',
            'Infrastructure Project Processing',
            'Leave Application',
            'Voucher for Utilities and Services',
            'Memorandum / Office Order',
            'Annual Procurement Plan Update',
            'Terminal Leave Benefits'
        ];

        $timestamp = now();

        $data = collect($transactionTypes)->map(function ($name) use ($timestamp) {
            return [
                'name' => $name,
                'slug' => Str::slug($name),
                'is_active' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        })->toArray();

        DB::table('transaction_types')->insert($data);
    }
}
