<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->unique();

            $table->enum('level_of_urgency', ['normal', 'urgent', 'highly_urgent'])->default('normal');

            $table->string('workflow_id');
            $table->foreignId('assign_staff_id')->constrained('assign_staff');
            $table->foreignId('department_id')->constrained('departments');
            $table->foreignId('origin_department_id')->constrained('departments');

            $table->enum('transaction_status', ['draft', 'in_progress', 'completed', 'cancelled', 'overdue'])->default('in_progress');
            $table->enum('receiving_status', ['pending', 'received', 'not_received'])->nullable();

            // Current state: pending_{dept}_review, returned_to_{dept}, completed, cancelled
            $table->string('current_state')->default('pending');
            $table->integer('revision_number')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('requested_by')->nullable()->constrained('users');
            $table->foreignId('requested_by_staff_id')->nullable()->constrained('assign_staff');

            $table->integer('current_workflow_step')->default(1);
            $table->integer('total_workflow_steps')->default(1);
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamp('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('received_at')->nullable();

            $table->json('workflow_history')->nullable();
            $table->json('workflow_snapshot')->nullable();

            // Valid values: Purchase Request (PR), Project Procurement Management Plan (PPMP), Annual Procurement Plan (APP),
            // APP Supplement, Certificate of Availability of Funds (CAF), Request for Quotation (RFQ), Abstract of Quotation,
            // Abstract of Bids, Notice of Award, Purchase Order (PO), Contract Agreement, Approved Contract, Program of Work (POW),
            // Detailed Engineering Design, Approved Budget for the Contract (ABC), Notice to Proceed, Inspection and Acceptance Report (IAR),
            // Delivery Receipt, Sales Invoice, Official Receipt, Disbursement Voucher (DV), Obligation Request and Status (ORS),
            // Payroll Register, Daily Time Record (DTR), Job Order Request, Contract of Service, Personal Data Sheet (PDS),
            // Travel Order, Itinerary of Travel, Liquidation Report, Summary of Expenses, Billing Statement,
            // Property Acknowledgement Receipt (PAR), Stock Card, Progress Billing, Inspection Report, Certificate of Completion,
            // Leave Application Form, Medical Certificate, Leave Ledger, Memorandum, Office Order, Routing Slip, Sanggunian Resolution
            $table->json('custom_document_attach')->nullable();
            $table->timestamps();

            $table->foreign('workflow_id')->references('id')->on('workflows')->cascadeOnDelete();
            $table->index(['department_id', 'transaction_status']);
            $table->index('submitted_at');
        });

        Schema::create('transaction_reviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->onDelete('cascade');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->foreignId('department_id')->constrained('departments');
            $table->foreignId('requested_by')->required()->constrained('users');
            $table->enum('status', ['pending', 're_submit', 'return_to_orginating', 'approved', 'cancelled'])->default('pending');
            $table->enum('action_type', [
                'review',           // Checks correctness without assuming liability
                'validate',         // Confirms compliance with rules, plans, or law
                'approve',          // Exercises legal authority. This is a binding signature
                'certify',          // Attests to a specific fact (funds, delivery, inspection)
                'return_revision',  // Sends document back with findings; keeps it alive
                'resubmit',          // Re-enters the approval path after corrections
            ])->nullable();

            // Add remarks field
            $table->text('remarks')->nullable();
            $table->timestamp('due_date');
            $table->boolean('is_overdue')->default(0);
            $table->timestamp('reviewed_at')->nullable();

            // Receiving tracking
            $table->enum('received_status', ['pending', 'received', 'not_received'])->default('pending');
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->foreignId('received_by_staff_id')->nullable()->constrained('assign_staff')->nullOnDelete();
            $table->timestamp('received_at')->nullable();

            $table->timestamps();

            $table->integer('iteration_number')->default(1);
            $table->text('rejection_reason')->nullable();
                        $table->enum('rejection_reason_category', [
                'incomplete_documents',
                'incorrect_information',
                'missing_signatures',
                'compliance_issues',
                'budget_concerns',
                'policy_violation',
                'technical_errors',
                'other'
            ])->nullable();
            $table->timestamp('resubmission_deadline')->nullable();
            $table->foreignId('previous_reviewer_id')->nullable()->references('id')->on('users');
            // Valid values: Purchase Request (PR), Project Procurement Management Plan (PPMP), Annual Procurement Plan (APP),
            // APP Supplement, Certificate of Availability of Funds (CAF), Request for Quotation (RFQ), Abstract of Quotation,
            // Abstract of Bids, Notice of Award, Purchase Order (PO), Contract Agreement, Approved Contract, Program of Work (POW),
            // Detailed Engineering Design, Approved Budget for the Contract (ABC), Notice to Proceed, Inspection and Acceptance Report (IAR),
            // Delivery Receipt, Sales Invoice, Official Receipt, Disbursement Voucher (DV), Obligation Request and Status (ORS),
            // Payroll Register, Daily Time Record (DTR), Job Order Request, Contract of Service, Personal Data Sheet (PDS),
            // Travel Order, Itinerary of Travel, Liquidation Report, Summary of Expenses, Billing Statement,
            // Property Acknowledgement Receipt (PAR), Stock Card, Progress Billing, Inspection Report, Certificate of Completion,
            // Leave Application Form, Medical Certificate, Leave Ledger, Memorandum, Office Order, Routing Slip, Sanggunian Resolution
            $table->json('custom_document_attach')->nullable();

            $table->index(['transaction_id', 'status']);
            $table->index(['is_overdue', 'status']);
            $table->index('due_date');
            $table->index('received_status');
        });

        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions');
            $table->string('from_state');
            $table->string('to_state');
            $table->string('action'); // approve, reject, resubmit, cancel
            $table->foreignId('action_by')->constrained('users');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_reviewers');
        Schema::dropIfExists('transaction_logs');
        Schema::dropIfExists('transactions');
    }
};
