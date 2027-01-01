<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_players', function (Blueprint $table) {
            $table->boolean('liked')->default(false);
        });
        Schema::table('play_sessions', function (Blueprint $table) {
            // Set by clients that can show a watch request to the player.
            $table->boolean('live')->default(false);
            $table->index(['finished_at', 'last_pulse_at']);
        });
        Schema::create('watches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('viewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 10)->default('pending');
            // WebRTC descriptions contain network addresses. They are erased when the watch ends.
            $table->text('offer')->nullable();
            $table->text('answer')->nullable();
            $table->timestamps();
            $table->index(['host_id', 'status']);
            $table->index(['viewer_id', 'status']);
            $table->index('created_at');
        });
        // A report also blocks both players from watching each other.
        Schema::create('player_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('created_at')->index();
            $table->unique(['user_id', 'reported_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_reports');
        Schema::dropIfExists('watches');
        Schema::table('play_sessions', function (Blueprint $table) {
            $table->dropIndex(['finished_at', 'last_pulse_at']);
            $table->dropColumn('live');
        });
        Schema::table('game_players', fn (Blueprint $table) => $table->dropColumn('liked'));
    }
};
