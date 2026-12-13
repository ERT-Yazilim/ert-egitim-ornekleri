<?php

namespace App\Jobs\Middleware;

use App\Models\Tenant;
use App\Tenancy\CurrentTenant;
use Closure;

/**
 * Kuyruk işini, işin taşıdığı kiracı adına çalıştırır. İstekteki ResolveTenant
 * ara katmanının kuyruktaki karşılığı.
 */
class SetTenant
{
    public function __construct(private int $tenantId) {}

    public function handle(object $job, Closure $next): mixed
    {
        $tenant = Tenant::findOrFail($this->tenantId);

        return app(CurrentTenant::class)->run($tenant, fn () => $next($job));
    }
}
