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
            DB::statement("ALTER TABLE transaction_reviewers MODIFY return_source ENUM('from_originator', 'from_completed_workflow', 'from_next_step', 'from_later_step') NULL");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Nullify values that won't exist in the reduced ENUM before modifying the column
        DB::table('transaction_reviewers')
            ->whereIn('return_source', ['from_next_step', 'from_later_step'])
            ->update(['return_source' => null]);

        Schema::table('transaction_reviewers', function (Blueprint $table) {
            DB::statement("ALTER TABLE transaction_reviewers MODIFY return_source ENUM('from_originator', 'from_completed_workflow') NULL");
        });
    }
};
