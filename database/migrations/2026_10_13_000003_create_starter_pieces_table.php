<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ready-made example pieces that can be added to any user's closet.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Global catalogue of Veste's pre-defined pieces (FR002-AP002). Shared by
     * every user, so it has no user_id and is never deleted with an account.
     */
    public function up(): void
    {
        Schema::create('starter_pieces', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('colour', 40);
            $table->string('colour_hex', 7);
            $table->string('category', 20);
            $table->string('image_path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('starter_pieces');
    }
};
