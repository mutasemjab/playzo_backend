<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('access_token_id')->unique()->constrained('personal_access_tokens')->cascadeOnDelete();
            $table->char('fingerprint', 64)->unique();
            $table->text('fid');
            $table->string('platform', 8);
            $table->char('locale', 2);
            $table->boolean('reminders')->default(true);
            $table->timestamps();
        });
        Schema::create('notice_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('cadence', 10);
            $table->char('send_time', 5);
            $table->unsignedTinyInteger('weekday');
            $table->timestamp('last_tick')->nullable();
        });
        DB::table('notice_schedules')->insert(['id' => 1, 'cadence' => 'daily', 'send_time' => '18:00', 'weekday' => 1]);
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('dedupe_key', 80)->unique();
            $table->string('source', 10);
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('audience', 10);
            $table->unsignedBigInteger('player_id')->nullable();
            $table->char('country', 2)->nullable();
            $table->unsignedBigInteger('game_id')->nullable();
            $table->unsignedBigInteger('challenge_id')->nullable();
            $table->string('title', 96);
            $table->string('body', 400);
            $table->string('title_en', 96)->nullable();
            $table->string('body_en', 400)->nullable();
            $table->dateTime('send_at')->index();
            $table->dateTime('expires_at');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
        });
        Schema::create('notice_recipients', function (Blueprint $table) {
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('read_at')->nullable();
            $table->primary(['notice_id', 'user_id']);
            $table->index(['user_id', 'notice_id']);
        });
        Schema::create('push_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Keep aggregate outcomes after a device is signed out.
            $table->unsignedBigInteger('device_id');
            $table->string('status', 10)->default('pending');
            $table->string('reason', 48)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('available_at');
            $table->unique(['notice_id', 'device_id']);
            $table->index(['status', 'available_at']);
        });
    }

    public function down(): void
    {
        foreach (['push_deliveries', 'notice_recipients', 'notices', 'notice_schedules', 'push_devices'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
