<?php

namespace App\Http\Controllers;

use App\Jobs\UpdatePluginOnSite;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\UpdateRun;
use App\Models\UpdateRunItem;
use App\Tenancy\CurrentTenant;
use Illuminate\Bus\Batch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpdateRunController extends Controller
{
    public function __construct(private CurrentTenant $tenant) {}

    /** Bir eklentiyi seçili sitelerde (seçim yoksa bütün sitelerde) güncellemeye başlar. */
    public function store(Request $request): JsonResponse
    {
        $tenant = $this->tenant->require();

        $data = $request->validate([
            'plugin' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9_-]*$/'],
            'site_ids' => ['sometimes', 'array', 'min:1', 'max:1000'],
            // exists kuralı da unique gibi veritabanına doğrudan gider: kiracı koşulu elle.
            'site_ids.*' => ['integer', 'distinct', Rule::exists('sites', 'id')->where('tenant_id', $tenant->id)],
        ]);

        $sites = Site::query()
            ->when($data['site_ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))
            ->pluck('id');

        if ($sites->isEmpty()) {
            return response()->json(['message' => 'Güncellenecek site yok.'], 422);
        }

        $run = DB::transaction(function () use ($request, $data, $sites) {
            $run = UpdateRun::create(['user_id' => $request->user()->id, 'plugin' => $data['plugin']]);
            $run->items()->createMany($sites->map(fn ($id) => ['site_id' => $id])->all());

            return $run;
        });

        $jobs = $run->items()->get(['id', 'site_id'])
            ->map(fn (UpdateRunItem $item) => new UpdatePluginOnSite($tenant->id, $item->id, $item->site_id))
            ->all();

        $runId = $run->id;
        $tenantId = $tenant->id;

        $batch = Bus::batch($jobs)
            ->name("eklenti-guncelle:{$runId}")
            ->allowFailures() // bir sitenin hatası diğerlerini durdurmasın
            ->onQueue('site-updates')
            ->finally(function (Batch $batch) use ($runId, $tenantId) {
                // Toplu işin geri çağrısı da kuyrukta, kiracısız çalışır.
                app(CurrentTenant::class)->run(
                    Tenant::findOrFail($tenantId),
                    fn () => UpdateRun::find($runId)?->finish(),
                );
            })
            ->dispatch();

        $run->update(['batch_id' => $batch->id]);

        return response()->json($this->present($run->refresh()), 202);
    }

    public function show(UpdateRun $run): JsonResponse
    {
        return response()->json($this->present($run));
    }

    public function cancel(UpdateRun $run): JsonResponse
    {
        if ($run->status !== 'running') {
            return response()->json(['message' => 'Bu güncelleme zaten bitti.'], 409);
        }

        $run->update(['canceled_at' => now()]);
        Bus::findBatch((string) $run->batch_id)?->cancel();

        // Henüz başlamamış siteleri hemen işaretle; çalışmakta olanlar kendi işini bitirir.
        $run->items()->where('status', 'pending')->update(['status' => 'canceled']);

        return response()->json($this->present($run->refresh()));
    }

    private function present(UpdateRun $run): array
    {
        $items = $run->items()->with('site:id,name,url')->orderBy('id')->get();

        return [
            'id' => $run->id,
            'plugin' => $run->plugin,
            'status' => $run->status,
            'total' => $items->count(),
            'counts' => $items->countBy('status'),
            'finished_at' => $run->finished_at?->toIso8601String(),
            'items' => $items->map(fn (UpdateRunItem $i) => [
                'site' => $i->site->only('id', 'name', 'url'),
                'status' => $i->status,
                'attempts' => $i->attempts,
                'updated' => $i->updated,
                'old_version' => $i->old_version,
                'new_version' => $i->new_version,
                'error' => $i->error,
            ]),
        ];
    }
}
