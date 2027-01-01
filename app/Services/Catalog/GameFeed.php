<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Game;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GameFeed
{
    private const PAGE = 96;

    // The first match wins. Anything else is filed under arcade.
    private const CATEGORIES = [
        'racing' => '/rac|driv|\bcar\b|cars|truck|moto|park|drift/',
        'sports' => '/sport|soccer|football|basketball|golf|tennis|pool|bowling/',
        'trivia' => '/trivia|quiz|word|educational/',
        'numbers' => '/math|number|2048|sudoku/',
        'memory' => '/memory|brain|hidden/',
        'strategy' => '/strateg|tower|war|battle|chess|card|board|farm|simulation|manag/',
        'physics' => '/physics|ball|destruct|stickman/',
        'puzzle' => '/puzzle|match|block|bubble|jigsaw|logic/',
    ];

    /** @return array{added: int, skipped: int} */
    public function import(string $source, int $limit, string $status): array
    {
        $ids = Category::pluck('id', 'slug');
        $known = Game::where('catalog_key', 'like', $source.'-%')->pluck('catalog_key')->flip();
        $fresh = [];
        $skipped = 0;
        for ($page = 1; count($fresh) < $limit; $page++) {
            $items = $this->{$source}($page);
            foreach ($items as $item) {
                $key = $source.'-'.Str::limit($item['id'], 60, '');
                if (count($fresh) >= $limit) {
                    break;
                }
                if (isset($known[$key]) || isset($fresh[$key]) || $item['name'] === ''
                    || ! str_starts_with($item['url'], Game::PROVIDERS[$item['provider']])
                    || ! str_starts_with($item['cover'], 'https://')) {
                    $skipped++;

                    continue;
                }
                $fresh[$key] = $item;
            }
            if (count($items) === 0) {
                break;
            }
        }
        // Feeds list the best games first and ties in our feed favor the newest id.
        foreach (array_reverse($fresh, true) as $key => $item) {
            $game = new Game([
                'name' => Str::limit($item['name'], 117), 'category_id' => $ids[$this->category($item['tags'])],
                'description' => Str::limit($item['description'] ?: $item['name'], 1900),
                'url' => $item['url'], 'cover' => $item['cover'], 'status' => $status,
            ]);
            $game->catalog_key = $key;
            $game->published_at = $status === 'published' ? now() : null;
            $game->save();
        }

        return ['added' => count($fresh), 'skipped' => $skipped];
    }

    private function gamepix(int $page): array
    {
        $sid = config('playzo.gamepix_sid') ?: throw new \RuntimeException('Set GAMEPIX_SID from partners.gamepix.com first.');
        $feed = Http::timeout(30)->retry(2, 1000)->get('https://feeds.gamepix.com/v2/json', [
            'sid' => $sid, 'pagination' => self::PAGE, 'page' => $page, 'order' => 'quality',
        ])->throw()->json('items') ?? [];

        // The reel is portrait, so landscape-only games are left out.
        return array_map(fn ($row) => [
            'provider' => 'GamePix', 'id' => (string) $row['id'], 'name' => $this->text($row['title'] ?? ''),
            'description' => $this->text($row['description'] ?? ''), 'tags' => $row['category'] ?? '',
            'url' => $row['orientation'] === 'landscape' ? '' : $row['url'], 'cover' => $row['banner_image'] ?? '',
        ], $feed);
    }

    private function gamemonetize(int $page): array
    {
        $feed = Http::timeout(30)->retry(2, 1000)->get('https://gamemonetize.com/feed.php', [
            'format' => 0, 'num' => self::PAGE, 'page' => $page,
        ])->throw()->json() ?? [];

        return array_map(fn ($row) => [
            'provider' => 'GameMonetize', 'id' => (string) $row['id'], 'name' => $this->text($row['title'] ?? ''),
            'description' => $this->text($row['description'] ?? ''), 'tags' => ($row['category'] ?? '').' '.($row['tags'] ?? ''),
            'url' => (int) $row['width'] > (int) $row['height'] && ! str_contains($row['tags'] ?? '', 'Mobile') ? '' : $row['url'],
            'cover' => $row['thumb'] ?? '',
        ], $feed);
    }

    private function category(string $tags): string
    {
        foreach (self::CATEGORIES as $slug => $pattern) {
            if (preg_match($pattern, strtolower($tags))) {
                return $slug;
            }
        }

        return 'arcade';
    }

    private function text(string $value): string
    {
        return trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5));
    }
}
