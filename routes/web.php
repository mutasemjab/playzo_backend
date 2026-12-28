<?php

use App\Http\Controllers\PlayerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PlayerController::class, 'index'])->name('home');
Route::get('/s/{code}', [PlayerController::class, 'share'])->name('share');
Route::get('/media/covers/{file}', [PlayerController::class, 'image'])
    ->where('file', '[a-zA-Z0-9]{40}\.(png|jpe?g|webp)');
Route::get('/originals/{game}', [PlayerController::class, 'original'])->where('game', '[a-z]+');
Route::get('/demo/{game}', [PlayerController::class, 'demo'])->whereIn('game', ['rush', 'orbit', 'prism']);
