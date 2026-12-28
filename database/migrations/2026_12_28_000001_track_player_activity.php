<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('play_sessions', function (Blueprint $table) {
            $table->dateTime('last_pulse_at')->nullable();
            $table->string('end_reason', 16)->nullable();
            $table->index(['started_at', 'game_id']);
            $table->index(['user_id', 'started_at']);
        });
        Schema::table('games', function (Blueprint $table) {
            $table->string('catalog_key', 80)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('play_sessions', function (Blueprint $table) {
            $table->dropIndex(['started_at', 'game_id']);
            $table->dropIndex(['user_id', 'started_at']);
            $table->dropColumn(['last_pulse_at', 'end_reason']);
        });
        Schema::table('games', function (Blueprint $table) {
            $table->dropUnique(['catalog_key']);
            $table->dropColumn('catalog_key');
        });
    }
};
