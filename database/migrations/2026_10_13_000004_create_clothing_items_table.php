<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The pieces in each user's closet, with their photo paths and the starter piece
 * they came from, if any. Indexed for listing a closet by category and date.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A row is one piece in one user's closet. Items copied from the starter
     * catalogue keep image_path null and read the shared image through
     * starter_piece_id, so deleting an account never deletes a shared file.
     */
    public function up(): void
    {
        Schema::create('clothing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('starter_piece_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('colour', 40);
            $table->string('colour_hex', 7)->nullable();
            $table->string('category', 20);
            $table->string('image_path')->nullable();
            $table->string('source_photo_path')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'starter_piece_id']);
            $table->index(['user_id', 'category']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clothing_items');
    }
};
