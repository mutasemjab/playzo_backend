<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Notice;
use App\Models\PushDevice;
use App\Services\Notifications\FirebaseCredentials;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NoticeController extends Controller
{
    public function index(Request $request, FirebaseCredentials $firebase)
    {
        $history = Notice::latest('id')->paginate(12);
        $ids = $history->pluck('id');
        $stats = DB::table('push_deliveries')->whereIn('notice_id', $ids)
            ->selectRaw('notice_id,status,count(*) as amount')->groupBy('notice_id', 'status')->get()
            ->groupBy('notice_id')->map(fn ($group) => $group->pluck('amount', 'status'));
        $inbox = DB::table('notice_recipients')->whereIn('notice_id', $ids)
            ->selectRaw('notice_id,count(*) as recipients,count(read_at) as opened')->groupBy('notice_id')->get()->keyBy('notice_id');

        return view('admin.notifications', [
            'history' => $history, 'stats' => $stats, 'inbox' => $inbox,
            'settings' => DB::table('notice_schedules')->find(1),
            'games' => Game::published()->orderBy('name')->get(['id', 'name']),
            'ready' => $firebase->configured(), 'devices' => PushDevice::active()->count(),
            'zone' => config('playzo.notice_timezone'),
            'selected' => $request->integer('player') ?: null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'key' => 'required|uuid',
            'title' => 'required|string|max:96', 'body' => 'required|string|max:400',
            'title_en' => 'nullable|required_with:body_en|string|max:96',
            'body_en' => 'nullable|required_with:title_en|string|max:400',
            'audience' => 'required|in:all,player,country',
            'player_id' => 'exclude_unless:audience,player|required|integer|exists:users,id',
            'country' => 'exclude_unless:audience,country|required|string|regex:/^[A-Za-z]{2}$/D',
            'game_id' => ['nullable', 'integer', Rule::exists('games', 'id')->where('status', 'published')],
            'scheduled' => 'nullable|date_format:Y-m-d\TH:i',
            'confirmed' => 'accepted',
        ]);
        $send = isset($data['scheduled']) ? Carbon::parse($data['scheduled'], config('playzo.notice_timezone'))->utc() : now();
        if (isset($data['scheduled']) && $send->isPast()) {
            throw ValidationException::withMessages(['scheduled' => __('notices.future')]);
        }
        $key = 'admin-'.$data['key'];
        unset($data['key'], $data['scheduled'], $data['confirmed']);
        if (isset($data['country'])) {
            $data['country'] = strtoupper($data['country']);
        }
        Notice::firstOrCreate(['dedupe_key' => $key], $data + [
            'admin_id' => auth('admin')->id(), 'source' => 'manual',
            'send_at' => $send, 'expires_at' => $send->copy()->addDay(),
        ]);

        return redirect()->route('admin.notifications.index')->with('success', __('notices.queued'));
    }

    public function schedule(Request $request)
    {
        $data = $request->validate([
            'cadence' => 'required|in:off,daily,weekly',
            'send_time' => 'required|date_format:H:i', 'weekday' => 'required|integer|between:1,7',
        ]);
        DB::table('notice_schedules')->where('id', 1)->update($data);

        return back()->with('success', __('playzo.saved'));
    }

    public function cancel(Notice $notice)
    {
        $changed = Notice::whereKey($notice->id)->whereNull('published_at')->whereNull('cancelled_at')->update(['cancelled_at' => now()]);

        return back()->with('success', __($changed ? 'notices.cancelled' : 'notices.alreadyPublished'));
    }
}
