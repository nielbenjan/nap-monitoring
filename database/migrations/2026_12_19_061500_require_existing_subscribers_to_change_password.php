<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'SUBSCRIBER')
            ->where('must_change_password', false)
            ->update(['must_change_password' => true]);
    }

    public function down(): void
    {
        // Keep the security requirement enabled when rolling back application code.
    }
};
