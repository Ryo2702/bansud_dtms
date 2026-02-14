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
        Schema::create('custom_non_working_days', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique()->comment('Specific date marked as non-working day');
            $table->string('description')->nullable()->comment('Reason for non-working day (holiday, event, etc.)');
            $table->timestamps();
            
            $table->index('date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_non_working_days');
    }
};
