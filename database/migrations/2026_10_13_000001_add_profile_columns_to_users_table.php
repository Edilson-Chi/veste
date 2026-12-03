<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds profile details to users: username, bio, avatar, forecast city and its coordinates,
 * privacy setting and when the terms were accepted.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * `name` is kept as the display name (first + last) so the starter kit's
     * settings pages keep working. Registration fills all three.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('username', 30)->nullable()->unique();
            $table->string('bio', 160)->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('location_label')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->boolean('is_private')->default(false);
            $table->timestamp('terms_accepted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'username',
                'bio',
                'avatar_path',
                'location_label',
                'latitude',
                'longitude',
                'is_private',
                'terms_accepted_at',
            ]);
        });
    }
};
