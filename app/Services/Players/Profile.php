<?php

namespace App\Services\Players;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class Profile
{
    public function visit(User $user): User
    {
        if ($user->last_visit?->isToday()) {
            return $user;
        }

        return DB::transaction(function () use ($user) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            if (! $user->last_visit?->isToday()) {
                $user->streak = $user->last_visit?->isYesterday() ? $user->streak + 1 : 1;
                $user->last_visit = today();
                $user->save();
            }

            return $user;
        });
    }

    public function describe(User $user): array
    {
        return $user->only(['id', 'name', 'email', 'phone', 'email_verified_at', 'country', 'xp', 'coins', 'streak', 'title']) + [
            'daily_originals' => DailyQuest::progress($user),
            'level' => 1 + intdiv($user->xp, 100),
            'next_level_xp' => 100 - $user->xp % 100,
            'preferred_categories' => $user->categories()->pluck('categories.id'),
            'achievements' => DB::table('rewards')->where('user_id', $user->id)
                ->whereNotNull('title')->get(['reason', 'title', 'created_at']),
        ];
    }
}
