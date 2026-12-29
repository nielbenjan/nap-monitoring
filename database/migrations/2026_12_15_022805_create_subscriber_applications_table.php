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
        Schema::create('subscriber_applications', function (Blueprint $table) {
            $table->ulid('application_id')->primary();
            $table->string('reference_no', 20)->unique();
            $table->string('first_name', 32);
            $table->string('middle_name', 32)->nullable();
            $table->string('last_name', 32);
            $table->date('birthdate');
            $table->string('phone', 11);
            $table->string('email', 100);
            $table->string('barangay', 100);
            $table->string('city', 100);
            $table->string('province', 100)->nullable();
            $table->string('plan', 255);
            $table->string('cable_upgrade', 255)->nullable();
            $table->string('hd_resolution', 255)->nullable();
            $table->string('employment_status', 50);
            $table->string('housing_status', 50);
            $table->json('application_data');
            $table->json('document_paths')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignUlid('reviewed_by')
                ->nullable()
                ->constrained('users', 'id')
                ->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriber_applications');
    }
};
