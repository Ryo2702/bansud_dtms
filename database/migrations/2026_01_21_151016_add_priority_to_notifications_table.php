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
        Schema::table('notifications', function (Blueprint $table) {
            $table->enum('priority', ['highly_urgent', 'urgent', 'normal'])->default('normal')->after('type');
            $table->string('action_type')->nullable()->after('priority'); // e.g., 'received', 'rejected', 'cancelled'
            $table->unsignedBigInteger('actor_id')->nullable()->after('action_type'); // Who performed the action
            $table->string('actor_department')->nullable()->after('actor_id');
            
            $table->foreign('actor_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['actor_id']);
            $table->dropColumn(['priority', 'action_type', 'actor_id', 'actor_department']);
        });
    }
};
