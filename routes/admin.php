<?php

use App\Http\Controllers\Admin\ChallengeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\GameController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\NoticeController;
use App\Http\Controllers\Admin\PlayerController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Middleware\AdminLocale;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(AdminLocale::class)->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [LoginController::class, 'show_login_view'])->name('showlogin');
        Route::post('login', [LoginController::class, 'login'])->middleware('throttle:6,1')->name('login');
    });
    Route::middleware('auth:admin')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('profile/{id}', [LoginController::class, 'editlogin'])->name('login.edit');
        Route::post('profile/{id}', [LoginController::class, 'updatelogin'])->name('login.update');

        Route::middleware('can:manage-notifications')->prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NoticeController::class, 'index'])->name('index');
            Route::post('/', [NoticeController::class, 'store'])->middleware('throttle:12,1,notices')->name('store');
            Route::put('schedule', [NoticeController::class, 'schedule'])->name('schedule');
            Route::delete('{notice}', [NoticeController::class, 'cancel'])->name('cancel');
        });
        Route::middleware('can:view-players')->group(function () {
            Route::get('players', [PlayerController::class, 'index'])->name('players.index');
            Route::get('players/{player}', [PlayerController::class, 'show'])->whereNumber('player')->name('players.show');
            Route::get('reports', [PlayerController::class, 'reports'])->name('reports');
            Route::get('insights', [PlayerController::class, 'insights'])->name('insights');
        });

        Route::middleware('can:manage-games')->group(function () {
            Route::get('originals', [GameController::class, 'index'])->name('originals');
            Route::resource('games', GameController::class)->except('show', 'destroy');
            Route::view('game-sites', 'admin.games.sites')->name('game-sites');
            Route::put('entry-mode', [GameController::class, 'entryMode'])->name('entry-mode');
            Route::post('categories', [GameController::class, 'category'])->name('categories.store');
        });
        Route::middleware('can:manage-challenges')->group(function () {
            Route::resource('challenges', ChallengeController::class)->only('index', 'store', 'destroy');
        });
        Route::resource('employee', EmployeeController::class)->except('show');
        Route::resource('role', RoleController::class)->except('show');
        Route::post('role/delete', [RoleController::class, 'delete'])->name('role.delete');
    });
});

Route::get('{lang}/admin/{path?}', function (string $lang, ?string $path = null) {
    return redirect()->to(url('admin/'.$path).'?lang='.$lang);
})->where(['lang' => 'ar|en', 'path' => '.*']);
