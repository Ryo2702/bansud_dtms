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
        Schema::create('transaction_resubmissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->onDelete('cascade');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->foreignId('department_id')->constrained('departments');
            $table->foreignId('transaction_reviewer_id')->constrained('transaction_reviewers')->onDelete('cascade');
            
            $table->enum('resubmission_category', [
                'documents_completed',
                'information_corrected',
                'signatures_completed',
                'compliance_resolved',
                'budget_addressed',
                'policy_adhered',
                'technical_fixed',
                'other'
            ]);
            
            $table->text('remarks')->nullable();
            $table->integer('revision_number')->default(1);
            $table->timestamps();
            
            $table->index(['transaction_id', 'reviewer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_resubmissions');
    }
};
