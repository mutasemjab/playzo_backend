<?php

namespace App\Services\Players;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DailyQuest
{
    public const TARGET = 3;

    public static function progress(User $user): int
    {
        $day = today();
        $wins = DB::table('play_sessions as s')
            ->join('games as g', 's.game_id', '=', 'g.id')
            ->where('s.user_id', $user->id)
            ->where('s.finished_at', '>=', $day)
            ->where('s.finished_at', '<', $day->copy()->addDay())
            ->where('g.catalog_key', 'like', 'original-%')
            ->whereColumn('s.score', '>=', 'g.target_score')
            ->distinct()->count('s.game_id');

        return min(self::TARGET, $wins);
    }
}
