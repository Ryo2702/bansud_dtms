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
        // Drop the existing notifications table completely
        Schema::dropIfExists('notifications');
        
        // Recreate with the correct structure
        Schema::create('notifications', function (Blueprint $table) {
            $table->id(); // Auto-incrementing integer primary key
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('transaction_status')->nullable();
            $table->string('type'); // received, rejected, approved, completed, etc.
            $table->enum('priority', ['highly_urgent', 'urgent', 'normal'])->default('normal');
            $table->string('action_type')->nullable(); // e.g., 'received', 'rejected', 'cancelled'
            $table->unsignedBigInteger('actor_id')->nullable(); // Who performed the action
            $table->string('actor_department')->nullable();
            $table->string('title');
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
            
            // Add foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('transaction_id')->references('id')->on('transactions')->onDelete('cascade');
            $table->foreign('actor_id')->references('id')->on('users')->onDelete('set null');
            
            // Add indexes for performance
            $table->index(['user_id', 'is_read']);
            $table->index(['transaction_id']);
            $table->index(['type']);
            $table->index(['priority']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
