<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_settings', function (Blueprint $table) {
            $table->id();
            // While staff add games, every player's feed shows the newest game first.
            $table->boolean('entry_mode')->default(false);
        });
        DB::table('catalog_settings')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_settings');
    }
};
