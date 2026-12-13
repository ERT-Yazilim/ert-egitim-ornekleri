<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Deneme ürünü: 2 sitede kullanılabilir, 1 yıl geçerli.
        Product::updateOrCreate(
            ['slug' => 'ornek-eklenti'],
            ['name' => 'Örnek Eklenti', 'max_activations' => 2, 'duration_days' => 365],
        );
    }
}
