<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Game;
use App\Services\Competition\Rotation;
use Illuminate\Database\Seeder;

class DemoGameSeeder extends Seeder
{
    public function run(Rotation $rotation): void
    {
        $this->call(DatabaseSeeder::class);
        foreach ([
            ['prism', 'Prism Grid', 'puzzle', 'اختَر الأرقام بالترتيب من الأصغر للأكبر قبل انتهاء الوقت.'],
            ['orbit', 'Orbit Pop', 'physics', 'اضغط الكرات المتحركة واجمع النقاط. تجنّب الكرات الحمراء.'],
            ['rush', 'Neon Rush', 'racing', 'حرّك السيارة بين المسارات. اجمع البلّورات وتجنّب الحواجز.'],
        ] as [$slug, $name, $category, $description]) {
            $game = Game::firstOrNew(['url' => 'demo/'.$slug]);
            if (! $game->exists) {
                $game->fill([
                    'name' => $name, 'category_id' => Category::whereSlug($category)->value('id'),
                    'description' => $description, 'cover' => 'assets/playzo/'.$slug.'.svg', 'status' => 'published',
                ]);
                $game->published_at = now();
                $game->save();
            }
        }
        $rotation->run();
    }
}
