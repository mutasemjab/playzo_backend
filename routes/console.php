<?php

use App\Models\Admin;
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
