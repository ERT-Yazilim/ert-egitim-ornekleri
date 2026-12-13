<?php

namespace Tests\Feature;

use App\Billing\BillingService;
use App\Billing\PaymentGateway;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Site;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $acme;

    private BillingService $billing;

    protected function setUp(): void
    {
        parent::setUp();

        // Deneme 1 Mart gece yarısı başlar, 14 gün sonra 15 Mart 00:00'da biter.
        $this->travelTo('2027-03-01 00:00:00');
        $this->seed(PlanSeeder::class);
        $this->billing = app(BillingService::class);

        $this->acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $this->billing->startTrial($this->acme, Plan::where('slug', 'baslangic')->first());

        app(CurrentTenant::class)->run($this->acme, function () {
            User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'acme-sifresi']);
        });
    }

    private function sub(): Subscription
    {
        return $this->acme->subscription()->first();
    }

    private function token(): string
    {
        $token = $this->postJson('http://acme.saas.test/api/login', [
            'email' => 'a@example.com', 'password' => 'acme-sifresi',
        ])->assertOk()->json('token');

        $this->app->forgetScopedInstances();
        $this->app['auth']->forgetGuards();

        return $token;
    }

    private function api(string $method, string $uri, array $data = []): TestResponse
    {
        $response = $this->withToken($this->token ??= $this->token())
            ->json($method, 'http://acme.saas.test/api'.$uri, $data);

        $this->app->forgetScopedInstances();
        $this->app['auth']->forgetGuards();

        return $response;
    }

    private ?string $token = null;

    public function test_deneme_suresi_bitmeden_tahsilat_yapilmaz(): void
    {
        $this->acme->update(['payment_token' => 'tok_iyi']);

        $this->travelTo('2027-03-14 23:59:00');
        $this->assertSame(0, $this->billing->runDue()['charged']);
        $this->assertSame(Subscription::TRIALING, $this->sub()->status);
    }

    public function test_deneme_bitince_ilk_ay_tahsil_edilir_ve_fatura_kesilir(): void
    {
        $this->acme->update(['payment_token' => 'tok_iyi']);

        $this->travelTo('2027-03-15 03:00:00');
        $this->assertSame(1, $this->billing->runDue()['charged']);

        $sub = $this->sub();
        $this->assertSame(Subscription::ACTIVE, $sub->status);
        $this->assertSame('2027-04-15', $sub->current_period_end->toDateString());

        $invoice = Invoice::sole();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('2027-000001', $invoice->number);
        $this->assertSame([49900, 9980, 59880], [$invoice->amount, $invoice->tax, $invoice->total]);
    }

    public function test_komut_iki_kez_calissa_da_bir_kez_faturalar(): void
    {
        $this->acme->update(['payment_token' => 'tok_iyi']);
        $this->travelTo('2027-03-15 03:00:00');

        $this->billing->runDue();
        $this->billing->runDue();
        $this->artisan('billing:run')->assertSuccessful();

        $this->assertSame(1, Invoice::count());
    }

    public function test_odeme_alinamazsa_1_3_5_gun_sonra_denenir_sonra_iptal_olur(): void
    {
        // Kart yok: her deneme başarısız.
        $this->travelTo('2027-03-15 03:00:00');
        $this->assertSame(1, $this->billing->runDue()['failed']);
        $this->assertSame(Subscription::PAST_DUE, $this->sub()->status);
        $this->assertSame('2027-03-16', $this->sub()->next_attempt_at->toDateString());

        // Beklenen günden önce yeniden denenmez.
        $this->travelTo('2027-03-16 02:00:00');
        $this->assertSame(0, array_sum($this->billing->runDue()));

        $this->travelTo('2027-03-16 03:00:00');
        $this->billing->runDue();
        $this->assertSame('2027-03-19', $this->sub()->next_attempt_at->toDateString());

        $this->travelTo('2027-03-19 03:00:00');
        $this->billing->runDue();
        $this->assertSame('2027-03-24', $this->sub()->next_attempt_at->toDateString());

        $this->travelTo('2027-03-24 03:00:00');
        $this->assertSame(1, $this->billing->runDue()['canceled']);
        $this->assertSame(Subscription::CANCELED, $this->sub()->status);

        // Dört deneme de aynı faturaya yazıldı; numara verilmedi.
        $invoice = Invoice::sole();
        $this->assertSame(4, $invoice->attempts);
        $this->assertNull($invoice->number);
        $this->assertSame('Kayıtlı kart yok.', $invoice->last_error);
    }

    public function test_gecikmede_kart_eklenince_ayni_fatura_tahsil_edilir(): void
    {
        $this->travelTo('2027-03-15 03:00:00');
        $this->billing->runDue();

        $this->acme->update(['payment_token' => 'tok_iyi']);
        $this->travelTo('2027-03-16 03:00:00');
        $this->assertSame(1, $this->billing->runDue()['charged']);

        $sub = $this->sub();
        $this->assertSame(Subscription::ACTIVE, $sub->status);
        // Dönem, gecikmeye rağmen ilk planlanan tarihten başlar.
        $this->assertSame('2027-04-15', $sub->current_period_end->toDateString());
        $this->assertSame(1, Invoice::count());
    }

    public function test_iptal_olan_kiraci_okuyabilir_ama_yazamaz(): void
    {
        app(CurrentTenant::class)->run($this->acme, fn () => Site::create(['name' => 'S', 'url' => 'https://s.example']));
        $this->sub()->update(['status' => Subscription::CANCELED, 'canceled_at' => now()]);

        $this->api('GET', '/sites')->assertOk()->assertJsonCount(1);
        $this->api('POST', '/sites', ['name' => 'Yeni', 'url' => 'https://yeni.example'])->assertStatus(402);
        $this->api('GET', '/billing')->assertOk()->assertJsonPath('subscription.status', 'canceled');
    }

    public function test_plan_site_sinirini_asamaz(): void
    {
        app(CurrentTenant::class)->run($this->acme, function () {
            foreach (range(1, 5) as $i) {
                Site::create(['name' => "S{$i}", 'url' => "https://s{$i}.example"]);
            }
        });

        $this->api('POST', '/sites', ['name' => 'Altıncı', 'url' => 'https://s6.example'])->assertForbidden();

        $this->api('POST', '/billing/plan', ['plan' => 'ajans'])->assertOk()->assertJsonPath('subscription.plan.slug', 'ajans');
        $this->api('POST', '/sites', ['name' => 'Altıncı', 'url' => 'https://s6.example'])->assertCreated();

        // Sığmayan küçük plana geri dönülemez.
        $this->api('POST', '/billing/plan', ['plan' => 'baslangic'])->assertStatus(422);
    }

    public function test_donem_sonunda_iptal_istenince_yeni_donem_faturalanmaz(): void
    {
        $this->acme->update(['payment_token' => 'tok_iyi']);
        $this->api('POST', '/billing/cancel')->assertOk()->assertJsonPath('subscription.cancel_at_period_end', true);

        $this->travelTo('2027-03-15 03:00:00');
        $this->assertSame(1, $this->billing->runDue()['canceled']);
        $this->assertSame(0, Invoice::count());
    }

    public function test_iptalden_vazgecilince_tahsilat_surer(): void
    {
        $this->acme->update(['payment_token' => 'tok_iyi']);
        $this->api('POST', '/billing/cancel')->assertOk();
        $this->api('POST', '/billing/resume')->assertOk()->assertJsonPath('subscription.cancel_at_period_end', false);

        $this->travelTo('2027-03-15 03:00:00');
        $this->assertSame(1, $this->billing->runDue()['charged']);
    }

    public function test_iptal_olan_abonelik_plan_secilerek_yeniden_baslar(): void
    {
        $this->sub()->update(['status' => Subscription::CANCELED, 'canceled_at' => now()]);

        // Kart yokken: ödeme alınamaz, abonelik iptal kalır, numara harcanmaz.
        $this->api('POST', '/billing/plan', ['plan' => 'ajans'])->assertStatus(402);
        $this->assertSame(Subscription::CANCELED, $this->sub()->status);

        $this->api('PUT', '/billing/card', ['token' => 'tok_iyi'])->assertOk();
        $this->travelTo('2027-03-20 12:00:00');
        $this->token = null; // 7 günlük giriş jetonunun süresi doldu
        $this->api('POST', '/billing/plan', ['plan' => 'ajans'])->assertOk()
            ->assertJsonPath('subscription.status', 'active')
            ->assertJsonPath('subscription.current_period_end', '2027-04-20T12:00:00+03:00');

        $paid = Invoice::where('status', 'paid')->sole();
        $this->assertSame('2027-000001', $paid->number);
        $this->assertSame(149900, $paid->amount);
    }

    public function test_fatura_numaralari_yil_icinde_sirali_ve_bosluksuz(): void
    {
        $beta = Tenant::create(['name' => 'Beta', 'slug' => 'beta', 'payment_token' => 'tok_iyi']);
        $this->billing->startTrial($beta, Plan::where('slug', 'ajans')->first());
        $gamma = Tenant::create(['name' => 'Gamma', 'slug' => 'gamma']); // kartı yok
        $this->billing->startTrial($gamma, Plan::where('slug', 'ajans')->first());
        $this->acme->update(['payment_token' => 'tok_iyi']);

        $this->travelTo('2027-03-15 03:00:00');
        $this->billing->runDue();

        $this->assertSame(['2027-000001', '2027-000002'], Invoice::whereNotNull('number')->orderBy('number')->pluck('number')->all());
        $this->assertSame(1, Invoice::whereNull('number')->count()); // Gamma: açık, numarasız
    }

    public function test_baska_kiracinin_faturasi_gorunmez(): void
    {
        $beta = Tenant::create(['name' => 'Beta', 'slug' => 'beta', 'payment_token' => 'tok_iyi']);
        $this->billing->startTrial($beta, Plan::where('slug', 'baslangic')->first());
        $this->travelTo('2027-03-15 03:00:00');
        $this->billing->runDue();

        // Beta'nın ödenmiş faturası var; Acme'nin kartı olmadığı için açık bir faturası var.
        $this->assertSame('paid', Invoice::where('tenant_id', $beta->id)->sole()->status);

        $this->api('GET', '/billing')->assertOk()
            ->assertJsonCount(1, 'invoices')
            ->assertJsonPath('invoices.0.status', 'open')
            ->assertJsonPath('invoices.0.last_error', 'Kayıtlı kart yok.')
            ->assertJsonPath('card_on_file', false);
    }

    public function test_basarisiz_yeniden_baslatma_plani_degistirmez(): void
    {
        $this->sub()->update(['status' => Subscription::CANCELED, 'canceled_at' => now()]);

        $this->api('POST', '/billing/plan', ['plan' => 'kurumsal'])->assertStatus(402);

        $this->assertSame('baslangic', $this->sub()->plan->slug);
        $this->assertSame(1, Invoice::where('status', 'void')->count());
    }

    public function test_ayni_deneme_tekrarlanirsa_ikinci_kez_cekilmez(): void
    {
        // Ödeme alındı ama sunucu kaydı yazamadan çöktü: aynı deneme yeniden çalışır.
        $this->acme->update(['payment_token' => 'tok_iyi']);
        $this->travelTo('2027-03-15 03:00:00');

        $sub = $this->sub();
        $invoice = $this->billing->openInvoice($sub->load('plan'));
        $gateway = app(PaymentGateway::class);
        $first = $gateway->charge('tok_iyi', $invoice->total, 'x', 'invoice-'.$invoice->id.'-try-0');

        $this->billing->runDue();

        $this->assertSame($first->reference, $invoice->refresh()->payment_reference);
    }
}
