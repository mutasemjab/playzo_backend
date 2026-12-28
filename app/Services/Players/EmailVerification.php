<?php

namespace App\Services\Players;

use App\Mail\VerificationCode;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class EmailVerification
{
    private const ATTEMPTS = 5;

    private function key(string $email, string $purpose): string
    {
        return hash('sha256', $purpose.'|'.$email);
    }

    private function testMode(string $email): bool
    {
        // A copied development .env must not enable a common code on a public domain.
        $host = trim((string) parse_url(config('app.url'), PHP_URL_HOST), '[]');
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.test')
            || (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE));
        if (config('playzo.test_otp') && (app()->environment(['testing', 'staging']) || (app()->environment('local') && $local))) {
            return true;
        }

        // A live server may explicitly opt in one non-deliverable QA identity only.
        return str_ends_with($email, '@example.test') && config('playzo.demo_email') === $email;
    }

    public function issue(string $email, string $purpose): array
    {
        $id = $this->key($email, $purpose);
        $test = $this->testMode($email);
        if (! $test && in_array(config('mail.default'), ['array', 'log', 'null'], true)) {
            abort(503, __('access.mail'));
        }
        $code = $test ? '1111' : (string) random_int(100000, 999999);
        $hash = Hash::make($code);
        $deliver = $purpose === 'register' || User::where('email', $email)->exists();
        DB::transaction(function () use ($id, $hash, $deliver) {
            DB::table('email_checks')->insertOrIgnore(['id' => $id]);
            $existing = DB::table('email_checks')->where('id', $id)->lockForUpdate()->first();
            abort_if($existing->sent_at && $existing->sent_at > now()->subMinute()->toDateTimeString(), 429);
            DB::table('email_checks')->where('id', $id)->update([
                'code_hash' => $deliver ? $hash : null, 'ticket_hash' => null, 'attempts' => 0,
                'sent_at' => now(), 'expires_at' => now()->addMinutes(10),
            ]);
        }, 3);

        try {
            if ($deliver && (! $test || app()->environment('testing') || config('playzo.send_test_email'))) {
                Mail::to($email)->send(new VerificationCode($code, $purpose));
            }
        } catch (TransportExceptionInterface $e) {
            DB::table('email_checks')->where('id', $id)->where('code_hash', $hash)->delete();
            abort(503, __('access.mail'));
        }

        return ['expires_in' => 600, 'retry_after' => 60, 'digits' => $test ? 4 : 6];
    }

    public function verify(string $email, string $purpose, string $code): array
    {
        $id = $this->key($email, $purpose);
        $ticket = DB::transaction(function () use ($id, $code, $email) {
            $q = DB::table('email_checks')->where('id', $id);
            $row = $q->lockForUpdate()->first();
            if (! $row?->code_hash || $row->expires_at <= now()->toDateTimeString() || $row->attempts >= self::ATTEMPTS) {
                return null;
            }
            if ((strlen($code) === 4 && ! $this->testMode($email)) || ! Hash::check($code, $row->code_hash)) {
                // Commit a failed attempt before responding with validation errors.
                $q->increment('attempts');

                return null;
            }
            $ticket = Str::random(64);
            $q->update([
                'code_hash' => null, 'ticket_hash' => hash('sha256', $ticket),
                'expires_at' => now()->addMinutes(10),
            ]);

            return $ticket;
        }, 3);

        if (! $ticket) {
            throw ValidationException::withMessages(['code' => __('access.invalid')]);
        }

        return [
            'ticket' => $ticket,
            'needs_phone' => $purpose === 'reset' && User::where('email', $email)->whereNull('phone')->exists(),
        ];
    }

    public function consume(string $email, string $purpose, string $ticket, Closure $action)
    {
        return DB::transaction(function () use ($email, $purpose, $ticket, $action) {
            $q = DB::table('email_checks')->where('id', $this->key($email, $purpose));
            $row = $q->lockForUpdate()->first();
            if (! $row?->ticket_hash || $row->expires_at <= now()->toDateTimeString()
                || ! hash_equals($row->ticket_hash, hash('sha256', $ticket))) {
                throw ValidationException::withMessages(['ticket' => __('access.ticket')]);
            }
            $result = $action();
            $q->delete();

            return $result;
        }, 3);
    }
}
