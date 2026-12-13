<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * İsteğin geldiği alan adından kiracıyı bulur.
 *  - acme.saas.test   → slug'ı "acme" olan kiracı
 *  - panel.acme.com   → domains tablosunda bu alan adı kimdeyse o kiracı
 * Bulamazsa 404 döner; "böyle bir kiracı yok" bilgisini bile vermez.
 */
class ResolveTenant
{
    public function __construct(private CurrentTenant $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $central = strtolower((string) config('tenancy.central_domain'));
        $suffix = '.'.$central;

        if (str_ends_with($host, $suffix)) {
            $slug = substr($host, 0, -strlen($suffix));

            // a.b.saas.test gibi iç içe alt alan adlarını kabul etme.
            $tenant = str_contains($slug, '.')
                ? null
                : Tenant::where('slug', $slug)->first();
        } else {
            $tenant = Tenant::whereHas('domains', fn ($q) => $q->where('host', $host))->first();
        }

        abort_if($tenant === null, 404);

        $this->current->set($tenant);

        return $next($request);
    }
}
