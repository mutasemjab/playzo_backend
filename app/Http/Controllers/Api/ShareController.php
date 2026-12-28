<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Challenge;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\GameShare;
use App\Models\PlaySession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShareController extends Controller
{
    public function store(Request $request, Game $game)
    {
        abort_unless($game->status === 'published', 404);
        $request->validate(['session_id' => 'nullable|uuid', 'challenge' => 'sometimes|boolean']);
        $share = DB::transaction(function () use ($request, $game) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $stats = GamePlayer::firstOrNew(['game_id' => $game->id, 'user_id' => $user->id]);
            $score = $request->filled('session_id')
                ? PlaySession::where('user_id', $user->id)->where('game_id', $game->id)
                    ->whereNotNull('finished_at')->findOrFail($request->session_id)->score
                : $stats->best_score;
            $challenge = null;
            if ($request->boolean('challenge')) {
                if ($score === null || $score >= $game->max_score) {
                    throw ValidationException::withMessages(['challenge' => 'A beatable score is required.']);
                }

                $challenge = Challenge::create([
                    'game_id' => $game->id,
                    'creator_id' => $user->id,
                    'type' => 'friend',
                    'title' => 'Beat '.$score.' · '.$game->name,
                    'target' => $score + 1,
                    'starts_at' => now(),
                    'ends_at' => now()->addWeek(),
                ]);
            }
            $stats->shares++;
            $stats->save();

            return GameShare::create([
                'game_id' => $game->id, 'user_id' => $user->id,
                'code' => Str::random(32), 'created_at' => now(),
                'score' => $score, 'challenge_id' => $challenge?->id,
            ]);
        });

        return response()->json(['data' => $this->card($share)], 201);
    }

    public function show(string $code): array
    {
        $share = GameShare::where('code', $code)->firstOrFail();
        $game = Game::cards(auth('sanctum')->user())->findOrFail($share->game_id);
        $share->setRelation('game', $game);

        return ['data' => $this->card($share), 'game' => new GameResource($game)];
    }

    private function card(GameShare $share): array
    {
        $message = $share->score === null ? $share->game->name : __('playzo.beat', ['score' => $share->score]);

        return [
            'code' => $share->code, 'url' => route('share', $share->code),
            'score' => $share->score, 'message' => $message,
            'challenge' => $share->challenge,
            'active' => $share->challenge?->isOpen() ?? false,
        ];
    }
}
