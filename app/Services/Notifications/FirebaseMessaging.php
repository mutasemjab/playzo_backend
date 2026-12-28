<?php

namespace App\Services\Notifications;

use App\Models\Notice;
use App\Models\PushDevice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirebaseMessaging
{
    public function __construct(private FirebaseCredentials $credentials)
    {
    }

    public function send(Notice $notice, PushDevice $device): DeliveryResult
    {
        try {
            $token = $this->credentials->token();
            $project = config('services.firebase.project_id');
            $response = Http::withToken($token)->connectTimeout(3)->timeout(8)
                ->withoutRedirecting()->post("https://fcm.googleapis.com/v1/projects/{$project}/messages:send", [
                    'message' => $this->payload($notice, $device),
                ]);
            if ($response->successful() && $response->json('name')) {
                return new DeliveryResult('sent');
            }
            $error = collect($response->json('error.details', []))->firstWhere('@type', 'type.googleapis.com/google.firebase.fcm.v1.FcmError');
            if (($error['errorCode'] ?? null) === 'UNREGISTERED') {
                return new DeliveryResult('failed', 'unregistered');
            }
            $status = $response->status();
            if ($status === 401) {
                $this->credentials->forget();
            }
            if (in_array($status, [401, 403, 404, 408, 429], true) || $status >= 500) {
                $header = (string) $response->header('Retry-After');
                $delay = ctype_digit($header) ? (int) $header : (int) strtotime($header) - time();

                return new DeliveryResult('pending', 'http_'.$status, max(60, $delay), true);
            }

            return new DeliveryResult('failed', 'http_'.$status);
        } catch (ConnectionException $e) {
            return new DeliveryResult('pending', 'network', 60, true);
        } catch (Throwable $e) {
            // Never log registration IDs, payloads, OAuth responses or keys.
            Log::warning('Playzo push transport unavailable', ['type' => get_class($e)]);

            return new DeliveryResult('pending', 'configuration', 300, true);
        }
    }

    private function payload(Notice $notice, PushDevice $device): array
    {
        $tag = 'playzo-'.$notice->id;
        $screen = $notice->challenge_id ? 'challenge' : ($notice->game_id ? 'game' : 'inbox');

        return [
            'fid' => $device->fid,
            'notification' => $notice->copyFor($device->locale),
            'data' => [
                'notice_id' => (string) $notice->id,
                'screen' => $screen,
                'reference_id' => (string) ($notice->challenge_id ?? $notice->game_id ?? $notice->id),
            ],
            'android' => [
                'priority' => 'NORMAL',
                'ttl' => max(1, $notice->expires_at->timestamp - now()->timestamp).'s',
                'notification' => ['channel_id' => 'playzo_updates', 'tag' => $tag, 'sound' => 'default'],
            ],
            'apns' => [
                'headers' => ['apns-push-type' => 'alert', 'apns-expiration' => (string) $notice->expires_at->timestamp, 'apns-collapse-id' => $tag],
                'payload' => ['aps' => ['sound' => 'default']],
            ],
        ];
    }
}
