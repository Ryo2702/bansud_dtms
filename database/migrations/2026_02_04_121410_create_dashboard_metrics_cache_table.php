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
       Schema::create('dashboard_metrics_cache', function (Blueprint $table) {
            $table->id();
            $table->string('metric_key')->index(); // 'total_transactions', 'dept_123_avg_time', etc.
            $table->string('scope')->nullable()->index(); // 'global', 'department', 'reviewer', 'workflow'
            $table->unsignedBigInteger('scope_id')->nullable()->index(); // department_id, user_id, workflow_id
            $table->string('period')->default('current')->index(); // 'current', 'today', 'this_week', 'this_month'
            $table->json('metric_value'); // Store the actual data
            $table->json('metadata')->nullable(); // Extra info: trend_direction, change_percentage, etc.
            $table->timestamp('calculated_at')->nullable(); // When was this calculated
            $table->timestamp('expires_at')->nullable()->index(); // When does this expire
            $table->timestamps();

            $table->unique(['metric_key', 'scope', 'scope_id', 'period']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dashboard_metrics_cache');
    }
};
