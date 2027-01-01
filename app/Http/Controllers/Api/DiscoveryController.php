<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Category;
use App\Models\Game;
use App\Services\Discovery\GameRanking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscoveryController extends Controller
{
    public function __construct(private GameRanking $ranking)
    {
    }

    public function categories()
    {
        return ['data' => Category::orderBy('name')->get()];
    }

    public function feed(Request $request, string $mode = 'feed')
    {
        $data = $request->validate([
            'per_page' => 'integer|min:1|max:30', 'page' => 'integer|min:1|max:10000',
            'category_id' => 'integer|exists:categories,id', 'search' => 'string|max:80',
            'exclude' => 'array|max:100', 'exclude.*' => 'integer|min:1',
            // One bit per game id, in base64. Sent by the reel, even when empty.
            'seen' => 'nullable|string|max:24000',
        ]);
        $user = auth('sanctum')->user();
        $seen = $mode === 'feed' && $request->has('seen') ? $this->ids($data['seen'] ?? '') : null;
        $query = $this->ranking->ranked($user, $mode, $seen)
            ->whereNotIn('games.id', $data['exclude'] ?? [])
            ->when(isset($data['category_id']), fn ($q) => $q->where('games.category_id', $data['category_id']))
            ->when(isset($data['search']), fn ($q) => $q->where('games.name', 'like', '%'.$data['search'].'%'));

        $entryMode = $mode === 'feed' && DB::table('catalog_settings')->where('entry_mode', true)->exists();
        if ($entryMode) {
            $query->reorder()->orderByDesc('games.published_at')->orderByDesc('games.id');
        }
        if ($mode === 'favorites') {
            $query->where('mine.favorite', true);
        }
        $games = $query->simplePaginate($data['per_page'] ?? 12)->withQueryString();
        $preload = $games->getCollection()->get(1)?->launchUrl();

        return GameResource::collection($games)->additional([
            'preload' => $preload,
            'catalog_version' => 2,
            'entry_mode' => $entryMode,
        ]);
    }

    /** @return int[] */
    private function ids(string $bits): array
    {
        $ids = [];
        foreach (str_split((string) base64_decode($bits)) as $i => $byte) {
            for ($value = ord($byte), $id = $i * 8; $value; $value >>= 1, $id++) {
                if ($value & 1) {
                    $ids[] = $id;
                }
            }
        }

        return $ids;
    }

    public function show(int $game)
    {
        $user = auth('sanctum')->user();
        $game = Game::cards($user)->with(['challenges' => fn ($q) => $q->active()->where('type', '!=', 'friend')])
            ->findOrFail($game);
        $similar = $this->ranking->ranked($user)->where('games.category_id', $game->category_id)
            ->where('games.id', '!=', $game->id)->limit(6)->get();

        return (new GameResource($game))->additional(['similar' => GameResource::collection($similar)]);
    }
}
