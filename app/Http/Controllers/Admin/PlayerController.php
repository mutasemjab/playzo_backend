<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\User;
use App\Services\Players\ActivityReport;
use Illuminate\Http\Request;

class PlayerController extends Controller
{
    public function __construct(private ActivityReport $report)
    {
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'search' => 'nullable|string|max:120',
            'country' => 'nullable|alpha:ascii|size:2',
        ]);

        return response()->view('admin.players.index', [
            'players' => $this->report->players($data['search'] ?? null, $data['country'] ?? null),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function insights(Request $request)
    {
        return $this->show($request);
    }

    public function show(Request $request, ?User $player = null)
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'category' => 'nullable|integer|exists:categories,id',
            'country' => 'nullable|alpha:ascii|size:2',
            'sort' => 'nullable|in:duration,average,audience,rounds,repeaters,rating,favorites,shares,last_play',
        ]);
        $id = $player?->id;

        return response()->view('admin.players.report', [
            'player' => $player,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
            'summary' => $this->report->summary($filters, $id),
            'genres' => $this->report->breakdown($filters, true, $id)->get(),
            'games' => $this->report->breakdown($filters, false, $id)->paginate(20, ['*'], 'games')->withQueryString(),
            'sessions' => $id ? $this->report->history($id, $filters) : null,
        ])->header('Cache-Control', 'private, no-store');
    }
}
