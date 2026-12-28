<?php

namespace App\Services\Competition;

use App\Models\GamePlayer;
use App\Models\PlaySession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SessionTracker
{
    // One missed 15 s heartbeat is tolerated. A suspended client cannot add hours on resume.
    private const MAX_GAP = 30;

    public function observe(User $player, string $id, bool $leave): void
    {
        DB::transaction(function () use ($player, $id, $leave) {
            User::lockForUpdate()->findOrFail($player->id);
            $session = PlaySession::where('user_id', $player->id)->lockForUpdate()->findOrFail($id);
            if ($session->finished_at) {
                return;
            }

            $now = now()->startOfSecond();
            if ($now->timestamp - $session->started_at->timestamp > config('playzo.max_session_seconds')) {
                $this->interrupt($session, 'expired');

                return;
            }

            $session->seconds = $this->duration($session, $now, true);
            $session->last_pulse_at = $now;
            if ($leave) {
                $this->interrupt($session, 'left');
            } else {
                $session->save();
            }
        });
    }

    public function duration(PlaySession $session, Carbon $now, bool $pulse = false): int
    {
        $elapsed = max(0, $now->timestamp - $session->started_at->timestamp);
        // Older clients report a completed game once, with no heartbeat.
        if (! $pulse && ! $session->last_pulse_at) {
            return $elapsed;
        }
        $since = $session->last_pulse_at ?? $session->started_at;
        $delta = max(0, $now->timestamp - $since->timestamp);

        return min($elapsed, (int) $session->seconds + min(self::MAX_GAP, $delta));
    }

    // The caller holds the player and round locks. Only the last observed time is counted.
    public function interrupt(PlaySession $session, string $reason): void
    {
        $session->seconds = (int) $session->seconds;
        $session->finished_at = $session->last_pulse_at ?? $session->started_at;
        $session->end_reason = $reason;
        if ($session->seconds > 0) {
            $this->record($session);
        } else {
            $session->save();
        }
    }

    public function record(PlaySession $session): GamePlayer
    {
        $stats = GamePlayer::firstOrNew(['user_id' => $session->user_id, 'game_id' => $session->game_id]);
        $session->returning = $stats->plays > 0;
        $session->save();

        $stats->first_played_at ??= $session->started_at;
        $stats->last_played_at = $session->finished_at;
        $stats->plays++;
        $stats->seconds += $session->seconds;
        if ($session->score !== null) {
            $stats->best_score = max($stats->best_score ?? 0, $session->score);
        }
        $stats->save();

        return $stats;
    }

    public function expire(): void
    {
        $cutoff = now()->subSeconds(config('playzo.max_session_seconds'));
        PlaySession::whereNull('finished_at')->where('started_at', '<', $cutoff)
            ->select(['id', 'user_id'])->chunkById(200, function ($sessions) {
                foreach ($sessions as $row) {
                    DB::transaction(function () use ($row) {
                        User::lockForUpdate()->find($row->user_id);
                        $active = PlaySession::whereNull('finished_at')->lockForUpdate()->find($row->id);
                        if ($active) {
                            $this->interrupt($active, 'expired');
                        }
                    });
                }
            });
    }
}
