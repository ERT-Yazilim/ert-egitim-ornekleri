<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /** Örnek planlar. Fiyatlar kuruş cinsinden, KDV hariç ve aylık. */
    public function run(): void
    {
        $plans = [
            ['slug' => 'baslangic', 'name' => 'Başlangıç', 'price' => 49900, 'site_limit' => 5, 'trial_days' => 14],
            ['slug' => 'ajans', 'name' => 'Ajans', 'price' => 149900, 'site_limit' => 25, 'trial_days' => 14],
            ['slug' => 'kurumsal', 'name' => 'Kurumsal', 'price' => 399900, 'site_limit' => null, 'trial_days' => 14],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
