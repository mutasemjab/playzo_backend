<?php

namespace App\Services\Notifications;

use App\Models\Challenge;
use App\Models\Notice;
use App\Services\Competition\Rotation;
use Illuminate\Support\Facades\DB;

final class ChallengeReminders
{
    public function __construct(private Rotation $rotation)
    {
    }

    public function schedule(): void
    {
        $settings = DB::table('notice_schedules')->find(1);
        $local = now(config('playzo.notice_timezone'));
        $due = $local->copy()->setTimeFromTimeString($settings->send_time);
        if ($settings->cadence === 'off' || ($settings->cadence === 'weekly' && $local->isoWeekday() != $settings->weekday)
            || $local->lt($due) || $local->gte($due->copy()->addHour())) {
            return;
        }
        $key = 'auto-'.$local->toDateString();
        if (Notice::where('dedupe_key', $key)->exists()) {
            return;
        }
        $this->rotation->run();
        $challenge = Challenge::active()->where('type', $settings->cadence)
            ->whereHas('game', fn ($q) => $q->published())->with('game')->first();
        if (! $challenge) {
            return;
        }
        $name = $challenge->game->name;
        $slug = $challenge->game->originalSlug();
        $translations = $slug ? json_decode(file_get_contents(base_path('assets/playzo/originals/games.json')), true) : [];
        $ar = $translations[$slug]['ar'] ?? $name;
        $weekly = $settings->cadence === 'weekly';
        Notice::firstOrCreate(['dedupe_key' => $key], [
            'source' => $settings->cadence, 'audience' => 'all',
            'game_id' => $challenge->game_id, 'challenge_id' => $challenge->id,
            'title' => $weekly ? 'تحدي الأسبوع' : 'تحدي اليوم',
            'body' => "هل تستطيع تحقيق {$challenge->target} نقطة في لعبة {$ar}؟",
            'title_en' => $weekly ? 'Weekly challenge' : 'Daily challenge',
            'body_en' => "Can you score {$challenge->target} points in {$name}?",
            'send_at' => now(), 'expires_at' => min(now()->addHours(8), $challenge->ends_at),
        ]);
    }
}
