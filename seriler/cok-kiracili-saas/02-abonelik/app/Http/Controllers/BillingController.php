<?php

namespace App\Http\Controllers;

use App\Billing\BillingService;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Site;
use App\Models\Subscription;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Abonelik ve faturalar merkezi tablolarda; burada hep oturumdaki kiracının
 * ilişkisi üzerinden gidiyoruz, istekten gelen bir kiracı numarası kullanmıyoruz.
 */
class BillingController extends Controller
{
    public function __construct(private BillingService $billing, private CurrentTenant $tenant) {}

    public function show(): JsonResponse
    {
        $tenant = $this->tenant->require();
        $sub = $tenant->subscription()->with('plan')->firstOrFail();

        return response()->json([
            'subscription' => $this->present($sub),
            'card_on_file' => $tenant->payment_token !== null,
            'plans' => Plan::orderBy('price')->get(['slug', 'name', 'price', 'site_limit']),
            'invoices' => $tenant->invoices()->where('status', '!=', 'void')->latest('id')->limit(24)
                ->get()->map(fn (Invoice $i) => [
                    'number' => $i->number,
                    'description' => $i->description,
                    'total' => $i->total,
                    'status' => $i->status,
                    'paid_at' => $i->paid_at?->toIso8601String(),
                    'last_error' => $i->status === 'open' ? $i->last_error : null,
                ]),
        ]);
    }

    /**
     * Ödeme kuruluşunun kart formundan dönen jetonu kaydeder. Kart bilgisi bu
     * sunucuya hiç gelmez; form kuruluşun sayfasında ya da iframe'inde doldurulur.
     */
    public function card(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:191']]);

        $this->tenant->require()->update(['payment_token' => $data['token']]);

        return response()->json(['card_on_file' => true]);
    }

    public function changePlan(Request $request): JsonResponse
    {
        $data = $request->validate(['plan' => ['required', Rule::exists('plans', 'slug')]]);
        $plan = Plan::where('slug', $data['plan'])->firstOrFail();
        $tenant = $this->tenant->require();
        $sub = $tenant->subscription()->firstOrFail();

        // Küçük plana geçerken mevcut site sayısı yeni sınırı aşmamalı.
        $siteCount = Site::count(); // BelongsToTenant: yalnızca bu kiracının siteleri
        if (! $plan->allowsSites($siteCount)) {
            return response()->json([
                'message' => "Bu planda en fazla {$plan->site_limit} site olabilir; şu an {$siteCount} siteniz var.",
            ], 422);
        }

        if ($sub->status === Subscription::CANCELED) {
            $result = $this->billing->reactivate($sub, $plan);

            if (! $result->ok) {
                return response()->json(['message' => 'Ödeme alınamadı: '.$result->error], 402);
            }

            return response()->json(['subscription' => $this->present($sub->refresh()->load('plan'))]);
        }

        $sub = $this->billing->changePlan($sub, $plan);

        return response()->json(['subscription' => $this->present($sub->load('plan'))]);
    }

    public function cancel(): JsonResponse
    {
        $sub = $this->tenant->require()->subscription()->firstOrFail();

        return response()->json(['subscription' => $this->present($this->billing->cancelAtPeriodEnd($sub)->load('plan'))]);
    }

    public function resume(): JsonResponse
    {
        $sub = $this->tenant->require()->subscription()->firstOrFail();

        if ($sub->status === Subscription::CANCELED) {
            return response()->json(['message' => 'Abonelik sona ermiş. Yeniden başlatmak için bir plan seçin.'], 409);
        }

        return response()->json(['subscription' => $this->present($this->billing->resume($sub)->load('plan'))]);
    }

    private function present(Subscription $sub): array
    {
        return [
            'plan' => $sub->plan->only('slug', 'name', 'price', 'site_limit'),
            'status' => $sub->status,
            'trial_ends_at' => $sub->trial_ends_at?->toIso8601String(),
            'current_period_end' => $sub->current_period_end->toIso8601String(),
            'cancel_at_period_end' => $sub->cancel_at_period_end,
            'next_attempt_at' => $sub->next_attempt_at?->toIso8601String(),
        ];
    }
}
