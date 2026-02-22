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
        Schema::table('transaction_resubmissions', function (Blueprint $table) {
            $table->string('previous_step')->nullable()->after('transaction_reviewer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaction_resubmissions', function (Blueprint $table) {
            $table->dropColumn('previous_step');
        });
    }
};
