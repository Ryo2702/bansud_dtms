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
            $table->enum('status', ['pending', 're_submit', 'return_to_orginating', 'approved', 'cancelled', 'skipped'])->default('pending');
            $table->enum('action_type', [
                'review',
                'validate',
                'approve',
                'certify',
                'return_revision',
                'resubmit',
                'skip',
            ])->nullable();

            $table->text('remarks')->nullable();
            $table->timestamp('due_date');
            $table->boolean('is_overdue')->default(0);
            $table->timestamp('reviewed_at')->nullable();

            // Receiving tracking
            $table->enum('received_status', ['pending', 'received', 'not_received'])->default('pending');
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->foreignId('received_by_staff_id')->nullable()->constrained('assign_staff')->nullOnDelete();
            $table->timestamp('received_at')->nullable();

            // Processing time tracking
            $table->timestamp('started_processing_at')->nullable(); // When reviewer actually started working
            $table->timestamp('action_taken_at')->nullable(); // When approve/reject action was taken
            $table->integer('expected_processing_minutes')->default(30); // Expected time to process (from workflow config)
            $table->integer('actual_processing_minutes')->nullable(); // Calculated: action_taken_at - started_processing_at
            $table->enum('processing_time_status', ['on_time', 'beyond_processing', 'overdue'])->nullable();

            // Skip tracking with categories
            $table->boolean('was_skipped')->default(false);
            $table->foreignId('skipped_by')->nullable()->constrained('users');
            $table->timestamp('skipped_at')->nullable();
            $table->text('skip_reason')->nullable();
            $table->enum('skip_category', [
                'urgent_priority',           // Urgent transaction, need to expedite
                'reviewer_unavailable',      // Assigned reviewer is unavailable
                'not_applicable',            // Step not applicable for this transaction
                'emergency_bypass',          // Emergency situation requiring bypass
                'delegated_authority',       // Authority delegated to next level
                'technical_issue',           // System/technical issues
                'pre_approved',              // Already pre-approved by management
                'duplicate_review',          // Already reviewed in previous step
                'temporary_skip',            // Will return to this step later
                'other'
            ])->nullable();
            $table->boolean('returned_after_skip')->default(false);
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('return_approved_by')->nullable()->constrained('users');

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
            $table->json('custom_document_attach')->nullable();

            $table->index(['transaction_id', 'status']);
            $table->index(['is_overdue', 'status']);
            $table->index('due_date');
            $table->index('received_status');
            $table->index('processing_time_status');
            $table->index('was_skipped');
            $table->index('skip_category');
        });

        Schema::create('transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions');
            $table->string('from_state');
            $table->string('to_state');
            $table->string('action');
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
