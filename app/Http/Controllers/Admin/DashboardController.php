<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\PlaySession;
use App\Models\User;
use App\Services\Discovery\GameRanking;

class DashboardController extends Controller
{
    public function index(GameRanking $ranking)
    {
        return view('admin.dashboard', [
            'stats' => [
                'published' => Game::published()->count(),
                'pending' => Game::where('status', 'pending')->count(),
                'players' => User::count(),
                'plays_today' => PlaySession::where('seconds', '>', 0)->where('finished_at', '>=', today())->count(),
            ],
            'trending' => $ranking->ranked(null, 'trending')->limit(8)->get(),
        ]);
    }
}
