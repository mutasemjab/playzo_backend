<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\Game;
use App\Services\Competition\Rotation;
use Illuminate\Http\Request;

class ChallengeController extends Controller
{
    public function index(Rotation $rotation)
    {
        $rotation->run();

        return view('admin.challenges', [
            'games' => Game::published()->scorable()->orderBy('name')->get(),
            'challenges' => Challenge::with('game')->where('type', '!=', 'friend')->latest('starts_at')->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $game = Game::published()->scorable()->findOrFail($request->validate(['game_id' => 'required|integer'])['game_id']);
        $data = $request->validate([
            'title' => 'required|string|max:140',
            'target' => 'required|integer|min:1|max:'.$game->max_score,
            'time_limit' => 'nullable|integer|min:5|max:3600',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at|after:now',
        ]);
        $game->challenges()->create($data + ['type' => 'custom']);

        return back()->with('success', __('playzo.saved'));
    }

    public function destroy(Challenge $challenge)
    {
        abort_if($challenge->type === 'friend', 403);
        $challenge->update(['ends_at' => now()]);

        return back()->with('success', __('playzo.saved'));
    }
}
