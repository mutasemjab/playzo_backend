<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('creator_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('type', 16);
            $table->string('title', 140);
            $table->unsignedInteger('target');
            $table->unsignedSmallInteger('time_limit')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('rotation_key', 48)->nullable()->unique();
            $table->index(['type', 'ends_at']);
            $table->index(['game_id', 'ends_at']);
        });

        Schema::create('play_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('challenge_id')->nullable()->constrained()->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable()->index();
            $table->unsignedInteger('seconds')->nullable();
            $table->unsignedInteger('score')->nullable();
            $table->boolean('verified')->default(false);
            $table->boolean('returning')->default(false);
            $table->char('country', 2)->nullable();
            $table->index(['user_id', 'finished_at']);
            $table->index(['game_id', 'finished_at']);
            $table->index(['challenge_id', 'score']);
        });

        Schema::create('game_shares', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('challenge_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('score')->nullable();
            $table->dateTime('created_at')->index();
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 80);
            $table->unsignedInteger('xp');
            $table->unsignedInteger('coins');
            $table->string('title')->nullable();
            $table->dateTime('created_at');
            $table->unique(['user_id', 'reason']);
        });

        Schema::create('developer_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->date('day');
            $table->unsignedInteger('usd_micros');
            $table->unique(['game_id', 'user_id', 'day']);
        });
    }

    public function down(): void
    {
        foreach (['developer_credits', 'rewards', 'game_shares', 'play_sessions', 'challenges'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
