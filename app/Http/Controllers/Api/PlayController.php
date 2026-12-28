<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\Competition\PlayService;
use App\Services\Competition\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlayController extends Controller
{
    public function start(Request $request, Game $game, PlayService $play)
    {
        $data = $request->validate(['challenge_id' => 'nullable|integer|min:1', 'code' => 'nullable|string|size:32']);
        $session = $play->start($request->user(), $game, $data['challenge_id'] ?? null, $data['code'] ?? null);

        return response()->json(['data' => $session], 201);
    }

    public function finish(Request $request, string $session, PlayService $play): array
    {
        $data = $request->validate([
            'score' => 'nullable|integer|min:0|max:2147483647',
            'signature' => 'nullable|string|size:64',
        ]);

        return ['data' => $play->finish($request->user(), $session, $data['score'] ?? null, $data['signature'] ?? null)];
    }

    public function pulse(Request $request, string $session, SessionTracker $tracker)
    {
        $request->validate(['leave' => 'sometimes|boolean']);
        $tracker->observe($request->user(), $session, $request->boolean('leave'));

        return response()->noContent();
    }

    public function save(Request $request, Game $game): array
    {
        abort_unless($game->status === 'published', 404);
        $data = $request->validate([
            'favorite' => 'sometimes|boolean', 'rating' => 'sometimes|nullable|integer|between:1,5',
            'progress' => ['sometimes', 'nullable', 'array', function ($attribute, $value, $fail) {
                if (strlen(json_encode($value)) > 16384) {
                    $fail('Progress must be at most 16 KiB.');
                }
            }],
        ]);

        return DB::transaction(function () use ($request, $data, $game) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $stats = GamePlayer::updateOrCreate(['game_id' => $game->id, 'user_id' => $user->id], $data);

            return ['data' => $stats->refresh()->only('favorite', 'rating', 'progress', 'best_score')];
        });
    }
}
