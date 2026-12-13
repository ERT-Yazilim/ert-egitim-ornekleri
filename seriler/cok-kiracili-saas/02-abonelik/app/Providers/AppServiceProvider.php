<?php

namespace App\Providers;

use App\Billing\FakeGateway;
use App\Billing\PaymentGateway;
use App\Tenancy\CurrentTenant;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // scoped: istek ya da kuyruk işi bitince sıfırlanır (Octane ve queue:work dahil).
        $this->app->scoped(CurrentTenant::class);

        // Gerçek projede burada kendi ödeme kuruluşu sınıfınızı bağlarsınız.
        $this->app->singleton(PaymentGateway::class, FakeGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
