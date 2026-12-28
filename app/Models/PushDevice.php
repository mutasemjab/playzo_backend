<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PushDevice extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['fid', 'fingerprint', 'access_token_id'];

    protected $casts = ['fid' => 'encrypted', 'reminders' => 'boolean'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereExists(fn ($q) => $q->selectRaw('1')->from('personal_access_tokens as t')
            ->whereColumn('t.id', 'push_devices.access_token_id')
            ->whereColumn('t.tokenable_id', 'push_devices.user_id')
            ->where('t.tokenable_type', (new User)->getMorphClass())
            ->where(fn ($q) => $q->whereNull('t.expires_at')->orWhere('t.expires_at', '>', now())));
    }

    public static function attach(User $user, int $session, array $data): void
    {
        $fingerprint = hash('sha256', $data['fid']);
        DB::transaction(function () use ($user, $session, $data, $fingerprint) {
            abort_unless($user->tokens()->whereKey($session)->lockForUpdate()->exists(), 401);
            // An installation belongs to one signed-in account at a time.
            static::where('fingerprint', $fingerprint)->where('access_token_id', '!=', $session)->delete();
            static::updateOrCreate(['access_token_id' => $session], [
                'fingerprint' => $fingerprint, 'user_id' => $user->id,
                'fid' => $data['fid'], 'locale' => $data['locale'], 'platform' => $data['platform'],
                'reminders' => $data['reminders'],
            ]);
        }, 3);
    }
}
