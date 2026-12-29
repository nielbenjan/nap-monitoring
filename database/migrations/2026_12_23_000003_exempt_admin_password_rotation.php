<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'ADMIN')->update(['must_change_password' => false]);
    }

    public function down(): void
    {
        // Administrator accounts remain exempt from the staff password rotation prompt.
    }
};
