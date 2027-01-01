<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\CompetitionController;
use App\Http\Controllers\Api\DeveloperController;
use App\Http\Controllers\Api\DiscoveryController;
use App\Http\Controllers\Api\NoticeController;
use App\Http\Controllers\Api\PlayController;
use App\Http\Controllers\Api\ShareController;
use App\Http\Controllers\Api\VerificationController;
use App\Http\Controllers\Api\WatchController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/code', [VerificationController::class, 'send'])->middleware('throttle:otp-send');
    Route::post('auth/verify', [VerificationController::class, 'verify'])->middleware('throttle:otp-check');
    Route::post('password/reset', [AccountController::class, 'resetPassword'])->middleware('throttle:6,1,reset');
    Route::post('register', [AccountController::class, 'register'])->middleware('throttle:6,1,register');
    Route::post('login', [AccountController::class, 'login'])->middleware('throttle:6,1,login');
    Route::get('categories', [DiscoveryController::class, 'categories']);
    // The reel sends the games it already showed, which can outgrow a URL.
    Route::post('feed', [DiscoveryController::class, 'feed'])->defaults('mode', 'feed');
    foreach (['feed', 'trending', 'everyone', 'originals'] as $mode) {
        Route::get($mode, [DiscoveryController::class, 'feed'])->defaults('mode', $mode);
    }
    Route::get('games/{game}', [DiscoveryController::class, 'show'])->whereNumber('game');
    Route::get('games/{game}/leaderboard', [CompetitionController::class, 'leaderboard']);
    Route::get('challenges', [CompetitionController::class, 'index']);
    Route::get('shares/{code}', [ShareController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::put('me/push-device', [NoticeController::class, 'subscribe'])->middleware('throttle:12,1,device');
        Route::delete('me/push-device', [NoticeController::class, 'unsubscribe']);
        Route::get('notifications', [NoticeController::class, 'index']);
        Route::put('notifications/{notice}/read', [NoticeController::class, 'read'])->whereNumber('notice');
        Route::get('me', [AccountController::class, 'show']);
        Route::patch('me', [AccountController::class, 'update']);
        Route::post('logout', [AccountController::class, 'logout']);
        Route::get('recent', [DiscoveryController::class, 'feed'])->defaults('mode', 'recent');
        Route::get('favorites', [DiscoveryController::class, 'feed'])->defaults('mode', 'favorites');
        Route::put('games/{game}/state', [PlayController::class, 'save']);
        Route::post('games/{game}/sessions', [PlayController::class, 'start']);
        Route::post('sessions/{session}/pulse', [PlayController::class, 'pulse'])->whereUuid('session');
        Route::post('sessions/{session}/finish', [PlayController::class, 'finish'])->whereUuid('session');
        Route::get('live', [WatchController::class, 'index']);
        Route::post('live/{player}', [WatchController::class, 'store'])->whereNumber('player')->middleware('throttle:10,1,watch');
        Route::get('watches/{watch}', [WatchController::class, 'show'])->whereUuid('watch');
        Route::put('watches/{watch}', [WatchController::class, 'update'])->whereUuid('watch');
        Route::post('games/{game}/shares', [ShareController::class, 'store'])->middleware('throttle:12,1');

        Route::prefix('developer/games')->group(function () {
            Route::get('/', [DeveloperController::class, 'index']);
            Route::post('/', [DeveloperController::class, 'store']);
            Route::put('{game}', [DeveloperController::class, 'update']);
            Route::get('{game}/analytics', [DeveloperController::class, 'analytics']);
            Route::get('{game}/key', [DeveloperController::class, 'key']);
        });
    });
});
