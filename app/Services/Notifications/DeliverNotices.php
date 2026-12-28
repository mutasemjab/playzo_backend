<?php

namespace App\Services\Notifications;

use App\Models\Notice;
use App\Models\PushDevice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class DeliverNotices
{
    public function __construct(private FirebaseMessaging $firebase, private FirebaseCredentials $credentials)
    {
    }

    public function run(int $limit): int
    {
        $queue = DB::table('push_deliveries');
        // Reclaim interrupted jobs. Each HTTP request has an eight-second timeout.
        (clone $queue)->where('status', 'sending')->where('available_at', '<=', now())->update(['status' => 'pending']);
        (clone $queue)->where('status', 'pending')->whereIn('notice_id', Notice::where('expires_at', '<=', now())->select('id'))
            ->update(['status' => 'skipped', 'reason' => 'expired']);
        if (! $this->credentials->configured() || Cache::has('playzo.push.pause')) {
            return 0;
        }
        $deadline = microtime(true) + 43;
        $ids = (clone $queue)->where('status', 'pending')->where('available_at', '<=', now())
            ->orderBy('available_at')->orderBy('id')->limit($limit)->pluck('id');
        $sent = 0;
        foreach ($ids as $id) {
            if (microtime(true) >= $deadline) {
                break;
            }
            $job = (clone $queue)->where('id', $id);
            $claimed = (clone $job)->where('status', 'pending')->where('available_at', '<=', now())
                ->update(['status' => 'sending', 'available_at' => now()->addMinutes(3), 'attempts' => DB::raw('attempts+1')]);
            if (! $claimed || ! ($entry = $job->first())) {
                continue;
            }
            $result = $this->deliver($entry);
            $delay = min(86400, max($result->delay, 60 * (2 ** min(8, $entry->attempts - 1))));
            $status = $result->status === 'pending' && $entry->attempts >= 5 ? 'failed' : $result->status;
            $job->update([
                'status' => $status, 'reason' => $result->reason,
                'available_at' => now()->addSeconds($status === 'pending' ? $delay : 0),
            ]);
            if ($status === 'sent') {
                $sent++;
            }
            if ($result->pause) {
                Cache::put('playzo.push.pause', true, $delay);
                break;
            }
        }

        return $sent;
    }

    private function deliver(object $entry): DeliveryResult
    {
        $notice = Notice::find($entry->notice_id);
        if (! $notice || $notice->cancelled_at || $notice->expires_at->isPast() || ! $notice->targetAvailable()) {
            return new DeliveryResult('skipped', 'unavailable');
        }
        $device = PushDevice::active()->where('user_id', $entry->user_id)->find($entry->device_id);
        if (! $device || ($notice->source !== 'manual' && ! $device->reminders)) {
            return new DeliveryResult('skipped', 'opted_out');
        }
        $result = $this->firebase->send($notice, $device);
        if ($result->reason === 'unregistered') {
            PushDevice::whereKey($device->id)->where('fingerprint', $device->fingerprint)->delete();
        }

        return $result;
    }
}
