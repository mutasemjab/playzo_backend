<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\PushDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NoticeController extends Controller
{
    public function subscribe(Request $request)
    {
        $input = $request->validate([
            'fid' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
            'platform' => 'required|in:android,ios',
            'locale' => ['required', Rule::in(config('playzo.languages'))],
            'reminders' => 'required|boolean',
        ]);
        $user = $request->user();
        PushDevice::attach($user, $user->currentAccessToken()->getKey(), $input);

        return response()->noContent();
    }

    public function unsubscribe(Request $request)
    {
        $user = $request->user();
        PushDevice::where('access_token_id', $user->currentAccessToken()->getKey())->where('user_id', $user->id)->delete();

        return response()->noContent();
    }

    public function index(Request $request)
    {
        $data = $request->validate(['before' => 'nullable|integer|min:1']);
        $id = $request->user()->id;
        $query = Notice::query()->join('notice_recipients as r', 'notices.id', '=', 'r.notice_id')
            ->where('r.user_id', $id)->whereNotNull('notices.published_at');
        $unread = (clone $query)->whereNull('r.read_at')->count();
        // Scheduled messages may be created well before the ones they follow in the inbox.
        if (isset($data['before'])) {
            $cursor = (clone $query)->where('notices.id', $data['before'])->firstOrFail(['notices.id', 'notices.published_at']);
            $query->where(fn ($q) => $q->where('notices.published_at', '<', $cursor->published_at)
                ->orWhere(fn ($q) => $q->where('notices.published_at', $cursor->published_at)->where('notices.id', '<', $cursor->id)));
        }
        $rows = $query->orderByDesc('notices.published_at')->orderByDesc('notices.id')
            ->limit(21)->get(['notices.*', 'r.read_at']);

        return response()->json([
            'data' => $rows->take(20)->map(fn ($row) => $this->format($row)),
            'more' => $rows->count() > 20, 'unread' => $unread,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $notice)
    {
        $recipient = DB::table('notice_recipients')->where('user_id', $request->user()->id)->where('notice_id', $notice);
        abort_unless($recipient->exists(), 404);
        $recipient->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['data' => $this->format(Notice::findOrFail($notice), true)])
            ->header('Cache-Control', 'private, no-store');
    }

    private function format(Notice $notice, bool $read = false): array
    {
        return $notice->copyFor(app()->getLocale()) + [
            'id' => $notice->id, 'read' => $read || $notice->read_at !== null,
            'game_id' => $notice->game_id, 'challenge_id' => $notice->challenge_id,
            'source' => $notice->source, 'sent_at' => $notice->published_at->toISOString(),
        ];
    }
}
