<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE subscribers MODIFY status ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED', 'DETACHED') NOT NULL DEFAULT 'ACTIVE'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE subscribers MODIFY status ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED', 'DISCONNECTED', 'DETACHED') NOT NULL DEFAULT 'ACTIVE'");
    }
};
