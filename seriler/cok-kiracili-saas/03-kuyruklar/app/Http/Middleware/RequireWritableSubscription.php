<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aboneliği iptal olmuş kiracı verisini görmeye devam eder ama değiştiremez.
 * Veriyi silmiyoruz: kiracı ödemeyi yapınca kaldığı yerden devam eder.
 */
class RequireWritableSubscription
{
    public function __construct(private CurrentTenant $tenant) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() && ! $this->tenant->require()->allowsWrites()) {
            return response()->json([
                'message' => 'Aboneliğiniz sona erdi. Değişiklik yapmak için aboneliğinizi yeniden başlatın.',
            ], 402);
        }

        return $next($request);
    }
}
