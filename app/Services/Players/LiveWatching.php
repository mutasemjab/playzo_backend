<?php

namespace App\Services\Players;

use App\Models\PlaySession;
use App\Models\User;
use App\Models\Watch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LiveWatching
{
    // Players send a heartbeat every 15 seconds.
    private const FRESH_SECONDS = 45;

    public function players(User $viewer): array
    {
        return $this->live()->where('user_id', '!=', $viewer->id)
            ->whereNotIn('user_id', $this->blocked($viewer))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('watches')
                ->whereColumn('watches.host_id', 'play_sessions.user_id')->where('watches.status', 'accepted'))
            ->with(['game', 'user'])->orderByDesc('last_pulse_at')->limit(30)->get()
            ->map(fn (PlaySession $session) => [
                'id' => $session->user_id,
                'name' => $session->user->name,
                'title' => $session->user->title,
                'game' => $session->game->name,
                'original' => $session->game->originalSlug(),
            ])->all();
    }

    public function ask(User $viewer, int $host, string $offer): Watch
    {
        return DB::transaction(function () use ($viewer, $host, $offer) {
            // The lock on the host leaves room for one viewer at a time.
            User::lockForUpdate()->findOrFail($host);
            abort_if($host === $viewer->id || in_array($host, $this->blocked($viewer), true)
                || ! $this->live()->where('user_id', $host)->exists(), 404);
            $this->close(Watch::where('viewer_id', $viewer->id)->whereIn('status', ['pending', 'accepted']));
            abort_if(Watch::where('host_id', $host)->where(fn ($q) => $q
                ->where('status', 'accepted')->orWhere(fn ($q) => $q->waiting()))->exists(), 409);

            return Watch::create([
                'id' => (string) Str::uuid(), 'host_id' => $host, 'viewer_id' => $viewer->id,
                'status' => 'pending', 'offer' => $offer,
            ]);
        });
    }

    public function decide(User $user, string $id, string $status, ?string $answer, bool $report): Watch
    {
        return DB::transaction(function () use ($user, $id, $status, $answer, $report) {
            $watch = $this->mine($user)->lockForUpdate()->findOrFail($id);
            if ($status === 'accepted') {
                abort_unless($watch->host_id === $user->id, 403);
                abort_unless(Watch::waiting()->whereKey($id)->exists(), 409);
                $watch->update(['status' => 'accepted', 'answer' => $answer, 'offer' => null]);
            } else {
                $this->close(Watch::whereKey($id)->whereIn('status', ['pending', 'accepted']), $status);
            }
            if ($report) {
                DB::table('player_reports')->insertOrIgnore([
                    'user_id' => $user->id,
                    'reported_id' => $watch->host_id === $user->id ? $watch->viewer_id : $watch->host_id,
                    'created_at' => now(),
                ]);
            }

            return $watch->refresh();
        });
    }

    /** Called with the host's heartbeat. A watch the host's app no longer knows about is over. */
    public function request(User $host, ?string $current): ?Watch
    {
        $this->close(Watch::where('host_id', $host->id)->where('status', 'accepted')
            ->when($current, fn ($q) => $q->where('id', '!=', $current)));

        return $current ? null : Watch::waiting()->where('host_id', $host->id)->with('viewer')->first();
    }

    public function mine(User $user): Builder
    {
        return Watch::where(fn ($q) => $q->where('host_id', $user->id)->orWhere('viewer_id', $user->id));
    }

    public function connection(): array
    {
        $servers = [['urls' => config('playzo.stun')]];
        if ($turn = config('playzo.turn_url')) {
            // Temporary credentials defined by the coturn "use-auth-secret" REST scheme.
            $username = now()->addHours(2)->timestamp.':playzo';
            $servers[] = [
                'urls' => $turn, 'username' => $username,
                'credential' => base64_encode(hash_hmac('sha1', $username, config('playzo.turn_secret'), true)),
            ];
        }

        // With a relay available, strangers never learn each other's IP address.
        return ['servers' => $servers, 'relay' => (bool) $turn];
    }

    private function live(): Builder
    {
        return PlaySession::whereNull('finished_at')->where('live', true)
            // A round that just started has not sent a heartbeat yet.
            ->where(fn ($q) => $q->where('last_pulse_at', '>=', now()->subSeconds(self::FRESH_SECONDS))
                ->orWhere(fn ($q) => $q->whereNull('last_pulse_at')->where('started_at', '>=', now()->subSeconds(self::FRESH_SECONDS))))
            ->whereHas('game', fn ($q) => $q->published()->originals());
    }

    private function blocked(User $user): array
    {
        return DB::table('player_reports')->where('user_id', $user->id)->pluck('reported_id')
            ->merge(DB::table('player_reports')->where('reported_id', $user->id)->pluck('user_id'))
            ->map(fn ($id) => (int) $id)->all();
    }

    private function close(Builder $watches, string $status = 'ended'): void
    {
        $watches->update(['status' => $status, 'offer' => null, 'answer' => null]);
    }
}
