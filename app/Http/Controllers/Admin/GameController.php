<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GameRequest;
use App\Models\Category;
use App\Models\Game;
use App\Services\Catalog\GamePublisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120', 'status' => 'nullable|string']);
        $originals = $request->routeIs('admin.originals');
        $games = Game::with(['category', 'developer'])->withSum('players', 'plays')
            ->when($originals, fn ($q) => $q->originals())
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%$search%"))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        $entryMode = DB::table('catalog_settings')->where('entry_mode', true)->exists();

        return view('admin.games.index', compact('games', 'originals', 'entryMode'));
    }

    public function entryMode(Request $request)
    {
        $data = $request->validate(['on' => 'required|boolean']);
        DB::table('catalog_settings')->updateOrInsert(['id' => 1], ['entry_mode' => $data['on']]);

        return back()->with('success', __('playzo.saved'));
    }

    public function create()
    {
        return $this->edit(new Game(['status' => 'published', 'max_score' => 1000000, 'target_score' => 100]));
    }

    public function edit(Game $game)
    {
        return view('admin.games.edit', ['game' => $game, 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(GameRequest $request, GamePublisher $publisher)
    {
        return $this->update($request, new Game(), $publisher);
    }

    public function update(GameRequest $request, Game $game, GamePublisher $publisher)
    {
        $publisher->moderate($game, $request->validated());

        return to_route('admin.games.index')->with('success', __('playzo.saved'));
    }

    public function category(Request $request)
    {
        Category::create($request->validate([
            'name' => 'required|string|max:80',
            'name_ar' => 'required|string|max:80',
            'slug' => 'required|regex:/^[a-z0-9-]+$/|max:64|unique:categories',
        ]));

        return back()->with('success', __('playzo.saved'));
    }
}
