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
        Schema::table('transaction_reviewers', function (Blueprint $table) {
            DB::statement("ALTER TABLE transaction_reviewers MODIFY return_source ENUM('from_originator', 'from_completed_workflow') NULL");
        });
    }
};
