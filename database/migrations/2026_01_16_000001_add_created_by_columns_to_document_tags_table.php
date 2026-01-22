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
        Schema::table('document_tags', function (Blueprint $table) {
            $table->boolean('created_by_head')->default(false);
            $table->boolean('created_by_admin')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_tags', function (Blueprint $table) {
            $table->dropColumn(['created_by_head', 'created_by_admin']);
        });
    }
};
