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
        if (! Schema::hasTable('subscriber_status_histories')) {
            Schema::create('subscriber_status_histories', function (Blueprint $table): void {
                $table->ulid('status_history_id')->primary();
                $table->foreignUlid('subscriber_id')->constrained('subscribers', 'subscriber_id')->cascadeOnDelete();
                $table->string('from_status', 20)->nullable();
                $table->string('to_status', 20);
                $table->foreignUlid('changed_by')->nullable()->constrained('users', 'id')->nullOnDelete();
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
            });
        }

        $hasStatusHistoryIndex = collect(Schema::getIndexes('subscriber_status_histories'))
            ->contains(fn (array $index): bool => $index['name'] === 'sub_status_history_lookup_idx');

        if (! $hasStatusHistoryIndex) {
            Schema::table('subscriber_status_histories', function (Blueprint $table): void {
                $table->index(['subscriber_id', 'to_status', 'changed_at'], 'sub_status_history_lookup_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriber_status_histories');
    }
};
