<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Players\LiveWatching;
use Illuminate\Http\Request;

class WatchController extends Controller
{
    public function __construct(private LiveWatching $live)
    {
    }

    public function index(Request $request): array
    {
        return ['data' => $this->live->players($request->user()), 'connection' => $this->live->connection()];
    }

    public function store(Request $request, int $player)
    {
        $data = $request->validate(['offer' => 'required|string|max:20000']);
        $watch = $this->live->ask($request->user(), $player, $data['offer']);

        return response()->json(['data' => $watch->only('id', 'status')], 201);
    }

    public function show(Request $request, string $watch): array
    {
        $watch = $this->live->mine($request->user())->findOrFail($watch);
        $late = $watch->status === 'pending' && $watch->created_at->lte(now()->subSeconds($watch::WAIT_SECONDS));

        return ['data' => ['id' => $watch->id, 'status' => $late ? 'declined' : $watch->status, 'answer' => $watch->answer]];
    }

    public function update(Request $request, string $watch): array
    {
        $data = $request->validate([
            'status' => 'required|in:accepted,declined,ended',
            'answer' => 'required_if:status,accepted|nullable|string|max:20000',
            'report' => 'sometimes|boolean',
        ]);
        $watch = $this->live->decide($request->user(), $watch, $data['status'], $data['answer'] ?? null, $request->boolean('report'));

        return ['data' => $watch->only('id', 'status')];
    }
}
