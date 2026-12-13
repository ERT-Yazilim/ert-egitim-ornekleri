<?php

namespace Database\Seeders;

use App\Billing\BillingService;
use App\Models\Plan;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** İki örnek kiracı. İkisinde de aynı e-postayla ayrı bir hesap var. */
    public function run(CurrentTenant $current, BillingService $billing): void
    {
        $this->call(PlanSeeder::class);
        $plan = Plan::where('slug', 'baslangic')->firstOrFail();

        $kiracilar = [
            'acme' => ['Acme Ajans', ['https://acme-musteri1.example', 'https://acme-musteri2.example']],
            'beta' => ['Beta Dijital', ['https://beta-musteri.example']],
        ];

        foreach ($kiracilar as $slug => [$name, $urls]) {
            $tenant = Tenant::create(['name' => $name, 'slug' => $slug]);
            $billing->startTrial($tenant, $plan);

            $current->run($tenant, function () use ($urls, $name) {
                User::create(['name' => $name.' Yönetici', 'email' => 'yonetici@example.com', 'password' => 'sifre12345']);

                foreach ($urls as $i => $url) {
                    Site::create(['name' => 'Müşteri '.($i + 1), 'url' => $url]);
                }
            });
        }
    }
}
