<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Outfits planned or logged on the calendar (one per user per day), and the pieces in each, in order.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * One entry per user per day (FR005-C005). The pieces are copied into
     * calendar_entry_items when the entry is saved, so history and style
     * insights survive the user later editing or deleting the saved outfit.
     * outfit_id is only a convenience link back to the source outfit.
     */
    public function up(): void
    {
        Schema::create('calendar_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outfit_id')->nullable()->constrained()->nullOnDelete();
            $table->date('entry_date');
            $table->string('status', 10);
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['user_id', 'entry_date']);
        });

        Schema::create('calendar_entry_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendar_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('clothing_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);

            $table->unique(['calendar_entry_id', 'clothing_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calendar_entry_items');
        Schema::dropIfExists('calendar_entries');
    }
};
