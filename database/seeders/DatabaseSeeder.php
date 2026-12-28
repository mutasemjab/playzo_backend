<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermissionSeeder::class);
        foreach ([
            'racing' => ['Racing', 'سباقات'],
            'puzzle' => ['Puzzle', 'ذكاء'],
            'physics' => ['Physics', 'فيزياء وتدمير'],
            'arcade' => ['Arcade', 'أركيد'],
            'sports' => ['Sports', 'رياضة'],
            'strategy' => ['Strategy', 'استراتيجية'],
        ] as $slug => [$name, $arabic]) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'name_ar' => $arabic]);
        }
        $this->call(DemoGameSeeder::class);
    }
}
