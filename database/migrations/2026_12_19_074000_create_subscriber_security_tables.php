<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriber_login_histories', function (Blueprint $table): void {
            $table->ulid('login_history_id')->primary();
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('logged_in_at');
            $table->timestamps();
            $table->index(['user_id', 'logged_in_at']);
        });

        Schema::create('subscriber_account_deactivation_requests', function (Blueprint $table): void {
            $table->ulid('deactivation_request_id')->primary();
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->string('status', 24)->default('pending');
            $table->foreignUlid('reviewed_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriber_account_deactivation_requests');
        Schema::dropIfExists('subscriber_login_histories');
    }
};
