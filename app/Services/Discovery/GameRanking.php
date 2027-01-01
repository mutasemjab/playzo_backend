<?php

namespace App\Services\Discovery;

use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Facades\DB;

class GameRanking
{
    /** @param int[]|null $seen Games this device already showed. Null keeps the fixed order. */
    public function ranked(?User $user, string $mode = 'feed', ?array $seen = null): Builder
    {
        $query = Game::query()->select('games.*')->cards($user)
            ->leftJoinSub($this->activity(), 'activity', 'activity.game_id', '=', 'games.id')
            ->selectRaw('COALESCE(activity.audience, 0) AS players_24h');

        if ($mode === 'recent') {
            return $query->join('game_players as mine', fn ($join) => $join
                ->on('mine.game_id', '=', 'games.id')->where('mine.user_id', $user->id))
                ->whereNotNull('mine.last_played_at')
                ->orderByDesc('mine.last_played_at')->orderByDesc('games.id');
        }
        if ($mode === 'originals') {
            $query->originals();
        }
        if ($mode === 'everyone') {
            return $query->where('activity.audience', '>', 0)
                ->orderByDesc('players_24h')->orderByDesc('games.id');
        }

        $trend = $this->trend();
        $query->leftJoinSub($this->shares(), 'social', 'social.game_id', '=', 'games.id')
            ->leftJoinSub($this->newChallenges(), 'events', 'events.game_id', '=', 'games.id')
            ->selectRaw("($trend) AS trend_score");
        if ($mode === 'trending') {
            return $query->whereRaw("($trend) > 0")
                ->orderByDesc('trend_score')->orderByDesc('games.id');
        }

        // Limit the impact of viral games so a player's preferences still matter.
        $score = "CASE WHEN ($trend) > 40 THEN 40 ELSE ($trend) END";
        if ($user) {
            $query->leftJoinSub($this->affinity($user), 'taste', 'taste.category_id', '=', 'games.category_id')
                ->leftJoin('category_user as preference', fn ($join) => $join
                    ->on('preference.category_id', '=', 'games.category_id')->where('preference.user_id', $user->id))
                ->leftJoin('game_players as mine', fn ($join) => $join
                    ->on('mine.game_id', '=', 'games.id')->where('mine.user_id', $user->id));

            $score .= ' + CASE WHEN preference.user_id IS NULL THEN 0 ELSE 24 END
                + CASE WHEN taste.points > 60 THEN 60 ELSE COALESCE(taste.points, 0) END
                + CASE WHEN mine.favorite = 1 THEN 12 ELSE 0 END
                + CASE WHEN mine.shares > 0 THEN 5 ELSE 0 END
                + CASE WHEN COALESCE(mine.plays, 0) = 0 THEN 8 ELSE 0 END
                - CASE WHEN mine.last_played_at >= ? THEN 30 ELSE 0 END';
        }

        $score .= " + CASE WHEN games.catalog_key LIKE 'original-%' THEN 3 ELSE 0 END";

        if ($seen !== null) {
            // New games first, then ones played elsewhere, then the ones this device showed.
            $level = 'CASE '.($seen ? 'WHEN games.id IN ('.implode(',', array_map('intval', $seen)).') THEN 2 ' : '')
                .($user ? 'WHEN mine.last_played_at IS NOT NULL THEN 1 ' : 'WHEN 1 = 0 THEN 1 ').'ELSE 0 END';
            $query->orderByRaw($level);
            // Chance outweighs the score, so taste only tilts the order.
            $random = DB::connection()->getDriverName() === 'sqlite' ? 'ABS(RANDOM() % 1000) / 1000.0' : 'RAND()';
            $score .= " + 120 * $random";
        }

        return $query->orderByRaw("($score) DESC", $user ? [now()->subHours(4)] : [])
            ->orderByDesc('games.published_at')->orderByDesc('games.id');
    }

    private function affinity(User $user): Query
    {
        return DB::table('game_players as p')->join('games as g', 'g.id', '=', 'p.game_id')
            ->where('p.user_id', $user->id)->groupBy('g.category_id')
            ->select('g.category_id')->selectRaw('SUM(
                CASE WHEN p.plays > 0 THEN 4 ELSE 0 END
                + CASE WHEN p.plays > 4 THEN 12 ELSE p.plays * 3 END
                + CASE WHEN p.seconds > 600 THEN 10 ELSE p.seconds / 60.0 END
                + CASE WHEN p.shares > 0 THEN 8 ELSE 0 END
                + p.favorite * 8 + (COALESCE(p.rating, 3) - 3) * 3
            ) AS points');
    }

    private function activity(): Query
    {
        $today = now()->subDay();

        return DB::table('play_sessions')->where('seconds', '>', 0)->where('finished_at', '>=', now()->subDays(2))
            ->groupBy('game_id')->select('game_id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN finished_at >= ? THEN user_id END) AS audience', [$today])
            ->selectRaw('COUNT(DISTINCT CASE WHEN finished_at < ? THEN user_id END) AS previous', [$today])
            ->selectRaw('COUNT(DISTINCT CASE WHEN finished_at >= ? AND play_sessions.`returning` = 1 THEN user_id END) AS replays', [$today]);
    }

    private function shares(): Query
    {
        $today = now()->subDay();

        return DB::table('game_shares')->where('created_at', '>=', now()->subDays(2))
            ->groupBy('game_id')->select('game_id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN created_at >= ? THEN user_id END) AS recent', [$today])
            ->selectRaw('COUNT(DISTINCT CASE WHEN created_at < ? THEN user_id END) AS previous', [$today]);
    }

    private function newChallenges(): Query
    {
        return DB::table('challenges')->where('type', '!=', 'friend')
            ->whereBetween('starts_at', [now()->subDay(), now()])->where('ends_at', '>', now())
            ->select('game_id')->groupBy('game_id');
    }

    private function trend(): string
    {
        // Multiplication by 1.0 keeps changes signed on MySQL and fractional on SQLite.
        return 'COALESCE(activity.audience, 0)
            + COALESCE(activity.replays, 0) * 3
            + CASE WHEN activity.audience > activity.previous THEN (activity.audience * 1.0 - activity.previous) * 4 ELSE 0 END
            + COALESCE(social.recent, 0) * 2
            + CASE WHEN social.recent > social.previous THEN (social.recent * 1.0 - social.previous) * 5 ELSE 0 END
            + CASE WHEN events.game_id IS NULL THEN 0 ELSE 6 END';
    }
}
