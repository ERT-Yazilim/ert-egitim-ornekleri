<?php

namespace App\Billing;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BillingService
{
    /** KDV oranı yüzde olarak. */
    public const TAX_RATE = 20;

    /** Ödeme alınamazsa kaç gün sonra yeniden denenir. Liste bitince abonelik iptal olur. */
    public const RETRY_DAYS = [1, 3, 5];

    public function __construct(private PaymentGateway $gateway) {}

    /** Yeni kiracıyı deneme süresiyle başlatır. Kart istemez. */
    public function startTrial(Tenant $tenant, Plan $plan): Subscription
    {
        $now = now();
        $trialEnd = $now->copy()->addDays($plan->trial_days);

        return $tenant->subscription()->create([
            'plan_id' => $plan->id,
            'status' => Subscription::TRIALING,
            'trial_ends_at' => $trialEnd,
            'current_period_start' => $now,
            'current_period_end' => $trialEnd,
        ]);
    }

    /**
     * Süresi dolan dönemleri faturalar ve tahsil eder. Gece bir kez çalışır;
     * iki kez çalışsa da aynı dönemi iki kez faturalamaz.
     *
     * @return array{charged: int, failed: int, canceled: int, skipped: int}
     */
    public function runDue(): array
    {
        $sonuc = ['charged' => 0, 'failed' => 0, 'canceled' => 0, 'skipped' => 0];

        Subscription::query()->due()->with('plan', 'tenant')->each(function (Subscription $sub) use (&$sonuc) {
            $sonuc[$this->process($sub)]++;
        });

        return $sonuc;
    }

    /**
     * Tek bir aboneliği işler. Kilit, aynı aboneliğin iki işlemde aynı anda
     * tahsil edilmesini önler (komut elle de çalıştırılmış olabilir).
     *
     * @return 'charged'|'failed'|'canceled'|'skipped'
     */
    public function process(Subscription $sub): string
    {
        return Cache::lock('billing:subscription:'.$sub->id, 120)->get(function () use ($sub) {
            $sub->refresh();

            // Liste çekildikten sonra başka bir işlem bu aboneliği işlemiş olabilir.
            if (! Subscription::query()->whereKey($sub->id)->due()->exists()) {
                return 'skipped';
            }

            return $this->processLocked($sub);
        }) ?: 'skipped';
    }

    /** @return 'charged'|'failed'|'canceled' */
    private function processLocked(Subscription $sub): string
    {
        // Dönem sonunda iptal isteyen kullanıcı: yeni dönem açmadan kapat.
        if ($sub->cancel_at_period_end && $sub->status !== Subscription::PAST_DUE) {
            $sub->update(['status' => Subscription::CANCELED, 'canceled_at' => now()]);

            return 'canceled';
        }

        $invoice = $sub->status === Subscription::PAST_DUE
            ? $sub->invoices()->where('status', 'open')->latest('id')->firstOrFail()
            : $this->openInvoice($sub);

        return $this->collect($sub, $invoice);
    }

    /** Biten dönemin ardından gelen dönem için faturayı açar (peşin ödeme). */
    public function openInvoice(Subscription $sub): Invoice
    {
        $start = $sub->current_period_end->copy();
        $end = $start->copy()->addMonthNoOverflow();

        // Aynı dönem için fatura zaten varsa onu kullan (önceki çalışma yarıda kaldıysa).
        $existing = $sub->invoices()->where('period_start', $start)->where('status', '!=', 'void')->first();
        if ($existing) {
            return $existing;
        }

        $amount = $sub->plan->price;
        $tax = intdiv($amount * self::TAX_RATE + 50, 100); // kuruşa yuvarla

        return $sub->invoices()->create([
            'tenant_id' => $sub->tenant_id,
            'description' => $sub->plan->name.' planı, '.$start->format('d.m.Y').' – '.$end->format('d.m.Y'),
            'amount' => $amount,
            'tax' => $tax,
            'total' => $amount + $tax,
            'period_start' => $start,
            'period_end' => $end,
        ]);
    }

    /** @return 'charged'|'failed'|'canceled' */
    private function collect(Subscription $sub, Invoice $invoice): string
    {
        $result = $this->gateway->charge(
            $sub->tenant->payment_token,
            $invoice->total,
            $invoice->description,
            // Anahtar, sonucu kaydedilene kadar değişmez. Ödeme alınıp sunucu kaydı
            // yazamadan çökerse sonraki çalışma aynı anahtarla gelir ve kuruluş
            // ikinci kez çekmek yerine ilk sonucu döndürür.
            'invoice-'.$invoice->id.'-try-'.$sub->failed_attempts,
        );

        $invoice->increment('attempts');

        if ($result->ok) {
            DB::transaction(function () use ($sub, $invoice, $result) {
                $invoice->update([
                    'status' => 'paid',
                    'number' => $this->nextNumber($invoice->period_start),
                    'paid_at' => now(),
                    'payment_reference' => $result->reference,
                    'last_error' => null,
                ]);

                $this->activate($sub, $invoice);
            });

            return 'charged';
        }

        $failed = $sub->failed_attempts + 1;
        $giveUp = $failed > count(self::RETRY_DAYS);

        DB::transaction(function () use ($sub, $invoice, $result, $failed, $giveUp) {
            $invoice->update(['last_error' => $result->error]);

            $sub->update($giveUp ? [
                'status' => Subscription::CANCELED,
                'failed_attempts' => $failed,
                'next_attempt_at' => null,
                'canceled_at' => now(),
            ] : [
                'status' => Subscription::PAST_DUE,
                'failed_attempts' => $failed,
                'next_attempt_at' => now()->addDays(self::RETRY_DAYS[$failed - 1]),
            ]);
        });

        return $giveUp ? 'canceled' : 'failed';
    }

    private function activate(Subscription $sub, Invoice $invoice): void
    {
        $sub->update([
            'status' => Subscription::ACTIVE,
            'current_period_start' => $invoice->period_start,
            'current_period_end' => $invoice->period_end,
            'cancel_at_period_end' => false,
            'failed_attempts' => 0,
            'next_attempt_at' => null,
            'canceled_at' => null,
        ]);
    }

    /**
     * İptal olmuş aboneliği bugünden başlayan yeni bir dönemle geri açar ve
     * hemen tahsil eder. Ödeme alınamazsa abonelik iptal kalır.
     */
    public function reactivate(Subscription $sub, ?Plan $plan = null): ChargeResult
    {
        return Cache::lock('billing:subscription:'.$sub->id, 120)->block(10, function () use ($sub, $plan) {
            $sub->refresh();

            // Değişiklikler yalnızca bellekte: ödeme alınamazsa refresh() hepsini geri alır,
            // alınırsa activate() içindeki update() onları da kaydeder.
            if ($plan) {
                $sub->plan_id = $plan->id;
                $sub->setRelation('plan', $plan);
            }

            $sub->current_period_end = now();
            $invoice = $this->openInvoice($sub);

            $result = $this->gateway->charge(
                $sub->tenant->payment_token,
                $invoice->total,
                $invoice->description,
                'invoice-'.$invoice->id.'-try-0',
            );

            if (! $result->ok) {
                $invoice->update(['status' => 'void', 'attempts' => 1, 'last_error' => $result->error]);
                $sub->refresh();

                return $result;
            }

            DB::transaction(function () use ($sub, $invoice, $result) {
                $invoice->update([
                    'status' => 'paid',
                    'attempts' => 1,
                    'number' => $this->nextNumber($invoice->period_start),
                    'paid_at' => now(),
                    'payment_reference' => $result->reference,
                ]);

                $this->activate($sub, $invoice);
            });

            return $result;
        });
    }

    /**
     * Planı hemen değiştirir. Yeni fiyat bir sonraki faturada geçerli olur;
     * bu örnekte kalan gün farkı (proration) hesaplanmıyor.
     */
    public function changePlan(Subscription $sub, Plan $plan): Subscription
    {
        $sub->update(['plan_id' => $plan->id]);

        return $sub->refresh();
    }

    public function cancelAtPeriodEnd(Subscription $sub): Subscription
    {
        $sub->update(['cancel_at_period_end' => true]);

        return $sub->refresh();
    }

    public function resume(Subscription $sub): Subscription
    {
        $sub->update(['cancel_at_period_end' => false]);

        return $sub->refresh();
    }

    /**
     * Yıl içinde boşluksuz artan fatura numarası. Satır kilidi sayesinde aynı anda
     * çalışan iki işlem aynı numarayı alamaz. Çağıran bir transaction içinde olmalı ki
     * kilit, fatura kaydedilene kadar sürsün.
     */
    private function nextNumber(Carbon $date): string
    {
        $year = (int) $date->format('Y');

        DB::table('invoice_counters')->insertOrIgnore(['year' => $year, 'last_number' => 0]);

        $last = DB::table('invoice_counters')->where('year', $year)->lockForUpdate()->value('last_number');
        $next = $last + 1;

        DB::table('invoice_counters')->where('year', $year)->update(['last_number' => $next]);

        return sprintf('%d-%06d', $year, $next);
    }
}
