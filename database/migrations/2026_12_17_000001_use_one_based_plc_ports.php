<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('subscribers')
            ->whereNotNull('nap_port')
            ->whereBetween('nap_port', [0, 15])
            ->update([
                'nap_port' => DB::raw('nap_port + 1'),
                'original_port' => DB::raw('CASE WHEN original_port BETWEEN 0 AND 15 THEN original_port + 1 ELSE original_port END'),
            ]);

        DB::table('subscribers')
            ->where('nap_port', '>', 16)
            ->update(['nap_port' => null]);

        DB::table('subscribers')
            ->where('original_port', '>', 16)
            ->update(['original_port' => null]);

        DB::table('naps')->update(['max_subscribers' => 16]);
    }

    public function down(): void
    {
        DB::table('subscribers')
            ->whereBetween('nap_port', [1, 16])
            ->update([
                'nap_port' => DB::raw('nap_port - 1'),
                'original_port' => DB::raw('CASE WHEN original_port BETWEEN 1 AND 16 THEN original_port - 1 ELSE original_port END'),
            ]);
    }
};
