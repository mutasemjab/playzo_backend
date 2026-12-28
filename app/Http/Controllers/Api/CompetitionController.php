<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\Game;
use App\Services\Competition\Rotation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompetitionController extends Controller
{
    public function index(Rotation $rotation)
    {
        $rotation->run();

        return Challenge::active()->where('type', '!=', 'friend')
            ->whereHas('game', fn ($q) => $q->published())
            ->with('game:id,name')->orderBy('ends_at')->orderBy('id')->simplePaginate(25);
    }

    public function leaderboard(Request $request, Game $game)
    {
        abort_unless($game->status === 'published', 404);
        $data = $request->validate([
            'country' => 'regex:/^[A-Z]{2}$/', 'challenge_id' => 'integer|min:1',
            'code' => 'string|size:32',
            'page' => 'integer|min:1|max:10000',
        ]);
        $challenge = isset($data['challenge_id']) ? $game->challenges()->findOrFail($data['challenge_id']) : null;
        if ($challenge?->type === 'friend') {
            abort_unless(DB::table('game_shares')->where('challenge_id', $challenge->id)
                ->where('code', $data['code'] ?? '')->exists(), 403);
        }
        $scores = DB::table('play_sessions as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.game_id', $game->id)->whereNotNull('p.score')
            ->when($game->signed_scores, fn ($q) => $q->where('p.verified', true))
            ->when($challenge, fn ($q) => $q->where('p.challenge_id', $challenge->id))
            ->when($data['country'] ?? null, fn ($q, $country) => $q->where('p.country', $country))
            ->groupBy('u.id', 'u.name', 'u.title')
            ->select('u.id', 'u.name', 'u.title')->selectRaw('MAX(p.score) AS score')
            ->orderByDesc('score')->orderBy('u.id')->simplePaginate(50)->withQueryString();

        foreach ($scores as $index => $entry) {
            $entry->rank = $scores->firstItem() + $index;
        }

        return $scores;
    }
}
