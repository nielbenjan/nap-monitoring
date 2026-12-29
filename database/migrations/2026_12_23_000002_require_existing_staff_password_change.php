<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNull('deleted_at')
            ->where('role', '<>', 'SUBSCRIBER')
            ->where('role', '<>', 'ADMIN')
            ->update(['must_change_password' => true]);
    }

    public function down(): void
    {
        // Keep the required password change after rollback so affected users are not silently unlocked.
    }
};
