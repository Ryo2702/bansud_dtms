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
            // Check if rejection_reason column exists and rename it
            if (Schema::hasColumn('transaction_reviewers', 'rejection_reason')) {
                $table->renameColumn('rejection_reason', 'review_return_reason');
            }

            // Check if rejection_reason_category column exists and rename it
            if (Schema::hasColumn('transaction_reviewers', 'rejection_reason_category')) {
                $table->renameColumn('rejection_reason_category', 'review_return_reason_category');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaction_reviewers', function (Blueprint $table) {
            // Reverse the renames
            if (Schema::hasColumn('transaction_reviewers', 'review_return_reason')) {
                $table->renameColumn('review_return_reason', 'rejection_reason');
            }

            if (Schema::hasColumn('transaction_reviewers', 'review_return_reason_category')) {
                $table->renameColumn('review_return_reason_category', 'rejection_reason_category');
            }
        });
    }
};
