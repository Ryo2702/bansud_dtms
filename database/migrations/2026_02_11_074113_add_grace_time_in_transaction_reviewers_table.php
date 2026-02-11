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
        Schema::table('transaction_reviewers', function (Blueprint $table) {
            // Grace period tracking
            $table->timestamp('forwarded_at')->nullable()->after('reviewed_at');
            $table->timestamp('grace_period_ends_at')->nullable()->after('forwarded_at');
            $table->integer('grace_period_minutes')->nullable()->after('grace_period_ends_at');
            $table->boolean('auto_received')->default(false)->after('grace_period_minutes');
            $table->timestamp('auto_received_at')->nullable()->after('auto_received');

            // Indexes for grace period queries
            $table->index('grace_period_ends_at');
            $table->index(['auto_received', 'grace_period_ends_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::table('transaction_reviewers', function (Blueprint $table) {
            $table->dropIndex(['auto_received', 'grace_period_ends_at']);
            $table->dropIndex(['grace_period_ends_at']);
            $table->dropColumn([
                'forwarded_at',
                'grace_period_ends_at',
                'grace_period_minutes',
                'auto_received',
                'auto_received_at'
            ]);
        });
    }
};
