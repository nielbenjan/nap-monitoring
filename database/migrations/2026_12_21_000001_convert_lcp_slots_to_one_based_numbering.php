<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('lcps')->increment('slot');
        DB::table('devices')->update([
            'slot_numbering' => 'one-based',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('lcps')->decrement('slot');
        DB::table('devices')->update([
            'slot_numbering' => 'zero-based',
            'updated_at' => now(),
        ]);
    }
};
