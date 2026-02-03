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
            $table->string('transaction_type_id')->constrained('transaction_types');
            $table->string('transaction_name_other')->nullable();
            $table->text('description')->nullable();
            $table->enum('difficulty', ['simple', 'complex', 'highly_technical'])->default('simple');
            $table->json('workflow_config')->nullable();
            $table->json('origin_departments')->nullable();

            $table->integer('expected_processing_time')->default(30); // Default 30 minutes
            $table->integer('beyond_processing_threshold')->default(60); // 1 hour - turns orange
            $table->integer('overdue_threshold')->default(120); // 2 hours - turns red

            // Workflow customization
            $table->boolean('allow_step_skipping')->default(false); // Allow skipping steps
            $table->boolean('is_custom_workflow')->default(false); // Created by department head
            $table->foreignId('created_by_head_id')->nullable()->constrained('users'); // Which head created this
            $table->json('skippable_steps')->nullable(); // Which steps can be skipped [1, 3, 5]
            $table->json('skip_conditions')->nullable(); // Conditions for skipping

            $table->boolean('status')->default(true);
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
        });


        Schema::create('document_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('status')->default(true);
            $table->timestamps();

            $table->index('status');
            $table->index('slug');

            $table->boolean('created_by_head')->default(false);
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
        Schema::dropIfExists('workflows');
        Schema::dropIfExists('transaction_types');
    }
};
