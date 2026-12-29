<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE subscribers MODIFY status ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED', 'DISCONNECTED', 'DETACHED') NOT NULL DEFAULT 'ACTIVE'");
        DB::table('subscribers')->where('status', 'DISCONNECTED')->update(['status' => 'DETACHED']);
        DB::table('subscribers')
            ->where('status', 'DETACHED')
            ->whereNotNull('nap_port')
            ->update([
                'original_port' => DB::raw('COALESCE(original_port, nap_port)'),
                'port_freed_at' => DB::raw('COALESCE(port_freed_at, CURRENT_TIMESTAMP)'),
                'nap_port' => null,
            ]);
    }

    public function down(): void
    {
        DB::table('subscribers')->where('status', 'DETACHED')->update(['status' => 'DISCONNECTED']);
        DB::statement("ALTER TABLE subscribers MODIFY status ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED', 'DISCONNECTED') NOT NULL DEFAULT 'ACTIVE'");
    }
};
