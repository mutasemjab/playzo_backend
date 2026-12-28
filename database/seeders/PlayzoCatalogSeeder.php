<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Game;
use App\Services\Competition\Rotation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlayzoCatalogSeeder extends Seeder
{
    public function run(Rotation $rotation): void
    {
        $this->call(DatabaseSeeder::class);
        $external = json_decode(file_get_contents(resource_path('playzo/embeds.json')), true, 32, JSON_THROW_ON_ERROR);
        $originals = json_decode(file_get_contents(base_path('assets/playzo/originals/games.json')), true, 32, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($external, $originals) {
            foreach ([
                'trivia' => ['Trivia', 'ثقافة عامة'],
                'numbers' => ['Numbers', 'حساب ومنطق'],
                'memory' => ['Memory & focus', 'ذاكرة وتركيز'],
            ] as $slug => [$name, $name_ar]) {
                Category::firstOrCreate(compact('slug'), compact('name', 'name_ar'));
            }
            $ids = Category::pluck('id', 'slug');
            foreach ($external as $game) {
                if ($game['url'] !== 'https://mentogames.com/embed/'.$game['slug']) {
                    throw new \RuntimeException('Invalid provider URL');
                }
                $this->publish('mento', $game['slug'], $ids[$game['category']], $game['name'], $game['url'],
                    'لعبة من Mentogames. العب مجانًا وقيّم التجربة بعد اللعب.');
            }
            foreach ($originals as $slug => $game) {
                $this->publish('original', $slug, $ids[$game['category']], $game['name'], 'originals/'.$slug, $game['description']);
            }
        });
        $rotation->run();
    }

    private function publish(string $source, string $slug, int $category, string $name, string $url, string $description): void
    {
        $key = $source.'-'.$slug;
        // Preserve moderation decisions, edits, IDs and scores on subsequent deployments.
        if (Game::where('catalog_key', $key)->orWhere('url', $url)->exists()) {
            return;
        }
        $game = new Game([
            'name' => $name, 'category_id' => $category, 'description' => $description,
            'url' => $url, 'cover' => 'assets/playzo/cards/'.$slug.'.svg',
            'status' => 'published', 'target_score' => $source === 'original' ? 60 : 100,
            'max_score' => $source === 'original' ? 150 : 1000000,
        ]);
        $game->catalog_key = $key;
        $game->published_at = now();
        $game->save();
    }
}
