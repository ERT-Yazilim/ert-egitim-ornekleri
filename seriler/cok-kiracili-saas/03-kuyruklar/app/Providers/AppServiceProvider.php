<?php

namespace App\Providers;

use App\Billing\FakeGateway;
use App\Billing\PaymentGateway;
use App\Jobs\UpdatePluginOnSite;
use App\Sites\HostGuard;
use App\Tenancy\CurrentTenant;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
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

        $this->app->bind(HostGuard::class, fn () => new HostGuard((bool) config('sites.allow_private_hosts')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Kuyruk işlerinde kiracı başına hız sınırı.
        RateLimiter::for('site-updates', fn (UpdatePluginOnSite $job) => Limit::perMinute((int) config('sites.updates_per_minute'))
            ->by('tenant:'.$job->tenantId));
    }
}
