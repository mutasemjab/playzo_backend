<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->char('country', 2)->nullable();
            $table->unsignedBigInteger('xp')->default(0);
            $table->unsignedBigInteger('coins')->default(0);
            $table->unsignedInteger('streak')->default(0);
            $table->date('last_visit')->nullable();
            $table->string('title')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 80);
            $table->string('name_ar', 80);
        });

        Schema::create('category_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'category_id']);
        });

        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('developer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->text('description');
            $table->string('url', 2048);
            $table->string('cover', 2048)->nullable();
            $table->string('preview_url', 2048)->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->string('review_note', 500)->nullable();
            $table->unsignedInteger('max_score')->default(1000000);
            $table->unsignedInteger('target_score')->default(100);
            $table->boolean('signed_scores')->default(false);
            $table->text('signing_key')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('game_players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->boolean('favorite')->default(false);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->unsignedInteger('plays')->default(0);
            $table->unsignedBigInteger('seconds')->default(0);
            $table->unsignedInteger('best_score')->nullable();
            $table->unsignedInteger('shares')->default(0);
            $table->timestamp('first_played_at')->nullable();
            $table->timestamp('last_played_at')->nullable();
            $table->json('progress')->nullable();
            $table->unique(['user_id', 'game_id']);
        });
    }

    public function down(): void
    {
        foreach (['game_players', 'games', 'category_user', 'categories', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
