<?php

namespace App\Services\Competition;

use App\Models\Challenge;
use App\Models\Game;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Rotation
{
    public function run(): void
    {
        $day = today();
        $week = today()->startOfWeek(Carbon::MONDAY);
        $index = intdiv($day->timestamp, 86400);
        $this->create('daily', $day, $day->copy()->addDay(), $index);
        $this->create('sprint', $day, $day->copy()->addDay(), $index + 1);
        $this->create('weekly', $week, $week->copy()->addWeek(), intdiv($index + 3, 7));
    }

    private function create(string $type, Carbon $start, Carbon $end, int $index): void
    {
        $key = $type.'-'.$start->toDateString();
        $existing = Challenge::where('rotation_key', $key)->first();
        if ($existing) {
            if ($existing->game->status === 'published' || $existing->ends_at->isPast()) {
                return;
            }
            // Preserve historical scores when a featured game is withdrawn.
            Challenge::whereKey($existing->id)->update(['rotation_key' => null, 'ends_at' => now()]);
        }

        $count = Game::published()->scorable()->count();
        if (! $count) {
            return;
        }

        $game = Game::published()->scorable()->orderBy('id')->skip($index % $count)->first();
        if ($game) {
            DB::table('challenges')->insertOrIgnore([
                'rotation_key' => $key,
                'game_id' => $game->id,
                'title' => ucfirst($type).' · '.$game->name,
                'type' => $type,
                'target' => $game->target_score,
                'time_limit' => $type === 'sprint' ? 60 : null,
                'starts_at' => $start,
                'ends_at' => $end,
            ]);
        }
    }
}
