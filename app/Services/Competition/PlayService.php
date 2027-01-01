<?php

namespace App\Services\Competition;

use App\Models\Game;
use App\Models\PlaySession;
use App\Models\User;
use App\Services\Players\Profile;
use App\Services\Players\RewardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlayService
{
    public function __construct(private Profile $profile, private RewardService $rewards, private SessionTracker $tracker)
    {
    }

    public function start(User $user, Game $game, ?int $challengeId, ?string $code, bool $live = false): array
    {
        return DB::transaction(function () use ($user, $game, $challengeId, $code, $live) {
            $user = $this->profile->visit(User::lockForUpdate()->findOrFail($user->id));
            $game = Game::published()->findOrFail($game->id);
            abort_if($challengeId && $game->isExternalEmbed(), 422);
            $challenge = $challengeId ? $game->challenges()->active()->findOrFail($challengeId) : null;

            if ($challenge?->type === 'friend') {
                abort_unless($code && DB::table('game_shares')->where('code', $code)
                    ->where('challenge_id', $challenge->id)->exists(), 403);
            }

            // A swipe supersedes any unfinished round. Preloading never calls start.
            $active = PlaySession::where('user_id', $user->id)->whereNull('finished_at')->lockForUpdate()->get();
            foreach ($active as $previous) {
                $this->tracker->interrupt($previous, 'replaced');
            }
            $session = PlaySession::create([
                'id' => (string) Str::uuid(),
                'game_id' => $game->id,
                'user_id' => $user->id,
                'challenge_id' => $challenge?->id,
                'country' => $user->country,
                'live' => $live,
                'started_at' => now()->startOfSecond(),
            ]);
            $deadline = $session->started_at->copy()->addSeconds($challenge?->time_limit ?? config('playzo.max_session_seconds'));

            return [
                'id' => $session->id,
                'started_at' => $session->started_at,
                'expires_at' => $challenge ? $deadline->min($challenge->ends_at) : $deadline,
                'progress' => $game->players()->where('user_id', $user->id)->first()?->progress,
                'challenge' => $challenge,
            ];
        });
    }

    public function finish(User $player, string $id, ?int $score, ?string $signature): array
    {
        return DB::transaction(function () use ($player, $id, $score, $signature) {
            $user = User::lockForUpdate()->findOrFail($player->id);
            $session = PlaySession::where('user_id', $user->id)->lockForUpdate()->findOrFail($id);
            abort_if(in_array($session->end_reason, ['left', 'replaced', 'expired'], true), 404);
            abort_if($session->finished_at, 409, 'Round already submitted.');
            $game = $session->game()->sharedLock()->firstOrFail();
            $session->setRelation('game', $game);
            abort_unless($game->status === 'published', 404);
            abort_if($game->isExternalEmbed() && $score !== null, 422, 'This provider does not report scores.');
            $challenge = $session->challenge;
            $now = now()->startOfSecond();
            $seconds = $now->timestamp - $session->started_at->timestamp;
            $limit = $challenge?->time_limit ?? config('playzo.max_session_seconds');
            if ($seconds < 1 || $seconds > $limit || ($challenge && ! $challenge->isOpen())) {
                throw ValidationException::withMessages(['session' => 'Round outside its time window.']);
            }
            if ($score > $game->max_score || ($challenge && $score === null)) {
                throw ValidationException::withMessages(['score' => 'Invalid or missing score.']);
            }

            if ($game->signed_scores && $score !== null) {
                $expected = hash_hmac('sha256', $session->id.':'.$score, $game->signing_key);
                abort_unless($signature && hash_equals($expected, $signature), 403, 'Invalid game signature.');
                $session->verified = true;
            }

            $session->finished_at = $now;
            $session->seconds = $seconds = $this->tracker->duration($session, $now);
            $session->end_reason = $score === null ? 'played' : 'scored';
            $session->score = $score;
            $stats = $this->tracker->record($session);

            if ($game->developer_id && $game->developer_id !== $user->id && $session->verified && $seconds >= 10) {
                DB::table('developer_credits')->insertOrIgnore([
                    'game_id' => $game->id, 'user_id' => $user->id,
                    'day' => $now->toDateString(),
                    'usd_micros' => config('playzo.credit_usd_micros'),
                ]);
            }

            return [
                'score' => $score, 'best_score' => $stats->best_score,
                'seconds' => $seconds, 'verified' => $session->verified,
                'challenge_won' => $challenge ? $score >= $challenge->target : null,
                'rewards' => $this->rewards->award($user, $session),
                'profile' => $this->profile->describe($user),
            ];
        });
    }
}
