<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GameRequest;
use App\Models\Game;
use App\Services\Catalog\GamePublisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeveloperController extends Controller
{
    public function index(Request $request)
    {
        return Game::where('developer_id', $request->user()->id)
            ->withCount(['players' => fn ($q) => $q->where('plays', '>', 0)])
            ->withSum('players', 'plays')->withSum('players', 'seconds')
            ->latest()->simplePaginate(25);
    }

    public function store(GameRequest $request, GamePublisher $publisher)
    {
        $game = $publisher->submit($request->user(), new Game(), $request->validated());

        return response()->json(['data' => $game], 201);
    }

    public function update(GameRequest $request, Game $game, GamePublisher $publisher): array
    {
        return ['data' => $publisher->submit($request->user(), $game, $request->validated())];
    }

    public function key(Request $request, Game $game)
    {
        abort_unless($game->developer_id === $request->user()->id && $game->signed_scores, 404);

        return response()->json(['signing_key' => $game->signing_key])->header('Cache-Control', 'no-store');
    }

    public function analytics(Request $request, Game $game): array
    {
        abort_unless($game->developer_id === $request->user()->id, 404);
        $totals = $game->players()->where('plays', '>', 0)
            ->selectRaw('COUNT(*) AS players, SUM(plays) AS plays, SUM(seconds) AS seconds')->first();
        $credits = DB::table('developer_credits')->where('game_id', $game->id);

        return ['data' => [
            'players' => (int) $totals->players, 'plays' => (int) $totals->plays,
            'seconds' => (int) $totals->seconds, 'qualified_player_days' => $credits->count(),
            'estimated_usd_micros' => (int) $credits->sum('usd_micros'),
            'rate_usd_micros' => config('playzo.credit_usd_micros'),
        ]];
    }
}
