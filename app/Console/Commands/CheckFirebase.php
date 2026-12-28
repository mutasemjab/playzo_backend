<?php

namespace App\Console\Commands;

use App\Services\Notifications\FirebaseCredentials;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class CheckFirebase extends Command
{
    protected $signature = 'playzo:firebase-check';

    protected $description = 'Validate Playzo FCM credentials without delivering a message';

    public function handle(FirebaseCredentials $credentials): int
    {
        if (! $credentials->configured()) {
            $this->error('Check FIREBASE_PROJECT_ID and the absolute path in FIREBASE_CREDENTIALS.');

            return self::FAILURE;
        }
        try {
            $project = config('services.firebase.project_id');
            $response = Http::withToken($credentials->token())->connectTimeout(3)->timeout(10)->withoutRedirecting()
                ->post("https://fcm.googleapis.com/v1/projects/{$project}/messages:send", [
                    'validate_only' => true,
                    'message' => ['topic' => 'playzo-config-validation', 'notification' => ['title' => 'Playzo', 'body' => 'Configuration check']],
                ]);
            if ($response->successful()) {
                $this->info('Firebase HTTP v1 validation succeeded. No push was delivered.');

                return self::SUCCESS;
            }
            $this->error('FCM validation failed (HTTP '.$response->status().'). Check API enablement and IAM permissions.');
        } catch (Throwable $e) {
            $this->error('OAuth/FCM check failed ('.class_basename($e).'). Verify the project, service account and TLS configuration.');
        }

        return self::FAILURE;
    }
}
