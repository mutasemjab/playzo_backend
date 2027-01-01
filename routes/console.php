<?php

use App\Models\Admin;
use App\Services\Catalog\GameFeed;
use App\Services\Competition\Rotation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('playzo:rotate', function (Rotation $rotation) {
    $rotation->run();
})->purpose('Create the daily, 60-second and weekly competitions in UTC');

Artisan::command('playzo:admin {username}', function () {
    $username = $this->argument('username');
    $password = $this->secret('New password (at least 12 characters)');
    $validation = Validator::make(compact('username', 'password'), [
        'username' => 'required|alpha_dash|max:100|unique:admins',
        'password' => 'required|string|min:12|max:72',
    ]);
    if ($validation->fails()) {
        $this->error($validation->errors()->first());

        return 1;
    }

    $admin = new Admin(['name' => $username, 'username' => $username, 'password' => Hash::make($password)]);
    $admin->is_super = true;
    $admin->save();
    $this->info('Playzo admin created.');
})->purpose('Create a Playzo administrator');

Artisan::command('playzo:import-games {source : gamepix or gamemonetize} {--limit=200} {--review : Import as pending}', function (GameFeed $feed) {
    $source = $this->argument('source');
    if (! in_array($source, ['gamepix', 'gamemonetize'], true)) {
        $this->error('Unknown source. Use gamepix or gamemonetize.');

        return 1;
    }
    $result = $feed->import($source, max(1, (int) $this->option('limit')), $this->option('review') ? 'pending' : 'published');
    $this->info("Added {$result['added']} games. Skipped {$result['skipped']}.");
})->purpose('Add new games from a hosted game provider. Existing games are never changed');
