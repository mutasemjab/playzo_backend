<?php

namespace App\Services\Notifications;

use App\Models\Notice;
use App\Models\PushDevice;
use Illuminate\Support\Facades\DB;

final class PublishNotices
{
    public function run(): void
    {
        $ids = Notice::whereNull('published_at')->whereNull('cancelled_at')
            ->where('send_at', '<=', now())->orderBy('send_at')->limit(20)->pluck('id');
        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $notice = Notice::lockForUpdate()->find($id);
                if (! $notice || $notice->published_at || $notice->cancelled_at) {
                    return;
                }
                if ($notice->expires_at->isPast() || ! $notice->targetAvailable()) {
                    $notice->update(['cancelled_at' => now()]);

                    return;
                }
                $users = DB::table('users')->selectRaw('? as notice_id,users.id', [$id]);
                if ($notice->audience === 'player') {
                    $users->where('users.id', $notice->player_id);
                } elseif ($notice->audience === 'country') {
                    $users->where('country', $notice->country);
                } elseif ($notice->audience !== 'all') {
                    throw new \LogicException('Unknown notification audience.');
                }
                if ($notice->challenge_id) {
                    $users->whereNotExists(fn ($q) => $q->selectRaw('1')->from('play_sessions as s')
                        ->whereColumn('s.user_id', 'users.id')->where('s.challenge_id', $notice->challenge_id)
                        ->whereNotNull('s.finished_at'));
                }
                // Save one inbox entry per player, plus an independently retryable job per active device.
                DB::table('notice_recipients')->insertUsing(['notice_id', 'user_id'], $users);
                $targets = PushDevice::active()->join('notice_recipients as r', 'push_devices.user_id', '=', 'r.user_id')
                    ->where('r.notice_id', $id)
                    ->when($notice->source !== 'manual', fn ($query) => $query->where('reminders', true))
                    ->selectRaw('r.notice_id,r.user_id,push_devices.id,? as available_at', [now()]);
                DB::table('push_deliveries')->insertUsing(['notice_id', 'user_id', 'device_id', 'available_at'], $targets->toBase());
                $notice->update(['published_at' => now()]);
            }, 3);
        }
    }
}
