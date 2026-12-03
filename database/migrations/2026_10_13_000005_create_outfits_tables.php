<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saved outfits and, in outfit_items, where each piece sits on the Mirror canvas.
 * Outfit names are unique per user, ignoring letter case.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Placement values are percentages of the canvas so an outfit renders the
     * same on any screen size (Mirror page backend logic).
     */
    public function up(): void
    {
        Schema::create('outfits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->boolean('is_favourite')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        // "You already have an outfit with this name" must ignore letter case.
        DB::statement('create unique index outfits_user_id_lower_name_unique on outfits (user_id, lower(name))');

        Schema::create('outfit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outfit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clothing_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('x', 7, 3);
            $table->decimal('y', 7, 3);
            $table->decimal('width', 7, 3);
            $table->decimal('height', 7, 3);
            $table->unsignedSmallInteger('z_index')->default(0);

            $table->unique(['outfit_id', 'clothing_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outfit_items');
        Schema::dropIfExists('outfits');
    }
};
