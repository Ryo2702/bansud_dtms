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

            // Add overall processing status
            $table->enum('overall_processing_status', ['on_time', 'overdue'])->default('on_time');
            $table->integer('total_processing_minutes')->default(0); // Sum of all actual processing times
            $table->integer('steps_beyond_processing')->default(0); // Count of beyond_processing steps
            $table->integer('steps_overdue')->default(0); // Count of overdue steps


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

            $table->timestamps();

            $table->foreign('workflow_id')->references('id')->on('workflows')->cascadeOnDelete();
            $table->index(['department_id', 'transaction_status']);
            $table->index('submitted_at');
            $table->index(['workflow_id', 'transaction_status']); // For workflow reports
            $table->index(['overall_processing_status']); // For performance dashboards
            $table->index(['level_of_urgency', 'submitted_at']); // For priority sorting
            $table->index(['origin_department_id', 'department_id']); // For routing reports
        });

        Schema::create('transaction_reviewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->onDelete('cascade');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->foreignId('department_id')->constrained('departments');
            $table->foreignId('requested_by')->required()->constrained('users');
            $table->enum('status', ['pending', 're_submit', 'return_to_orginator', 'approved', 'cancelled', 'skipped', 'returned', 'return_to_skipped_step'])->default('pending');
            $table->enum('approve_type', [
                'review',
                'validate',
                'approve',
                'certify',
                'return_revision',
                'resubmit',
            ])->nullable();

            $table->text('remarks')->nullable();
            $table->timestamp('due_date');
            $table->timestamp('reviewed_at')->nullable();

            // Receiving tracking
            $table->enum('received_status', ['pending', 'received', 'not_received'])->default('pending');
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->foreignId('received_by_staff_id')->nullable()->constrained('assign_staff')->nullOnDelete();
            $table->timestamp('received_at')->nullable();

            // Processing time tracking
            $table->timestamp('started_processing_at')->nullable(); // When reviewer actually started working
            $table->timestamp('action_taken_at')->nullable(); // When approve/return action was taken
            $table->integer('expected_processing_minutes')->default(30); // Expected time to process (from workflow config)
            $table->integer('actual_processing_minutes')->nullable(); // Calculated: action_taken_at - started_processing_at
            $table->enum('processing_time_status', ['on_time', 'beyond_processing', 'overdue'])->nullable();

            // Track original start time (never reset)
            $table->timestamp('original_started_processing_at')->nullable(); // First time reviewer started
            $table->integer('accumulated_processing_minutes')->default(0); // Time spent before any returns
            $table->boolean('has_been_returned')->default(false); // Track if this step was returned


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

            // Return after skip tracking
            $table->boolean('returned_after_skip')->default(false);
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_to_reviewer_id')->nullable()->constrained('transaction_reviewers');
            $table->integer('returned_to_step')->nullable();
            $table->enum('return_source', [
                        'from_next_step',         // Returned from the next step after skip
                        'from_later_step',        // Returned from a later step (not immediate next)
                        'from_originator',        // Returned from originating department
                        'from_completed_workflow' // NEW: Returned after workflow completion
            ])->nullable();


            // Return tracking
            $table->foreignId('return_approved_by')->nullable()->constrained('users');
            $table->text('return_reason')->nullable();
            $table->enum('return_type', [
                'return_to_previous',      // Return to immediate previous step
                'return_to_specific_step', // Return to any previous step
                'return_to_originator',     // Return to originating department
                'return_to_skipped_step'     // Return to a step that was previously skipped
            ])->nullable();


            // Track if origin/originator requested return to skipped step
            $table->boolean('is_post_completion_return')->default(false);
            $table->foreignId('post_completion_requested_by')->nullable()->constrained('users'); // Origin user who requested
            $table->timestamp('post_completion_requested_at')->nullable();
            $table->text('post_completion_reason')->nullable();

            // Processing time pause tracking for returns
            $table->boolean('is_processing_paused')->default(false);
            $table->timestamp('processing_paused_at')->nullable();
            $table->timestamp('processing_resumed_at')->nullable();
            $table->integer('total_paused_minutes')->default(0); // Total time paused across all returns
            $table->integer('pause_count')->default(0); // Number of times processing was paused
            $table->json('pause_history')->nullable();

            // Overdue tracking
            $table->boolean('is_overdue')->default(false);
            $table->timestamp('overdue_at')->nullable();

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

            $table->index(['transaction_id', 'status']);
            $table->index(['is_overdue', 'status']);
            $table->index('due_date');
            $table->index('received_status');
            $table->index('processing_time_status');
            $table->index('was_skipped');
            $table->index('skip_category');
            $table->index('returned_after_skip');
            $table->index('returned_to_step');
            $table->index('return_type');
            $table->index('is_processing_paused');

            $table->index(['reviewer_id', 'status', 'due_date']); // For "My Tasks"
            $table->index(['department_id', 'processing_time_status']); // For department reports
            $table->index(['received_status', 'received_at']); // For receiving tracking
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
