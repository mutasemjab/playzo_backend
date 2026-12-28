<?php

namespace App\Services\Players;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ActivityReport
{
    // Reduce the round log to one row per player/game before joining likes and ratings.
    // A player's rating must not acquire extra weight because they played more often.
    private function pairs(array $filters, ?int $player = null): Builder
    {
        return DB::table('play_sessions as s')
            ->where('s.seconds', '>', 0)
            ->when($player, fn ($q) => $q->where('s.user_id', $player))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->where('s.started_at', '>=', $date.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->where('s.started_at', '<=', $date.' 23:59:59'))
            ->when($filters['country'] ?? null, fn ($q, $country) => $q->where('s.country', strtoupper($country)))
            ->groupBy('s.user_id', 's.game_id')
            ->select('s.user_id', 's.game_id')
            ->selectRaw('COUNT(*) AS rounds, SUM(s.seconds) AS duration, MAX(s.score) AS best,
                MAX(s.started_at) AS last_play, SUM(CASE WHEN s.score IS NOT NULL THEN 1 ELSE 0 END) AS scored');
    }

    public function players(?string $search, ?string $country)
    {
        $totals = DB::table('play_sessions')->where('seconds', '>', 0)->groupBy('user_id')
            ->select('user_id')->selectRaw('COUNT(DISTINCT game_id) AS games, COUNT(*) AS rounds,
                SUM(seconds) AS duration, MAX(started_at) AS last_play');

        return DB::table('users as u')
            ->leftJoinSub($totals, 't', 't.user_id', '=', 'u.id')
            ->select('u.id', 'u.name', 'u.email', 'u.phone', 'u.country', 'u.created_at', 'u.last_visit', 'u.xp',
                't.games', 't.rounds', 't.duration', 't.last_play')
            ->when(filled($search), fn ($q) => $q->where(fn ($q) => $q
                ->where('u.name', 'like', '%'.$search.'%')->orWhere('u.email', 'like', '%'.$search.'%')
                ->orWhere('u.phone', 'like', '%'.$search.'%')
                ->orWhere('u.id', ctype_digit($search) ? (int) $search : 0)))
            ->when($country, fn ($q) => $q->where('u.country', strtoupper($country)))
            ->orderByDesc('u.id')->paginate(25)->withQueryString();
    }

    private function activity(array $filters, ?int $player): Builder
    {
        return DB::query()->fromSub($this->pairs($filters, $player), 'p')
            ->join('games as g', 'g.id', '=', 'p.game_id')
            ->join('categories as c', 'c.id', '=', 'g.category_id')
            ->leftJoin('game_players as a', fn ($join) => $join
                ->on('a.game_id', '=', 'p.game_id')->on('a.user_id', '=', 'p.user_id'))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('c.id', $id));
    }

    public function summary(array $filters, ?int $player = null): object
    {
        return $this->activity($filters, $player)->selectRaw('COUNT(DISTINCT p.user_id) AS audience,
            COUNT(DISTINCT p.game_id) AS games, SUM(p.rounds) AS rounds,
            SUM(p.duration) AS duration, SUM(p.duration)*1.0 / NULLIF(SUM(p.rounds), 0) AS average')->first();
    }

    public function breakdown(array $filters, bool $categories, ?int $player = null): Builder
    {
        $fields = ['c.id as category_id', 'c.name as category', 'c.name_ar as arabic'];
        $group = ['c.id', 'c.name', 'c.name_ar'];
        if (! $categories) {
            $fields = [...$fields, 'g.id', 'g.name', 'g.cover'];
            $group = [...$group, 'g.id', 'g.name', 'g.cover'];
        }
        $sort = $filters['sort'] ?? 'duration';

        return $this->activity($filters, $player)->select($fields)
            ->selectRaw('COUNT(DISTINCT p.user_id) AS audience, SUM(p.rounds) AS rounds,
                COUNT(DISTINCT CASE WHEN p.rounds > 1 THEN p.user_id END) AS repeaters,
                SUM(p.duration) AS duration, SUM(p.duration) * 1.0 / SUM(p.rounds) AS average,
                SUM(p.scored) AS scored, MAX(p.best) AS best, MAX(p.last_play) AS last_play,
                SUM(a.favorite) AS favorites, AVG(a.rating) AS rating, COUNT(a.rating) AS votes,
                SUM(a.shares) AS shares')
            ->groupBy(...$group)->orderByDesc($sort)->orderBy($categories ? 'c.id' : 'g.id');
    }

    public function history(int $player, array $filters)
    {
        return DB::table('play_sessions as s')->join('games as g', 'g.id', '=', 's.game_id')
            ->leftJoin('challenges as ch', 'ch.id', '=', 's.challenge_id')
            ->where('s.user_id', $player)
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->where('s.started_at', '>=', $date.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->where('s.started_at', '<=', $date.' 23:59:59'))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('g.category_id', $id))
            ->when($filters['country'] ?? null, fn ($q, $country) => $q->where('s.country', strtoupper($country)))
            ->select('s.started_at', 's.last_pulse_at', 's.finished_at', 's.seconds', 's.country', 's.score',
                's.verified', 's.end_reason', 'g.name', 'ch.title')
            ->orderByDesc('s.started_at')->orderBy('s.id')->paginate(25, ['*'], 'history')->withQueryString();
    }

    public static function clock(?float $seconds): string
    {
        $total = (int) round($seconds ?? 0);

        return sprintf('%02d:%02d:%02d', intdiv($total, 3600), intdiv($total % 3600, 60), $total % 60);
    }
}
