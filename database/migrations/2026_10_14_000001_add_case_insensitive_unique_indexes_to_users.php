<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Makes email and username unique regardless of letter case, at the database level.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * NormalizeIdentityInput lowercases email and username before they reach
     * the database. These indexes are the safety net: even if a future code
     * path forgets, "Sofia@x.com" and "sofia@x.com" cannot both exist.
     */
    public function up(): void
    {
        DB::statement('create unique index users_email_lower_unique on users (lower(email))');
        DB::statement('create unique index users_username_lower_unique on users (lower(username))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('drop index if exists users_email_lower_unique');
        DB::statement('drop index if exists users_username_lower_unique');
    }
};
