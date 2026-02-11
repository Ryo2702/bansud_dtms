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
        Schema::create('time_control_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('action', ['set', 'clear', 'advance', 'quick_set'])->default('set');
            $table->timestamp('previous_time')->nullable();
            $table->timestamp('new_time')->nullable();
            $table->string('preset_used')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('action');
            $table->index('created_at');
        });

      Schema::create('grace_period_configs', function (Blueprint $table) {
            $table->id();
            $table->string('workflow_id'); // Link to workflow
            $table->foreignId('from_department_id')->constrained('departments');
            $table->foreignId('to_department_id')->constrained('departments');
            $table->integer('workflow_step')->nullable(); // Specific step number
            $table->integer('grace_period_minutes')->default(60); // Default 1 hour
            $table->integer('process_time_minutes')->default(30); // Process time after receive
            $table->boolean('is_active')->default(true);
            $table->timestamps();

           $table->foreign('workflow_id')->references('id')->on('workflows')->cascadeOnDelete();
            // Custom short index name to avoid MySQL's 64 character limit
            $table->index(['workflow_id', 'from_department_id', 'to_department_id'], 'idx_grace_workflow_depts');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('time_control_logs');
        Schema::dropIfExists('grace_period_configs');

    }
};
