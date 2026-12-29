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
        Schema::table('subscriber_package_change_requests', function (Blueprint $table): void {
            $table->json('applicant_details')->nullable();
            $table->json('document_paths')->nullable();
            $table->json('rejection_reasons')->nullable();
            $table->text('rejection_notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriber_package_change_requests', function (Blueprint $table): void {
            $table->dropColumn(['applicant_details', 'document_paths', 'rejection_reasons', 'rejection_notes']);
        });
    }
};
