<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
            if (! Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name', 100)->nullable();
            }
            if (! Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name', 100)->nullable();
            }
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 30)->nullable()->unique();
            }
            if (! Schema::hasColumn('users', 'bio')) {
                $table->string('bio', 160)->nullable();
            }
            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable();
            }
            if (! Schema::hasColumn('users', 'location_label')) {
                $table->string('location_label')->nullable();
            }
            if (! Schema::hasColumn('users', 'latitude')) {
                $table->decimal('latitude', 9, 6)->nullable();
            }
            if (! Schema::hasColumn('users', 'longitude')) {
                $table->decimal('longitude', 9, 6)->nullable();
            }
            if (! Schema::hasColumn('users', 'is_private')) {
                $table->boolean('is_private')->default(false);
            }
            if (! Schema::hasColumn('users', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable();
            }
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
