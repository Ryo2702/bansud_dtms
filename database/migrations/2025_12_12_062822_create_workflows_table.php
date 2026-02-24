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
        Schema::create('transaction_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('workflows', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('transaction_type_id')->constrained('transaction_types');
            $table->string('transaction_name_other')->nullable();
            $table->text('description')->nullable();
            $table->enum('classification', ['simple', 'complex', 'highly_technical'])->default('simple');
            $table->json('workflow_config')->nullable();
            $table->json('origin_departments')->nullable();

            // Processing time configuration
            $table->integer('expected_processing_time')->default(30); // Default per step
            $table->integer('beyond_processing_threshold')->default(60); // 1 hour - turns orange
            $table->integer('overdue_threshold')->default(120); // 2 hours - turns red

            // Time calculation method configuration
            $table->enum('time_calculation_method', ['office_days'])->default('office_days');
            $table->time('business_hours_start')->nullable(); // refactor office hours to be per workflow instead of global setting
            $table->time('business_hours_end')->nullable(); // refactor office hours to be per workflow instead of global setting
            $table->json('excluded_dates')->nullable(); // JSON array of dates in Y-m-d format

            // Return configuration
            $table->boolean('allow_return_to_originator')->default(true);
            $table->boolean('allow_return_to_previous')->default(true);
            $table->boolean('allow_return_to_any_previous')->default(false);
            $table->boolean('allow_return_to_specific_step')->default(false);
            $table->boolean('allow_return_to_skipped_step')->default(false);
            $table->integer('max_return_count')->default(3); // Maximum times a step can be returned
            $table->json('return_rules')->nullable(); // Custom return rules per step

            // Skip configuration
            $table->boolean('allow_step_skipping')->default(false);
            $table->json('skippable_steps')->nullable(); // [1, 3, 5]
            $table->json('skip_conditions')->nullable();
            $table->boolean('require_skip_approval')->default(false);
            $table->json('skip_approval_roles')->nullable(); // Roles that can approve skip

            $table->boolean('allow_post_completion_return_to_skipped')->default(true);
            $table->json('post_completion_return_roles')->nullable(); // Roles that can request (e.g., 'originator', 'department_head')

            // Workflow ownership
            $table->boolean('is_custom_workflow')->default(false);
            $table->foreignId('created_by_head_id')->nullable()->constrained('users');

            $table->boolean('status')->default(true);
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
        });

        // Add new table for workflow steps
        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->string('workflow_id');
            $table->integer('step_number'); // 1, 2, 3, etc.
            $table->string('step_name'); // "Budget Review", "Approval", etc.
            $table->foreignId('department_id')->constrained('departments');
            $table->text('description')->nullable();

            // Processing time per step
            $table->integer('expected_processing_minutes')->default(30);
            $table->boolean('is_skippable')->default(false);
            $table->boolean('is_required')->default(true);

            // Return configuration per step
            $table->boolean('can_return_from_here')->default(true);
            $table->json('allowed_return_destinations')->nullable(); // ['previous', 'originator', 'step_1']

               // Allow return to skipped step even after completion
            $table->boolean('allow_return_after_skip')->default(true);
            $table->boolean('allow_return_after_completion')->default(false); // Only for skipped steps


            // Approval configuration
            $table->enum('approval_type', ['review', 'validate', 'approve', 'certify'])->default('review');
            $table->boolean('require_remarks')->default(false);
            $table->json('required_documents')->nullable();

            $table->timestamps();

            $table->foreign('workflow_id')->references('id')->on('workflows')->cascadeOnDelete();
            $table->unique(['workflow_id', 'step_number']);
            $table->index(['workflow_id', 'step_number']);
            $table->index('department_id');
        });


        Schema::create('document_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->index('status');
            $table->index('slug');

            $table->boolean('created_by_admin')->default(false);
        });

        Schema::create('department_document_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments');
            $table->foreignId('document_tag_id')->constrained('document_tags');
            $table->timestamps();

            $table->unique(['department_id', 'document_tag_id']);
        });
        Schema::create('document_tag_workflow', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_tag_id')->constrained('document_tags');
            $table->string('workflow_id');
            $table->boolean('is_required')->default(false);
            $table->timestamps();


            $table->unique(['document_tag_id', 'workflow_id']);
            $table->index('workflow_id');

            $table->foreign('workflow_id')
                ->references('id')
                ->on('workflows')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop pivot first to avoid foreign key issues
        Schema::dropIfExists('department_document_tag');
        Schema::dropIfExists('document_tag_workflow');
        Schema::dropIfExists('document_tags');
        Schema::dropIfExists('workflow_steps');
        Schema::dropIfExists('workflows');
        Schema::dropIfExists('transaction_types');
    }
};
