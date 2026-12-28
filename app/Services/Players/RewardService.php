<?php

namespace App\Services\Players;

use App\Models\GamePlayer;
use App\Models\PlaySession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RewardService
{
    // Called inside the session transaction, with the player locked.
    public function award(User $user, PlaySession $session): array
    {
        $game = $session->game;
        $earned = [];
        if ($session->seconds >= 10) {
            $earned[] = $this->grant($user, 'explore:'.$game->id, 10, 2);
            if (GamePlayer::where('user_id', $user->id)->where('seconds', '>=', 10)->count() >= 3) {
                $earned[] = $this->grant($user, 'explorer', 30, 5, 'Explorer');
            }
        }

        if ($session->score !== null && $session->score >= $game->target_score) {
            $title = $game->category->slug === 'racing' ? 'Speed Demon' : null;
            $earned[] = $this->grant($user, 'master:'.$game->id, 50, 10, $title);
            if ($game->originalSlug() && DailyQuest::progress($user) === DailyQuest::TARGET) {
                $earned[] = $this->grant($user, 'daily-originals:'.today()->toDateString(), 40, 8);
                $earned[] = $this->grant($user, 'mind-sprinter', 0, 0, 'Mind Sprinter');
            }
        }

        $challenge = $session->challenge;
        if ($challenge && $challenge->type !== 'friend' && $session->score >= $challenge->target) {
            $earned[] = $this->grant($user, 'challenge:'.$challenge->id, 25, 5);
            $earned[] = $this->grant($user, 'contender', 15, 3, 'Contender');
        }

        $user->save();

        return array_values(array_filter($earned));
    }

    private function grant(User $user, string $reason, int $xp, int $coins, ?string $title = null): ?array
    {
        $reward = compact('reason', 'xp', 'coins', 'title');
        if (! DB::table('rewards')->insertOrIgnore($reward + ['user_id' => $user->id, 'created_at' => now()])) {
            return null;
        }

        $user->xp += $xp;
        $user->coins += $coins;
        $user->title ??= $title;

        return $reward;
    }
}
