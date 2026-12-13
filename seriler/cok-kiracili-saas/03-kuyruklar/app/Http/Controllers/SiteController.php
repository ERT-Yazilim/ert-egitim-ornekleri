<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Bu denetleyicide "tenant_id" hiç geçmiyor: süzme ve doldurma işini
 * BelongsToTenant yapıyor. {site} parametresi de aynı kapsamla bulunduğu için
 * başka kiracının sitesinin numarasını yazan 404 alır.
 */
class SiteController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Site::orderBy('name')->get(['id', 'name', 'url']));
    }

    public function store(Request $request, CurrentTenant $tenant): JsonResponse
    {
        $data = $this->validated($request, $tenant);

        $plan = $tenant->require()->subscription->plan;
        if (! $plan->allowsSites(Site::count() + 1)) {
            return response()->json([
                'message' => "{$plan->name} planında en fazla {$plan->site_limit} site ekleyebilirsiniz.",
            ], 403);
        }

        $site = Site::create($data);

        // Bağlayıcı anahtarı yalnızca bir kez gösterilir; kullanıcı onu sitenin
        // wp-config.php dosyasına ekler.
        return response()->json([
            ...$site->only('id', 'name', 'url'),
            'connector_secret' => $site->connector_secret,
        ], 201);
    }

    public function show(Site $site): JsonResponse
    {
        return response()->json($site->only('id', 'name', 'url'));
    }

    public function update(Request $request, Site $site, CurrentTenant $tenant): JsonResponse
    {
        $site->update($this->validated($request, $tenant, $site));

        return response()->json($site->only('id', 'name', 'url'));
    }

    public function destroy(Site $site): JsonResponse
    {
        $site->delete();

        return response()->json(null, 204);
    }

    private function validated(Request $request, CurrentTenant $tenant, ?Site $site = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'url' => [
                'required', 'url:https', 'max:255',
                // unique kuralı veritabanına doğrudan gider, Eloquent kapsamını
                // bilmez. Kiracı koşulunu burada elle eklemek gerekiyor.
                Rule::unique('sites', 'url')
                    ->where('tenant_id', $tenant->require()->id)
                    ->ignore($site),
            ],
        ]);
    }
}
