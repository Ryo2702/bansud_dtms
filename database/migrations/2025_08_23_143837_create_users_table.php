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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->timestamp('token_expires_at')->nullable();
            $table->boolean('is_account_setup')->default(false);
            $table->string('password');
            $table->string('avatar')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->enum('type', ['Head', 'Admin'])->default('Head');
            $table->timestamp('last_activity')->nullable();
            $table->boolean('status')->default(1);
            $table->rememberToken();
            $table->timestamps();


            $table->index('verification_token');
            $table->index(['email_verified_at', 'is_account_setup']);

            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->index(['department_id', 'type']);
            $table->index(['employee_id', 'status']);

            $table->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
