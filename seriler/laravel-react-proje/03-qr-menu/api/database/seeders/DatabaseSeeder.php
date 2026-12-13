<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Boş bir menüyle başlamamak için birkaç örnek. Fiyatlar kuruş cinsinden. */
    public function run(): void
    {
        $menu = [
            'Kahvaltı' => [
                ['Serpme kahvaltı (2 kişilik)', 'Peynir çeşitleri, zeytin, bal, kaymak, sıcaklar', 85000],
                ['Menemen', 'Domates, biber, yumurta', 18500],
            ],
            'Ana yemekler' => [
                ['Izgara köfte', 'Pilav ve közlenmiş biber ile', 32000],
                ['Tavuk şiş', null, 28000],
            ],
            'İçecekler' => [
                ['Çay', null, 2500],
                ['Türk kahvesi', null, 6000],
                ['Ayran', null, 4500],
            ],
        ];

        $position = 0;
        foreach ($menu as $categoryName => $items) {
            $category = Category::create(['name' => $categoryName, 'position' => $position++]);

            foreach ($items as $i => [$name, $description, $price]) {
                $category->items()->create(['name' => $name, 'description' => $description, 'price' => $price, 'position' => $i]);
            }
        }
    }
}
