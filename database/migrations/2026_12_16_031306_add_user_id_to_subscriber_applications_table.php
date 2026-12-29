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
        Schema::table('subscriber_applications', function (Blueprint $table): void {
            $table->foreignUlid('user_id')->nullable()->after('application_id')
                ->constrained('users', 'id')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriber_applications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
