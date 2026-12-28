<?php

namespace App\Services\Notifications;

use Google\Client;
use GuzzleHttp\Client as HttpClient;
use RuntimeException;

class FirebaseCredentials
{
    private ?string $accessToken = null;

    private int $refreshAt = 0;

    public function configured(): bool
    {
        $path = config('services.firebase.credentials');

        return is_string($path) && is_file($path) && is_readable($path)
            && preg_match('/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/D', (string) config('services.firebase.project_id'));
    }

    public function token(): string
    {
        if ($this->accessToken && $this->refreshAt > time()) {
            return $this->accessToken;
        }
        if (! $this->configured()) {
            throw new RuntimeException('Firebase settings missing.');
        }
        $credentials = json_decode(file_get_contents(config('services.firebase.credentials')), true, 10, JSON_THROW_ON_ERROR);
        if (($credentials['project_id'] ?? null) !== config('services.firebase.project_id')
            || ($credentials['type'] ?? null) !== 'service_account'
            || empty($credentials['private_key']) || empty($credentials['client_email']) || empty($credentials['client_id'])) {
            throw new RuntimeException('Invalid Playzo Firebase credentials.');
        }
        $client = new Client();
        $client->setAuthConfig($credentials);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $result = $client->fetchAccessTokenWithAssertion(new HttpClient(['connect_timeout' => 3, 'timeout' => 8]));
        if (empty($result['access_token'])) {
            throw new RuntimeException('Firebase token missing.');
        }
        $this->refreshAt = time() + max(0, (int) ($result['expires_in'] ?? 3600) - 120);

        return $this->accessToken = $result['access_token'];
    }

    public function forget(): void
    {
        $this->accessToken = null;
    }
}
