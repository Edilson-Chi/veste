<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calendar events, optionally linked to an outfit and to a Google Calendar event.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Events created in Veste. Events that only exist in Google Calendar are
     * fetched live and never stored. sync_status lets an event survive an
     * offline moment and be pushed on the next sync (Settings error handling).
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outfit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 150);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->string('location')->nullable();
            $table->string('google_event_id')->nullable();
            $table->string('sync_status', 10)->default('local');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'starts_at']);
            $table->unique(['user_id', 'google_event_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
